<?php

class AnnouncementController
{
    public function index($courseId)
    {
        $course = load_course($courseId, 'view');
        $items = db_all(
            'SELECT a.*, u.name, u.avatar FROM announcements a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.course_id = ? ORDER BY a.created_at DESC',
            [$course['id']]
        );
        view('announcements/index', ['title' => 'Pengumuman · ' . $course['title'], 'course' => $course, 'items' => $items]);
    }

    public function store($courseId)
    {
        $course = load_course($courseId, 'manage');
        $title = mb_substr(input('title'), 0, 190);
        $body = mb_substr(input('body'), 0, 10000);
        if ($title === '' || $body === '') {
            flash('error', 'Judul dan isi pengumuman wajib diisi.');
            with_input();
            back();
        }
        db_insert('announcements', ['course_id' => $course['id'], 'user_id' => uid(), 'title' => $title, 'body' => $body, 'created_at' => now()]);
        notify(course_student_ids($course['id']), 'Pengumuman: ' . $title . ' (' . $course['title'] . ')', '/courses/' . $course['id'] . '/announcements', 'megaphone');
        flash('success', 'Pengumuman dipublikasikan dan dikirim ke peserta.');
        redirect('/courses/' . $course['id'] . '/announcements');
    }

    public function destroy($id)
    {
        $a = db_one('SELECT * FROM announcements WHERE id = ?', [(int) $id]);
        if (!$a) {
            abort(404);
        }
        $course = load_course($a['course_id'], 'manage');
        db_query('DELETE FROM announcements WHERE id = ?', [$a['id']]);
        flash('success', 'Pengumuman dihapus.');
        redirect('/courses/' . $course['id'] . '/announcements');
    }
}
