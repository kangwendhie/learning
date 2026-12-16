<?php

class DiscussionController
{
    private function load($id)
    {
        $d = db_one('SELECT d.*, u.name, u.avatar, u.role FROM discussions d LEFT JOIN users u ON u.id = d.user_id WHERE d.id = ?', [(int) $id]);
        if (!$d) {
            abort(404);
        }
        $course = load_course($d['course_id'], 'view');
        return [$d, $course];
    }

    public function index($courseId)
    {
        $course = load_course($courseId, 'view');
        $q = input('q');
        $params = [$course['id']];
        $where = '';
        if ($q !== '') {
            $where = ' AND (d.title LIKE ? OR d.body LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        $threads = db_all(
            "SELECT d.*, u.name, u.avatar, u.role,
                (SELECT COUNT(*) FROM discussion_replies r WHERE r.discussion_id = d.id) AS replies
             FROM discussions d LEFT JOIN users u ON u.id = d.user_id
             WHERE d.course_id = ? $where ORDER BY d.is_pinned DESC, d.updated_at DESC",
            $params
        );
        view('discussions/index', ['title' => 'Diskusi · ' . $course['title'], 'course' => $course, 'threads' => $threads, 'q' => $q]);
    }

    public function store($courseId)
    {
        $course = load_course($courseId, 'view');
        $title = mb_substr(input('title'), 0, 190);
        $body = mb_substr(input('body'), 0, 10000);
        if ($title === '' || $body === '') {
            flash('error', 'Judul dan isi diskusi wajib diisi.');
            with_input();
            back();
        }
        $id = db_insert('discussions', ['course_id' => $course['id'], 'user_id' => uid(), 'title' => $title, 'body' => $body, 'is_pinned' => 0, 'created_at' => now(), 'updated_at' => now()]);
        notify($course['teacher_id'], user()['name'] . ' memulai diskusi: ' . $title, '/discussions/' . $id, 'message');
        flash('success', 'Topik diskusi dibuat.');
        redirect('/discussions/' . $id);
    }

    public function show($id)
    {
        list($d, $course) = $this->load($id);
        $replies = db_all(
            'SELECT r.*, u.name, u.avatar, u.role FROM discussion_replies r LEFT JOIN users u ON u.id = r.user_id
             WHERE r.discussion_id = ? ORDER BY r.created_at ASC, r.id ASC',
            [$d['id']]
        );
        view('discussions/show', ['title' => $d['title'], 'd' => $d, 'course' => $course, 'replies' => $replies]);
    }

    public function reply($id)
    {
        list($d, $course) = $this->load($id);
        $body = mb_substr(input('body'), 0, 10000);
        if ($body === '') {
            flash('error', 'Balasan tidak boleh kosong.');
            back();
        }
        $rid = db_insert('discussion_replies', ['discussion_id' => $d['id'], 'user_id' => uid(), 'body' => $body, 'created_at' => now()]);
        db_update('discussions', ['updated_at' => now()], 'id = ?', [$d['id']]);
        $participants = array_column(db_all('SELECT DISTINCT user_id FROM discussion_replies WHERE discussion_id = ? AND user_id IS NOT NULL', [$d['id']]), 'user_id');
        $participants[] = $d['user_id'];
        $participants[] = $course['teacher_id'];
        notify($participants, user()['name'] . ' membalas diskusi "' . $d['title'] . '"', '/discussions/' . $d['id'] . '#r-' . $rid, 'message');
        redirect('/discussions/' . $d['id'] . '#r-' . $rid);
    }

    public function destroy($id)
    {
        list($d, $course) = $this->load($id);
        if (!$course['can_manage'] && (int) $d['user_id'] !== uid()) {
            abort(403);
        }
        db_query('DELETE FROM discussions WHERE id = ?', [$d['id']]);
        flash('success', 'Diskusi dihapus.');
        redirect('/courses/' . $course['id'] . '/discussions');
    }

    public function pin($id)
    {
        list($d, $course) = $this->load($id);
        if (!$course['can_manage']) {
            abort(403);
        }
        db_query('UPDATE discussions SET is_pinned = 1 - is_pinned WHERE id = ?', [$d['id']]);
        flash('success', $d['is_pinned'] ? 'Sematan dilepas.' : 'Diskusi disematkan di atas.');
        redirect('/discussions/' . $d['id']);
    }

    public function deleteReply($id)
    {
        $r = db_one('SELECT * FROM discussion_replies WHERE id = ?', [(int) $id]);
        if (!$r) {
            abort(404);
        }
        list($d, $course) = $this->load($r['discussion_id']);
        if (!$course['can_manage'] && (int) $r['user_id'] !== uid()) {
            abort(403);
        }
        db_query('DELETE FROM discussion_replies WHERE id = ?', [$r['id']]);
        flash('success', 'Balasan dihapus.');
        redirect('/discussions/' . $d['id']);
    }
}
