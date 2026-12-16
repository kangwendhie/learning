<?php

class CourseController
{
    /** Query daftar kelas beserta jumlah peserta & materi. */
    public static function fetch($where = '1=1', array $params = [], $order = 'c.created_at DESC', $limit = null, $offset = 0)
    {
        $sql = "SELECT c.*, u.name AS teacher_name, u.avatar AS teacher_avatar, cat.name AS category_name,
                   (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS students,
                   (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS lessons
                FROM courses c
                LEFT JOIN users u ON u.id = c.teacher_id
                LEFT JOIN categories cat ON cat.id = c.category_id
                WHERE $where ORDER BY $order";
        if ($limit) {
            $sql .= ' LIMIT ' . (int) $offset . ', ' . (int) $limit;
        }
        return db_all($sql, $params);
    }

    public function index()
    {
        $me = require_login();
        $q = input('q');
        $cat = input_int('category');
        $where = [];
        $params = [];
        if ($me['role'] === 'teacher') {
            $where[] = 'c.teacher_id = ?';
            $params[] = $me['id'];
        } elseif ($me['role'] === 'student') {
            $where[] = 'c.id IN (SELECT course_id FROM enrollments WHERE user_id = ?)';
            $params[] = $me['id'];
        }
        if ($q !== '') {
            $where[] = '(c.title LIKE ? OR c.code LIKE ? OR c.description LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        if ($cat) {
            $where[] = 'c.category_id = ?';
            $params[] = $cat;
        }
        $w = $where ? implode(' AND ', $where) : '1=1';
        $total = (int) db_val("SELECT COUNT(*) FROM courses c WHERE $w", $params);
        $p = paginate($total, 12);
        $courses = self::fetch($w, $params, 'c.is_published DESC, c.created_at DESC', $p['per'], $p['offset']);
        if ($me['role'] === 'student') {
            foreach ($courses as &$c) {
                $c['progress'] = course_progress($c['id'], $me['id']);
            }
            unset($c);
        }
        view('courses/index', [
            'title' => is_admin() ? 'Semua Kelas' : 'Kelas Saya',
            'courses' => $courses, 'p' => $p, 'q' => $q, 'cat' => $cat,
            'categories' => db_all('SELECT * FROM categories ORDER BY name'),
        ]);
    }

    public function catalog()
    {
        $me = require_login();
        $q = input('q');
        $cat = input_int('category');
        $where = ['c.is_published = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(c.title LIKE ? OR c.code LIKE ? OR c.description LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        if ($cat) {
            $where[] = 'c.category_id = ?';
            $params[] = $cat;
        }
        $w = implode(' AND ', $where);
        $total = (int) db_val("SELECT COUNT(*) FROM courses c WHERE $w", $params);
        $p = paginate($total, 12);
        $courses = self::fetch($w, $params, 'c.title ASC', $p['per'], $p['offset']);
        $enrolled = array_column(db_all('SELECT course_id FROM enrollments WHERE user_id = ?', [$me['id']]), 'course_id');
        view('courses/catalog', [
            'title' => 'Katalog Kelas', 'courses' => $courses, 'p' => $p, 'q' => $q, 'cat' => $cat, 'enrolled' => $enrolled,
            'categories' => db_all('SELECT * FROM categories ORDER BY name'),
        ]);
    }

    public function joinByCode()
    {
        $me = require_login();
        $code = strtoupper(preg_replace('/\s+/', '', input('code')));
        $course = $code !== '' ? db_one('SELECT * FROM courses WHERE enroll_code = ?', [$code]) : null;
        if (!$course || (!$course['is_published'] && !can_manage_course($course))) {
            flash('error', 'Kode kelas "' . $code . '" tidak ditemukan.');
            back();
        }
        if (can_manage_course($course)) {
            redirect('/courses/' . $course['id']);
        }
        if (!is_enrolled($course['id'])) {
            db_insert('enrollments', ['course_id' => $course['id'], 'user_id' => $me['id'], 'enrolled_at' => now()]);
            notify($course['teacher_id'], $me['name'] . ' bergabung ke kelas ' . $course['title'], '/courses/' . $course['id'] . '/members', 'user-plus');
            flash('success', 'Berhasil bergabung ke kelas ' . $course['title'] . '.');
        }
        redirect('/courses/' . $course['id']);
    }

    public function enroll($id)
    {
        $me = require_login();
        $course = load_course($id, 'preview');
        if ($course['can_manage'] || $course['is_enrolled']) {
            redirect('/courses/' . $id);
        }
        if ($course['enroll_type'] !== 'open') {
            flash('warning', 'Kelas ini membutuhkan kode gabung dari pengajar.');
            redirect('/courses/' . $id);
        }
        db_insert('enrollments', ['course_id' => $course['id'], 'user_id' => $me['id'], 'enrolled_at' => now()]);
        notify($course['teacher_id'], $me['name'] . ' bergabung ke kelas ' . $course['title'], '/courses/' . $course['id'] . '/members', 'user-plus');
        flash('success', 'Selamat! Anda telah bergabung ke kelas ini.');
        redirect('/courses/' . $id);
    }

    public function leave($id)
    {
        require_login();
        $course = load_course($id, 'view');
        db_query('DELETE FROM enrollments WHERE course_id = ? AND user_id = ?', [$course['id'], uid()]);
        flash('success', 'Anda telah keluar dari kelas ' . $course['title'] . '.');
        redirect('/courses');
    }

    public function create()
    {
        require_role('admin', 'teacher');
        view('courses/form', $this->formData(null, 'Buat Kelas Baru'));
    }

    private function formData($course, $title)
    {
        return [
            'title' => $title,
            'course' => $course,
            'categories' => db_all('SELECT * FROM categories ORDER BY name'),
            'teachers' => is_admin() ? db_all("SELECT id, name FROM users WHERE role IN ('teacher','admin') AND is_active = 1 AND approval_status = 'approved' ORDER BY name") : [],
        ];
    }

    private function collect($existing = null)
    {
        $data = [
            'title' => mb_substr(input('title'), 0, 190),
            'code' => mb_substr(input('code'), 0, 30) ?: null,
            'category_id' => input_int('category_id') ?: null,
            'description' => input('description'),
            'period' => mb_substr(input('period'), 0, 60) ?: null,
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', input('color')) ? input('color') : '#4f46e5',
            'enroll_type' => input('enroll_type') === 'open' ? 'open' : 'code',
            'is_published' => input_bool('is_published'),
        ];
        if ($data['category_id'] && !db_val('SELECT 1 FROM categories WHERE id = ?', [$data['category_id']])) {
            $data['category_id'] = null;
        }
        if (is_admin()) {
            $tid = input_int('teacher_id');
            $data['teacher_id'] = $tid && db_val("SELECT 1 FROM users WHERE id = ? AND role IN ('teacher','admin')", [$tid]) ? $tid : ($existing['teacher_id'] ?? uid());
        }
        return $data;
    }

    public function store()
    {
        require_role('admin', 'teacher');
        $data = $this->collect();
        if (mb_strlen($data['title']) < 3) {
            flash('error', 'Nama kelas minimal 3 karakter.');
            with_input();
            back();
        }
        if (!isset($data['teacher_id'])) {
            $data['teacher_id'] = uid();
        }
        try {
            if (has_upload('cover')) {
                $data['cover_image'] = store_public_image('cover', 'covers');
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            with_input();
            back();
        }
        $data['enroll_code'] = generate_enroll_code();
        $data['created_at'] = now();
        $data['updated_at'] = now();
        $id = db_insert('courses', $data);
        db_insert('modules', ['course_id' => $id, 'title' => 'Pertemuan 1', 'position' => 1, 'created_at' => now()]);
        flash('success', 'Kelas berhasil dibuat. Bagikan kode ' . $data['enroll_code'] . ' kepada peserta.');
        redirect('/courses/' . $id);
    }

    public function edit($id)
    {
        $course = load_course($id, 'manage');
        view('courses/form', $this->formData($course, 'Pengaturan Kelas'));
    }

    public function update($id)
    {
        $course = load_course($id, 'manage');
        $data = $this->collect($course);
        if (mb_strlen($data['title']) < 3) {
            flash('error', 'Nama kelas minimal 3 karakter.');
            back();
        }
        try {
            if (has_upload('cover')) {
                $data['cover_image'] = store_public_image('cover', 'covers');
                delete_public_image($course['cover_image']);
            } elseif (input_bool('remove_cover')) {
                delete_public_image($course['cover_image']);
                $data['cover_image'] = null;
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            back();
        }
        $data['updated_at'] = now();
        db_update('courses', $data, 'id = ?', [$course['id']]);
        flash('success', 'Pengaturan kelas disimpan.');
        redirect('/courses/' . $course['id']);
    }

    public function destroy($id)
    {
        $course = load_course($id, 'manage');
        $fileIds = array_merge(
            array_column(db_all('SELECT file_id FROM lessons WHERE course_id = ? AND file_id IS NOT NULL', [$course['id']]), 'file_id'),
            array_column(db_all('SELECT file_id FROM assignments WHERE course_id = ? AND file_id IS NOT NULL', [$course['id']]), 'file_id'),
            array_column(db_all('SELECT s.file_id FROM submissions s JOIN assignments a ON a.id = s.assignment_id WHERE a.course_id = ? AND s.file_id IS NOT NULL', [$course['id']]), 'file_id')
        );
        db_query('DELETE FROM courses WHERE id = ?', [$course['id']]);
        foreach ($fileIds as $fid) {
            delete_file_record($fid);
        }
        delete_public_image($course['cover_image']);
        flash('success', 'Kelas "' . $course['title'] . '" telah dihapus.');
        redirect('/courses');
    }

    public function regenerateCode($id)
    {
        $course = load_course($id, 'manage');
        $code = generate_enroll_code();
        db_update('courses', ['enroll_code' => $code], 'id = ?', [$course['id']]);
        flash('success', 'Kode gabung baru: ' . $code);
        back('/courses/' . $course['id'] . '/members');
    }

    public function show($id)
    {
        $course = load_course($id, 'preview');
        $canAccess = $course['can_manage'] || $course['is_enrolled'];
        $stats = [
            'students' => (int) db_val('SELECT COUNT(*) FROM enrollments WHERE course_id = ?', [$course['id']]),
            'lessons' => (int) db_val('SELECT COUNT(*) FROM lessons WHERE course_id = ? AND is_published = 1', [$course['id']]),
            'assignments' => (int) db_val('SELECT COUNT(*) FROM assignments WHERE course_id = ? AND is_published = 1', [$course['id']]),
            'quizzes' => (int) db_val('SELECT COUNT(*) FROM quizzes WHERE course_id = ? AND is_published = 1', [$course['id']]),
        ];
        if (!$canAccess) {
            $outline = db_all(
                'SELECT m.title, (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id AND l.is_published = 1) AS lessons
                 FROM modules m WHERE m.course_id = ? ORDER BY m.position, m.id',
                [$course['id']]
            );
            view('courses/preview', ['title' => $course['title'], 'course' => $course, 'stats' => $stats, 'outline' => $outline]);
            return;
        }

        $modules = db_all('SELECT * FROM modules WHERE course_id = ? ORDER BY position, id', [$course['id']]);
        $lessonWhere = $course['can_manage'] ? '' : ' AND is_published = 1';
        $lessons = db_all('SELECT id, module_id, title, type, duration_min, is_published FROM lessons WHERE course_id = ?' . $lessonWhere . ' ORDER BY position, id', [$course['id']]);
        $done = array_flip(array_column(db_all('SELECT lesson_id FROM lesson_progress WHERE user_id = ? AND course_id = ?', [uid(), $course['id']]), 'lesson_id'));
        $byModule = [];
        foreach ($lessons as $l) {
            $byModule[$l['module_id']][] = $l;
        }
        $announcement = db_one('SELECT * FROM announcements WHERE course_id = ? ORDER BY created_at DESC LIMIT 1', [$course['id']]);
        $nextLesson = null;
        if (!$course['can_manage']) {
            foreach ($modules as $m) {
                foreach ($byModule[$m['id']] ?? [] as $l) {
                    if (!isset($done[$l['id']])) {
                        $nextLesson = $l;
                        break 2;
                    }
                }
            }
        }
        view('courses/show', [
            'title' => $course['title'], 'course' => $course, 'modules' => $modules, 'byModule' => $byModule,
            'done' => $done, 'stats' => $stats, 'announcement' => $announcement, 'nextLesson' => $nextLesson,
        ]);
    }

    public function members($id)
    {
        $course = load_course($id, 'view');
        $members = db_all(
            'SELECT u.id, u.name, u.email, u.avatar, u.identity_number, u.last_login_at, e.enrolled_at
             FROM enrollments e JOIN users u ON u.id = e.user_id WHERE e.course_id = ? ORDER BY u.name',
            [$course['id']]
        );
        if ($course['can_manage']) {
            foreach ($members as &$m) {
                $m['progress'] = course_progress($course['id'], $m['id']);
            }
            unset($m);
        }
        view('courses/members', ['title' => 'Peserta · ' . $course['title'], 'course' => $course, 'members' => $members]);
    }

    public function addMembers($id)
    {
        $course = load_course($id, 'manage');
        $tokens = array_filter(array_map('trim', preg_split('/[\s,;]+/', input('identifiers'))));
        $added = 0;
        $missing = [];
        foreach (array_unique($tokens) as $t) {
            $u = db_one("SELECT id, role FROM users WHERE (email = ? OR identity_number = ?) AND is_active = 1 AND approval_status = 'approved'", [mb_strtolower($t), $t]);
            if (!$u || $u['role'] !== 'student') {
                $missing[] = $t;
                continue;
            }
            if (!is_enrolled($course['id'], $u['id'])) {
                db_insert('enrollments', ['course_id' => $course['id'], 'user_id' => $u['id'], 'enrolled_at' => now()]);
                notify($u['id'], 'Anda ditambahkan ke kelas ' . $course['title'], '/courses/' . $course['id'], 'book-open');
                $added++;
            }
        }
        flash('success', $added . ' peserta ditambahkan.');
        if ($missing) {
            flash('warning', 'Tidak ditemukan / bukan ' . term('student') . ': ' . implode(', ', array_slice($missing, 0, 10)) . (count($missing) > 10 ? '…' : ''));
        }
        redirect('/courses/' . $course['id'] . '/members');
    }

    public function removeMember($id, $userId)
    {
        $course = load_course($id, 'manage');
        db_query('DELETE FROM enrollments WHERE course_id = ? AND user_id = ?', [$course['id'], (int) $userId]);
        flash('success', 'Peserta dikeluarkan dari kelas.');
        redirect('/courses/' . $course['id'] . '/members');
    }
}
