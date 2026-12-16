<?php

class GradeController
{
    /**
     * Hitung matriks nilai (skala 0-100) untuk peserta pada sebuah kelas.
     * Nilai akhir = rata-rata seluruh item yang sudah dinilai; item yang tenggatnya
     * sudah lewat namun tidak dikerjakan dihitung 0.
     */
    public static function compute($courseId, array $studentIds)
    {
        $items = [];
        foreach (db_all('SELECT id, title, max_score, due_at FROM assignments WHERE course_id = ? AND is_published = 1 ORDER BY (due_at IS NULL), due_at, id', [$courseId]) as $a) {
            $items['a' . $a['id']] = ['type' => 'assignment', 'id' => $a['id'], 'title' => $a['title'], 'max' => (float) $a['max_score'],
                'closed' => $a['due_at'] && strtotime($a['due_at']) < time()];
        }
        foreach (db_all('SELECT id, title, close_at FROM quizzes WHERE course_id = ? AND is_published = 1 ORDER BY created_at, id', [$courseId]) as $q) {
            $items['q' . $q['id']] = ['type' => 'quiz', 'id' => $q['id'], 'title' => $q['title'], 'max' => 100.0,
                'closed' => $q['close_at'] && strtotime($q['close_at']) < time()];
        }
        $matrix = [];
        foreach ($studentIds as $sid) {
            $matrix[$sid] = [];
        }
        if ($studentIds && $items) {
            $in = db_in($studentIds);
            $rows = db_all(
                "SELECT s.user_id, s.assignment_id, s.score FROM submissions s JOIN assignments a ON a.id = s.assignment_id
                 WHERE a.course_id = ? AND s.user_id IN ($in) AND s.score IS NOT NULL",
                array_merge([$courseId], $studentIds)
            );
            foreach ($rows as $r) {
                $key = 'a' . $r['assignment_id'];
                if (isset($items[$key])) {
                    $matrix[$r['user_id']][$key] = round((float) $r['score'] / max(1, $items[$key]['max']) * 100, 2);
                }
            }
            $rows = db_all(
                "SELECT t.user_id, t.quiz_id, MAX(t.score) AS score FROM quiz_attempts t JOIN quizzes q ON q.id = t.quiz_id
                 WHERE q.course_id = ? AND t.user_id IN ($in) AND t.finished_at IS NOT NULL GROUP BY t.user_id, t.quiz_id",
                array_merge([$courseId], $studentIds)
            );
            foreach ($rows as $r) {
                $key = 'q' . $r['quiz_id'];
                if (isset($items[$key])) {
                    $matrix[$r['user_id']][$key] = (float) $r['score'];
                }
            }
        }
        $finals = [];
        foreach ($matrix as $sid => $scores) {
            $sum = 0;
            $n = 0;
            foreach ($items as $key => $it) {
                if (isset($scores[$key])) {
                    $sum += $scores[$key];
                    $n++;
                } elseif ($it['closed']) {
                    $n++;
                }
            }
            $finals[$sid] = $n ? round($sum / $n, 1) : null;
        }
        return [$items, $matrix, $finals];
    }

    public function course($id)
    {
        $course = load_course($id, 'view');
        if ($course['can_manage']) {
            $students = db_all('SELECT u.id, u.name, u.avatar, u.identity_number FROM enrollments e JOIN users u ON u.id = e.user_id WHERE e.course_id = ? ORDER BY u.name', [$course['id']]);
            list($items, $matrix, $finals) = self::compute($course['id'], array_map('intval', array_column($students, 'id')));
            view('grades/course', ['title' => 'Buku Nilai · ' . $course['title'], 'course' => $course, 'students' => $students, 'items' => $items, 'matrix' => $matrix, 'finals' => $finals]);
            return;
        }
        list($items, $matrix, $finals) = self::compute($course['id'], [uid()]);
        $feedback = [];
        foreach (db_all('SELECT s.assignment_id, s.feedback, s.submitted_at FROM submissions s JOIN assignments a ON a.id = s.assignment_id WHERE a.course_id = ? AND s.user_id = ?', [$course['id'], uid()]) as $r) {
            $feedback['a' . $r['assignment_id']] = $r;
        }
        view('grades/mine_course', ['title' => 'Nilai Saya · ' . $course['title'], 'course' => $course, 'items' => $items, 'scores' => $matrix[uid()] ?? [], 'final' => $finals[uid()] ?? null, 'feedback' => $feedback]);
    }

    public function export($id)
    {
        $course = load_course($id, 'manage');
        $students = db_all('SELECT u.id, u.name, u.email, u.identity_number FROM enrollments e JOIN users u ON u.id = e.user_id WHERE e.course_id = ? ORDER BY u.name', [$course['id']]);
        list($items, $matrix, $finals) = self::compute($course['id'], array_map('intval', array_column($students, 'id')));
        $filename = 'nilai-' . preg_replace('/[^a-z0-9]+/i', '-', strtolower($course['code'] ?: $course['title'])) . '-' . date('Ymd') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM agar terbaca benar di Excel
        $head = ['No', 'Nama', 'NIS/NIM', 'Email'];
        foreach ($items as $it) {
            $head[] = ($it['type'] === 'quiz' ? 'Kuis: ' : 'Tugas: ') . $it['title'];
        }
        $head[] = 'Nilai Akhir';
        fputcsv($out, $head, ';');
        foreach ($students as $i => $s) {
            $row = [$i + 1, $s['name'], $s['identity_number'], $s['email']];
            foreach ($items as $key => $it) {
                $row[] = isset($matrix[$s['id']][$key]) ? str_replace('.', ',', (string) $matrix[$s['id']][$key]) : '';
            }
            $row[] = $finals[$s['id']] !== null ? str_replace('.', ',', (string) $finals[$s['id']]) : '';
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }

    public function mine()
    {
        $me = require_login();
        if ($me['role'] !== 'student') {
            redirect('/courses');
        }
        $courses = db_all('SELECT c.* FROM courses c JOIN enrollments e ON e.course_id = c.id WHERE e.user_id = ? ORDER BY c.title', [$me['id']]);
        $rows = [];
        foreach ($courses as $c) {
            list($items, $matrix, $finals) = self::compute($c['id'], [(int) $me['id']]);
            $rows[] = ['course' => $c, 'items' => count($items), 'graded' => count($matrix[$me['id']] ?? []), 'final' => $finals[$me['id']] ?? null, 'progress' => course_progress($c['id'], $me['id'])];
        }
        view('grades/mine', ['title' => 'Nilai Saya', 'rows' => $rows]);
    }
}
