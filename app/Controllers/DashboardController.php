<?php

class DashboardController
{
    public function index()
    {
        if (!user()) {
            redirect('/login');
        }
        $me = user();
        if ($me['role'] === 'admin') {
            $this->admin();
        } elseif ($me['role'] === 'teacher') {
            $this->teacher();
        } else {
            $this->student();
        }
    }

    private function admin()
    {
        $stats = [
            'users' => (int) db_val("SELECT COUNT(*) FROM users WHERE approval_status = 'approved'"),
            'students' => (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'student' AND approval_status = 'approved'"),
            'teachers' => (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'teacher' AND approval_status = 'approved'"),
            'pending' => pending_registrations_count(),
            'courses' => (int) db_val('SELECT COUNT(*) FROM courses'),
            'enrollments' => (int) db_val('SELECT COUNT(*) FROM enrollments'),
            'submissions' => (int) db_val('SELECT COUNT(*) FROM submissions'),
            'attempts' => (int) db_val('SELECT COUNT(*) FROM quiz_attempts WHERE finished_at IS NOT NULL'),
            'lessons' => (int) db_val('SELECT COUNT(*) FROM lessons'),
        ];
        $recentUsers = db_all("SELECT * FROM users WHERE approval_status = 'approved' ORDER BY created_at DESC LIMIT 6");
        $recentCourses = CourseController::fetch('1=1', [], 'c.created_at DESC', 6);
        // Aktivitas 7 hari terakhir (pengumpulan tugas + kuis selesai)
        $activity = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $activity[$d] = [
                'label' => ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'][(int) date('w', strtotime($d))],
                'value' => 0,
            ];
        }
        $start = array_keys($activity)[0] . ' 00:00:00';
        foreach (db_all("SELECT DATE(submitted_at) d, COUNT(*) n FROM submissions WHERE submitted_at >= ? GROUP BY DATE(submitted_at)", [$start]) as $r) {
            if (isset($activity[$r['d']])) { $activity[$r['d']]['value'] += (int) $r['n']; }
        }
        foreach (db_all("SELECT DATE(finished_at) d, COUNT(*) n FROM quiz_attempts WHERE finished_at >= ? GROUP BY DATE(finished_at)", [$start]) as $r) {
            if (isset($activity[$r['d']])) { $activity[$r['d']]['value'] += (int) $r['n']; }
        }
        foreach (db_all("SELECT DATE(completed_at) d, COUNT(*) n FROM lesson_progress WHERE completed_at >= ? GROUP BY DATE(completed_at)", [$start]) as $r) {
            if (isset($activity[$r['d']])) { $activity[$r['d']]['value'] += (int) $r['n']; }
        }
        view('dashboard/admin', ['title' => 'Dashboard', 'stats' => $stats, 'recentUsers' => $recentUsers, 'recentCourses' => $recentCourses, 'activity' => $activity]);
    }

    private function teacher()
    {
        $uid = uid();
        $courses = CourseController::fetch('c.teacher_id = ?', [$uid], 'c.updated_at DESC, c.created_at DESC', 6);
        $courseIds = array_column(db_all('SELECT id FROM courses WHERE teacher_id = ?', [$uid]), 'id');
        $in = db_in($courseIds);
        $stats = ['courses' => count($courseIds), 'students' => 0, 'to_grade' => 0, 'quizzes' => 0];
        $toGrade = [];
        $discussions = [];
        if ($courseIds) {
            $stats['students'] = (int) db_val("SELECT COUNT(DISTINCT user_id) FROM enrollments WHERE course_id IN ($in)", $courseIds);
            $stats['to_grade'] = (int) db_val("SELECT COUNT(*) FROM submissions s JOIN assignments a ON a.id = s.assignment_id WHERE a.course_id IN ($in) AND s.score IS NULL", $courseIds);
            $stats['quizzes'] = (int) db_val("SELECT COUNT(*) FROM quizzes WHERE course_id IN ($in)", $courseIds);
            $toGrade = db_all(
                "SELECT s.*, a.title AS assignment_title, a.id AS assignment_id, c.title AS course_title, u.name, u.avatar
                 FROM submissions s JOIN assignments a ON a.id = s.assignment_id JOIN courses c ON c.id = a.course_id JOIN users u ON u.id = s.user_id
                 WHERE a.course_id IN ($in) AND s.score IS NULL ORDER BY s.submitted_at ASC LIMIT 8",
                $courseIds
            );
            $discussions = db_all(
                "SELECT d.*, c.title AS course_title, u.name, u.avatar, (SELECT COUNT(*) FROM discussion_replies r WHERE r.discussion_id = d.id) AS replies
                 FROM discussions d JOIN courses c ON c.id = d.course_id LEFT JOIN users u ON u.id = d.user_id
                 WHERE d.course_id IN ($in) ORDER BY d.updated_at DESC LIMIT 5",
                $courseIds
            );
        }
        view('dashboard/teacher', [
            'title' => 'Dashboard', 'courses' => $courses, 'stats' => $stats, 'toGrade' => $toGrade,
            'discussions' => $discussions, 'upcoming' => $this->upcomingItems($courseIds, 6),
        ]);
    }

    private function student()
    {
        $uid = uid();
        $courses = CourseController::fetch('c.id IN (SELECT course_id FROM enrollments WHERE user_id = ?)', [$uid], 'c.title ASC');
        $courseIds = array_column($courses, 'id');
        foreach ($courses as &$c) {
            $c['progress'] = course_progress($c['id'], $uid);
        }
        unset($c);
        usort($courses, function ($a, $b) {
            $pa = $a['progress']['percent'] >= 100 ? 1 : 0;
            $pb = $b['progress']['percent'] >= 100 ? 1 : 0;
            return $pa <=> $pb;
        });

        $in = db_in($courseIds);
        $stats = [
            'courses' => count($courseIds),
            'lessons_done' => (int) db_val('SELECT COUNT(*) FROM lesson_progress WHERE user_id = ?', [$uid]),
            'pending' => 0,
            'avg' => null,
        ];
        $announcements = [];
        if ($courseIds) {
            $stats['pending'] = (int) db_val(
                "SELECT COUNT(*) FROM assignments a WHERE a.course_id IN ($in) AND a.is_published = 1
                 AND (a.due_at IS NULL OR a.due_at >= ? OR a.allow_late = 1)
                 AND NOT EXISTS (SELECT 1 FROM submissions s WHERE s.assignment_id = a.id AND s.user_id = ?)",
                array_merge($courseIds, [now(), $uid])
            );
            $announcements = db_all(
                "SELECT an.*, c.title AS course_title, c.color, u.name, u.avatar FROM announcements an
                 JOIN courses c ON c.id = an.course_id LEFT JOIN users u ON u.id = an.user_id
                 WHERE an.course_id IN ($in) ORDER BY an.created_at DESC LIMIT 4",
                $courseIds
            );
        }
        $avg = db_val('SELECT AVG(best) FROM (SELECT MAX(score) best FROM quiz_attempts WHERE user_id = ? AND finished_at IS NOT NULL GROUP BY quiz_id) t', [$uid]);
        $stats['avg'] = $avg !== null ? round((float) $avg, 1) : null;

        view('dashboard/student', [
            'title' => 'Dashboard', 'courses' => $courses, 'stats' => $stats,
            'upcoming' => $this->upcomingItems($courseIds, 6, $uid), 'announcements' => $announcements,
        ]);
    }

    /**
     * Daftar tugas & kuis mendatang.
     */
    private function upcomingItems(array $courseIds, $limit = 50, $studentId = null, $from = null, $to = null)
    {
        if (!$courseIds) {
            return [];
        }
        $in = db_in($courseIds);
        $from = $from ?: date('Y-m-d H:i:s', time() - ($studentId ? 86400 * 7 : 0));
        $to = $to ?: date('Y-m-d H:i:s', time() + 86400 * 60);
        $items = [];

        $rows = db_all(
            "SELECT a.id, a.title, a.due_at, a.allow_late, c.title AS course_title, c.color, c.id AS course_id" .
            ($studentId ? ", (SELECT s.id FROM submissions s WHERE s.assignment_id = a.id AND s.user_id = " . (int) $studentId . ") AS submitted" : ", (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id) AS submitted") . "
             FROM assignments a JOIN courses c ON c.id = a.course_id
             WHERE a.course_id IN ($in) AND a.is_published = 1 AND a.due_at BETWEEN ? AND ?
             ORDER BY a.due_at ASC",
            array_merge($courseIds, [$from, $to])
        );
        foreach ($rows as $r) {
            if ($studentId && $r['submitted']) {
                continue;
            }
            if ($studentId && strtotime($r['due_at']) < time() && !$r['allow_late']) {
                continue;
            }
            $items[] = ['type' => 'assignment', 'id' => $r['id'], 'title' => $r['title'], 'date' => $r['due_at'], 'course' => $r['course_title'],
                'color' => $r['color'], 'url' => '/assignments/' . $r['id'], 'submitted' => $r['submitted']];
        }

        $rows = db_all(
            "SELECT q.id, q.title, q.close_at, c.title AS course_title, c.color" .
            ($studentId ? ", (SELECT COUNT(*) FROM quiz_attempts t WHERE t.quiz_id = q.id AND t.user_id = " . (int) $studentId . " AND t.finished_at IS NOT NULL) AS attempts" : ", 0 AS attempts") . "
             FROM quizzes q JOIN courses c ON c.id = q.course_id
             WHERE q.course_id IN ($in) AND q.is_published = 1 AND q.close_at BETWEEN ? AND ?
             ORDER BY q.close_at ASC",
            array_merge($courseIds, [max($from, now()), $to])
        );
        foreach ($rows as $r) {
            if ($studentId && $r['attempts']) {
                continue;
            }
            $items[] = ['type' => 'quiz', 'id' => $r['id'], 'title' => $r['title'], 'date' => $r['close_at'], 'course' => $r['course_title'],
                'color' => $r['color'], 'url' => '/quizzes/' . $r['id'], 'submitted' => 0];
        }
        usort($items, function ($a, $b) { return strcmp($a['date'], $b['date']); });
        return array_slice($items, 0, $limit);
    }

    public function agenda()
    {
        $me = require_login();
        if ($me['role'] === 'admin') {
            $ids = array_column(db_all('SELECT id FROM courses'), 'id');
        } elseif ($me['role'] === 'teacher') {
            $ids = array_column(db_all('SELECT id FROM courses WHERE teacher_id = ?', [$me['id']]), 'id');
        } else {
            $ids = array_column(db_all('SELECT course_id AS id FROM enrollments WHERE user_id = ?', [$me['id']]), 'id');
        }
        $items = $this->upcomingItems($ids, 200, $me['role'] === 'student' ? (int) $me['id'] : null);
        $groups = [];
        foreach ($items as $it) {
            $groups[date('Y-m-d', strtotime($it['date']))][] = $it;
        }
        view('dashboard/agenda', ['title' => 'Agenda', 'groups' => $groups]);
    }
}
