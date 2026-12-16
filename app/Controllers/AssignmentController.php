<?php

class AssignmentController
{
    private function load($id, $need = 'view')
    {
        $a = db_one('SELECT * FROM assignments WHERE id = ?', [(int) $id]);
        if (!$a) {
            abort(404);
        }
        $course = load_course($a['course_id'], $need);
        if (!$a['is_published'] && !$course['can_manage']) {
            abort(404);
        }
        return [$a, $course];
    }

    public function index($courseId)
    {
        $course = load_course($courseId, 'view');
        $pub = $course['can_manage'] ? '' : ' AND a.is_published = 1';
        $assignments = db_all(
            "SELECT a.*,
                (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id) AS submitted_count,
                (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id AND s.score IS NULL) AS ungraded_count,
                (SELECT s.id FROM submissions s WHERE s.assignment_id = a.id AND s.user_id = ?) AS my_submission,
                (SELECT s.score FROM submissions s WHERE s.assignment_id = a.id AND s.user_id = ?) AS my_score
             FROM assignments a WHERE a.course_id = ? $pub
             ORDER BY (a.due_at IS NULL), a.due_at DESC, a.id DESC",
            [uid(), uid(), $course['id']]
        );
        $studentCount = (int) db_val('SELECT COUNT(*) FROM enrollments WHERE course_id = ?', [$course['id']]);
        view('assignments/index', ['title' => 'Tugas · ' . $course['title'], 'course' => $course, 'assignments' => $assignments, 'studentCount' => $studentCount]);
    }

    public function create($courseId)
    {
        $course = load_course($courseId, 'manage');
        view('assignments/form', ['title' => 'Buat Tugas', 'course' => $course, 'assignment' => null]);
    }

    private function collect()
    {
        return [
            'title' => mb_substr(input('title'), 0, 190),
            'description' => sanitize_html($_POST['description'] ?? ''),
            'due_at' => input_datetime('due_at'),
            'max_score' => max(1, min(1000, input_int('max_score', 100))),
            'allow_late' => input_bool('allow_late'),
            'is_published' => input_bool('is_published'),
        ];
    }

    public function store($courseId)
    {
        $course = load_course($courseId, 'manage');
        $data = $this->collect();
        if (mb_strlen($data['title']) < 3) {
            flash('error', 'Judul tugas minimal 3 karakter.');
            with_input();
            back();
        }
        try {
            if (has_upload('file')) {
                $data['file_id'] = store_private_upload('file');
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            with_input();
            back();
        }
        $data['course_id'] = $course['id'];
        $data['created_at'] = now();
        $data['updated_at'] = now();
        $id = db_insert('assignments', $data);
        if ($data['is_published']) {
            notify(course_student_ids($course['id']), 'Tugas baru: ' . $data['title'] . ($data['due_at'] ? ' — tenggat ' . fmt_date($data['due_at']) : ''), '/assignments/' . $id, 'clipboard');
        }
        flash('success', 'Tugas berhasil dibuat.');
        redirect('/assignments/' . $id);
    }

    public function edit($id)
    {
        list($a, $course) = $this->load($id, 'manage');
        view('assignments/form', ['title' => 'Ubah Tugas', 'course' => $course, 'assignment' => $a, 'file' => file_info($a['file_id'])]);
    }

    public function update($id)
    {
        list($a, $course) = $this->load($id, 'manage');
        $data = $this->collect();
        if (mb_strlen($data['title']) < 3) {
            flash('error', 'Judul tugas minimal 3 karakter.');
            back();
        }
        try {
            if (has_upload('file')) {
                $data['file_id'] = store_private_upload('file');
                delete_file_record($a['file_id']);
            } elseif (input_bool('remove_file') && $a['file_id']) {
                $data['file_id'] = null;
                delete_file_record($a['file_id']);
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            back();
        }
        $data['updated_at'] = now();
        db_update('assignments', $data, 'id = ?', [$a['id']]);
        if ($data['is_published'] && !$a['is_published']) {
            notify(course_student_ids($course['id']), 'Tugas baru: ' . $data['title'], '/assignments/' . $a['id'], 'clipboard');
        }
        flash('success', 'Tugas diperbarui.');
        redirect('/assignments/' . $a['id']);
    }

    public function destroy($id)
    {
        list($a, $course) = $this->load($id, 'manage');
        $files = array_column(db_all('SELECT file_id FROM submissions WHERE assignment_id = ? AND file_id IS NOT NULL', [$a['id']]), 'file_id');
        $files[] = $a['file_id'];
        db_query('DELETE FROM assignments WHERE id = ?', [$a['id']]);
        foreach ($files as $f) {
            delete_file_record($f);
        }
        flash('success', 'Tugas dihapus.');
        redirect('/courses/' . $course['id'] . '/assignments');
    }

    public function show($id)
    {
        list($a, $course) = $this->load($id, 'view');
        $data = ['title' => $a['title'], 'assignment' => $a, 'course' => $course, 'file' => file_info($a['file_id'])];
        if ($course['can_manage']) {
            $filter = input('filter', 'all');
            $rows = db_all(
                'SELECT u.id AS user_id, u.name, u.avatar, u.identity_number, s.id AS sub_id, s.content, s.file_id, s.submitted_at, s.score, s.feedback, s.graded_at
                 FROM enrollments e JOIN users u ON u.id = e.user_id
                 LEFT JOIN submissions s ON s.user_id = u.id AND s.assignment_id = ?
                 WHERE e.course_id = ? ORDER BY (s.id IS NULL), (s.score IS NOT NULL), u.name',
                [$a['id'], $course['id']]
            );
            $counts = ['all' => count($rows), 'submitted' => 0, 'ungraded' => 0, 'missing' => 0];
            foreach ($rows as $r) {
                if ($r['sub_id']) {
                    $counts['submitted']++;
                    if ($r['score'] === null) {
                        $counts['ungraded']++;
                    }
                } else {
                    $counts['missing']++;
                }
            }
            $rows = array_values(array_filter($rows, function ($r) use ($filter) {
                if ($filter === 'submitted') return (bool) $r['sub_id'];
                if ($filter === 'ungraded') return $r['sub_id'] && $r['score'] === null;
                if ($filter === 'missing') return !$r['sub_id'];
                return true;
            }));
            $files = [];
            foreach ($rows as $r) {
                if ($r['file_id']) {
                    $files[$r['file_id']] = file_info($r['file_id']);
                }
            }
            $data += ['rows' => $rows, 'counts' => $counts, 'filter' => $filter, 'subFiles' => $files];
        } else {
            $sub = db_one('SELECT * FROM submissions WHERE assignment_id = ? AND user_id = ?', [$a['id'], uid()]);
            $data += ['submission' => $sub, 'subFile' => $sub ? file_info($sub['file_id']) : null];
        }
        view('assignments/show', $data);
    }

    public function submit($id)
    {
        list($a, $course) = $this->load($id, 'view');
        if (!$course['is_enrolled']) {
            abort(403, 'Hanya peserta kelas yang dapat mengumpulkan tugas.');
        }
        $existing = db_one('SELECT * FROM submissions WHERE assignment_id = ? AND user_id = ?', [$a['id'], uid()]);
        if ($existing && $existing['score'] !== null) {
            flash('warning', 'Tugas sudah dinilai dan tidak dapat diubah.');
            redirect('/assignments/' . $a['id']);
        }
        if ($a['due_at'] && strtotime($a['due_at']) < time() && !$a['allow_late']) {
            flash('error', 'Batas waktu pengumpulan sudah lewat.');
            redirect('/assignments/' . $a['id']);
        }
        $content = mb_substr(input('content'), 0, 20000);
        $hasFile = has_upload('file');
        if ($content === '' && !$hasFile && !($existing && $existing['file_id'])) {
            flash('error', 'Isi jawaban atau unggah berkas tugas.');
            with_input();
            redirect('/assignments/' . $a['id']);
        }
        $fileId = $existing['file_id'] ?? null;
        try {
            if ($hasFile) {
                $fileId = store_private_upload('file');
                if ($existing && $existing['file_id']) {
                    delete_file_record($existing['file_id']);
                }
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            with_input();
            redirect('/assignments/' . $a['id']);
        }
        if ($existing) {
            db_update('submissions', ['content' => $content, 'file_id' => $fileId, 'submitted_at' => now()], 'id = ?', [$existing['id']]);
        } else {
            db_insert('submissions', ['assignment_id' => $a['id'], 'user_id' => uid(), 'content' => $content, 'file_id' => $fileId, 'submitted_at' => now()]);
        }
        notify($course['teacher_id'], user()['name'] . ' mengumpulkan tugas "' . $a['title'] . '"', '/assignments/' . $a['id'] . '?filter=ungraded', 'upload');
        flash('success', $existing ? 'Pengumpulan tugas diperbarui.' : 'Tugas berhasil dikumpulkan. 🎉');
        redirect('/assignments/' . $a['id']);
    }

    public function grade($id)
    {
        $s = db_one('SELECT * FROM submissions WHERE id = ?', [(int) $id]);
        if (!$s) {
            abort(404);
        }
        list($a, $course) = $this->load($s['assignment_id'], 'manage');
        $raw = str_replace(',', '.', input('score'));
        if ($raw === '' || !is_numeric($raw)) {
            flash('error', 'Nilai harus berupa angka.');
            back();
        }
        $score = max(0, min((float) $a['max_score'], (float) $raw));
        db_update('submissions', [
            'score' => $score,
            'feedback' => mb_substr(input('feedback'), 0, 5000) ?: null,
            'graded_at' => now(),
            'graded_by' => uid(),
        ], 'id = ?', [$s['id']]);
        notify($s['user_id'], 'Tugas "' . $a['title'] . '" telah dinilai: ' . score_fmt($score) . '/' . $a['max_score'], '/assignments/' . $a['id'], 'award');
        flash('success', 'Nilai disimpan.');
        $filter = input('filter');
        redirect('/assignments/' . $a['id'] . ($filter ? '?filter=' . urlencode($filter) : ''));
    }
}
