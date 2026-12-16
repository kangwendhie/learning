<?php

class LessonController
{
    // ----- Modul (bagian) -----
    private function loadModule($id)
    {
        $m = db_one('SELECT * FROM modules WHERE id = ?', [(int) $id]);
        if (!$m) {
            abort(404);
        }
        $course = load_course($m['course_id'], 'manage');
        return [$m, $course];
    }

    public function storeModule($courseId)
    {
        $course = load_course($courseId, 'manage');
        $title = mb_substr(input('title'), 0, 190);
        if ($title === '') {
            flash('error', 'Judul bagian wajib diisi.');
            back();
        }
        $pos = (int) db_val('SELECT COALESCE(MAX(position), 0) + 1 FROM modules WHERE course_id = ?', [$course['id']]);
        db_insert('modules', ['course_id' => $course['id'], 'title' => $title, 'position' => $pos, 'created_at' => now()]);
        flash('success', 'Bagian "' . $title . '" ditambahkan.');
        redirect('/courses/' . $course['id']);
    }

    public function updateModule($id)
    {
        list($m, $course) = $this->loadModule($id);
        $title = mb_substr(input('title'), 0, 190);
        if ($title !== '') {
            db_update('modules', ['title' => $title], 'id = ?', [$m['id']]);
            flash('success', 'Judul bagian diperbarui.');
        }
        redirect('/courses/' . $course['id']);
    }

    public function deleteModule($id)
    {
        list($m, $course) = $this->loadModule($id);
        $files = array_column(db_all('SELECT file_id FROM lessons WHERE module_id = ? AND file_id IS NOT NULL', [$m['id']]), 'file_id');
        db_query('DELETE FROM modules WHERE id = ?', [$m['id']]);
        foreach ($files as $f) {
            delete_file_record($f);
        }
        flash('success', 'Bagian dihapus.');
        redirect('/courses/' . $course['id']);
    }

    public function moveModule($id)
    {
        list($m, $course) = $this->loadModule($id);
        $this->reorder('modules', 'course_id', $course['id'], $m['id'], input('dir'));
        redirect('/courses/' . $course['id']);
    }

    /** Tukar posisi item dengan tetangganya. */
    private function reorder($table, $parentCol, $parentId, $itemId, $dir)
    {
        $rows = db_all("SELECT id FROM `$table` WHERE `$parentCol` = ? ORDER BY position, id", [$parentId]);
        $ids = array_map('intval', array_column($rows, 'id'));
        $idx = array_search((int) $itemId, $ids, true);
        if ($idx === false) {
            return;
        }
        $swap = $dir === 'up' ? $idx - 1 : $idx + 1;
        if ($swap < 0 || $swap >= count($ids)) {
            return;
        }
        $tmp = $ids[$idx];
        $ids[$idx] = $ids[$swap];
        $ids[$swap] = $tmp;
        foreach ($ids as $pos => $rid) {
            db_query("UPDATE `$table` SET position = ? WHERE id = ?", [$pos + 1, $rid]);
        }
    }

    // ----- Materi -----
    private function loadLesson($id, $need = 'view')
    {
        $l = db_one('SELECT * FROM lessons WHERE id = ?', [(int) $id]);
        if (!$l) {
            abort(404);
        }
        $course = load_course($l['course_id'], $need);
        if (!$l['is_published'] && !$course['can_manage']) {
            abort(404);
        }
        return [$l, $course];
    }

    public function create($moduleId)
    {
        list($m, $course) = $this->loadModule($moduleId);
        view('lessons/form', [
            'title' => 'Tambah Materi', 'course' => $course, 'module' => $m, 'lesson' => null,
            'modules' => db_all('SELECT * FROM modules WHERE course_id = ? ORDER BY position, id', [$course['id']]),
        ]);
    }

    private function collect($course, $defaultModuleId = null)
    {
        $type = in_array(input('type'), ['text', 'video', 'file', 'link'], true) ? input('type') : 'text';
        $moduleId = input_int('module_id') ?: (int) $defaultModuleId;
        if (!db_val('SELECT 1 FROM modules WHERE id = ? AND course_id = ?', [$moduleId, $course['id']])) {
            $moduleId = null;
        }
        return [
            'title' => mb_substr(input('title'), 0, 190),
            'type' => $type,
            'module_id' => $moduleId,
            'content' => sanitize_html($_POST['content'] ?? ''),
            'video_url' => mb_substr(safe_url(input('video_url')), 0, 500) ?: null,
            'external_url' => mb_substr(safe_url(input('external_url')), 0, 500) ?: null,
            'duration_min' => input_int('duration_min') ?: null,
            'is_published' => input_bool('is_published'),
        ];
    }

    private function validate($data, $hasFile)
    {
        if (mb_strlen($data['title']) < 2) {
            return 'Judul materi wajib diisi.';
        }
        if (!$data['module_id']) {
            return 'Bagian materi tidak valid.';
        }
        if ($data['type'] === 'video' && !$data['video_url']) {
            return 'URL video wajib diisi (YouTube, Vimeo, Google Drive, atau tautan MP4).';
        }
        if ($data['type'] === 'link' && !$data['external_url']) {
            return 'URL tautan wajib diisi.';
        }
        if ($data['type'] === 'file' && !$hasFile) {
            return 'Silakan unggah berkas materi.';
        }
        return null;
    }

    public function store($moduleId)
    {
        list($m, $course) = $this->loadModule($moduleId);
        $data = $this->collect($course, $m['id']);
        if ($err = $this->validate($data, has_upload('file'))) {
            flash('error', $err);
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
        $data['position'] = (int) db_val('SELECT COALESCE(MAX(position), 0) + 1 FROM lessons WHERE module_id = ?', [$data['module_id']]);
        $data['created_at'] = now();
        $data['updated_at'] = now();
        $id = db_insert('lessons', $data);
        if ($data['is_published']) {
            notify(course_student_ids($course['id']), 'Materi baru: ' . $data['title'] . ' (' . $course['title'] . ')', '/lessons/' . $id, 'book-open');
        }
        flash('success', 'Materi berhasil ditambahkan.');
        redirect(input('after') === 'new' ? '/modules/' . $data['module_id'] . '/lessons/create' : '/lessons/' . $id);
    }

    public function edit($id)
    {
        list($l, $course) = $this->loadLesson($id, 'manage');
        view('lessons/form', [
            'title' => 'Ubah Materi', 'course' => $course, 'module' => null, 'lesson' => $l,
            'modules' => db_all('SELECT * FROM modules WHERE course_id = ? ORDER BY position, id', [$course['id']]),
            'file' => file_info($l['file_id']),
        ]);
    }

    public function update($id)
    {
        list($l, $course) = $this->loadLesson($id, 'manage');
        $data = $this->collect($course, $l['module_id']);
        $removeFile = input_bool('remove_file');
        $hasFile = has_upload('file') || ($l['file_id'] && !$removeFile);
        if ($err = $this->validate($data, $hasFile)) {
            flash('error', $err);
            back();
        }
        try {
            if (has_upload('file')) {
                $data['file_id'] = store_private_upload('file');
                delete_file_record($l['file_id']);
            } elseif ($removeFile && $l['file_id']) {
                $data['file_id'] = null;
                delete_file_record($l['file_id']);
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            back();
        }
        if ((int) $data['module_id'] !== (int) $l['module_id']) {
            $data['position'] = (int) db_val('SELECT COALESCE(MAX(position), 0) + 1 FROM lessons WHERE module_id = ?', [$data['module_id']]);
        }
        $data['updated_at'] = now();
        db_update('lessons', $data, 'id = ?', [$l['id']]);
        flash('success', 'Materi diperbarui.');
        redirect('/lessons/' . $l['id']);
    }

    public function destroy($id)
    {
        list($l, $course) = $this->loadLesson($id, 'manage');
        db_query('DELETE FROM lessons WHERE id = ?', [$l['id']]);
        delete_file_record($l['file_id']);
        flash('success', 'Materi dihapus.');
        redirect('/courses/' . $course['id']);
    }

    public function move($id)
    {
        list($l, $course) = $this->loadLesson($id, 'manage');
        $this->reorder('lessons', 'module_id', $l['module_id'], $l['id'], input('dir'));
        redirect('/courses/' . $course['id']);
    }

    public function show($id)
    {
        list($l, $course) = $this->loadLesson($id, 'view');
        $pub = $course['can_manage'] ? '' : ' AND l.is_published = 1';
        $all = db_all(
            "SELECT l.id, l.title, l.type, l.module_id, l.is_published, m.title AS module_title
             FROM lessons l JOIN modules m ON m.id = l.module_id
             WHERE l.course_id = ? $pub ORDER BY m.position, m.id, l.position, l.id",
            [$course['id']]
        );
        $prev = $next = null;
        foreach ($all as $i => $row) {
            if ((int) $row['id'] === (int) $l['id']) {
                $prev = $all[$i - 1] ?? null;
                $next = $all[$i + 1] ?? null;
                break;
            }
        }
        $done = array_flip(array_column(db_all('SELECT lesson_id FROM lesson_progress WHERE user_id = ? AND course_id = ?', [uid(), $course['id']]), 'lesson_id'));
        view('lessons/show', [
            'title' => $l['title'], 'lesson' => $l, 'course' => $course, 'all' => $all, 'prev' => $prev, 'next' => $next,
            'done' => $done, 'isDone' => isset($done[$l['id']]), 'file' => file_info($l['file_id']),
            'module' => db_one('SELECT * FROM modules WHERE id = ?', [$l['module_id']]),
        ]);
    }

    public function complete($id)
    {
        list($l, $course) = $this->loadLesson($id, 'view');
        if ($course['is_enrolled']) {
            if (db_val('SELECT 1 FROM lesson_progress WHERE user_id = ? AND lesson_id = ?', [uid(), $l['id']])) {
                db_query('DELETE FROM lesson_progress WHERE user_id = ? AND lesson_id = ?', [uid(), $l['id']]);
                flash('info', 'Tanda selesai dibatalkan.');
                redirect('/lessons/' . $l['id']);
            }
            db_insert('lesson_progress', ['user_id' => uid(), 'lesson_id' => $l['id'], 'course_id' => $course['id'], 'completed_at' => now()]);
            $p = course_progress($course['id'], uid());
            if ($p['percent'] >= 100) {
                flash('success', '🎉 Selamat! Anda telah menyelesaikan seluruh materi kelas ini.');
            } else {
                flash('success', 'Materi ditandai selesai. Progres: ' . $p['percent'] . '%');
            }
            $nextId = input_int('next');
            if ($nextId) {
                redirect('/lessons/' . $nextId);
            }
        }
        redirect('/lessons/' . $l['id']);
    }
}
