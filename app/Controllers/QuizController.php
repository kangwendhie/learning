<?php

class QuizController
{
    private function load($id, $need = 'view')
    {
        $q = db_one('SELECT * FROM quizzes WHERE id = ?', [(int) $id]);
        if (!$q) {
            abort(404);
        }
        $course = load_course($q['course_id'], $need);
        if (!$q['is_published'] && !$course['can_manage']) {
            abort(404);
        }
        return [$q, $course];
    }

    private function questions($quizId, $withOptions = true)
    {
        $qs = db_all('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY position, id', [$quizId]);
        if ($withOptions && $qs) {
            $ids = array_column($qs, 'id');
            $opts = db_all('SELECT * FROM quiz_options WHERE question_id IN (' . db_in($ids) . ') ORDER BY position, id', $ids);
            $by = [];
            foreach ($opts as $o) {
                $by[$o['question_id']][] = $o;
            }
            foreach ($qs as &$q) {
                $q['options'] = $by[$q['id']] ?? [];
            }
            unset($q);
        }
        return $qs;
    }

    private function quizState($quiz)
    {
        $now = time();
        if ($quiz['open_at'] && strtotime($quiz['open_at']) > $now) {
            return 'upcoming';
        }
        if ($quiz['close_at'] && strtotime($quiz['close_at']) < $now) {
            return 'closed';
        }
        return 'open';
    }

    public function index($courseId)
    {
        $course = load_course($courseId, 'view');
        $pub = $course['can_manage'] ? '' : ' AND q.is_published = 1';
        $quizzes = db_all(
            "SELECT q.*, (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
                (SELECT COUNT(DISTINCT t.user_id) FROM quiz_attempts t WHERE t.quiz_id = q.id AND t.finished_at IS NOT NULL) AS takers,
                (SELECT MAX(t.score) FROM quiz_attempts t WHERE t.quiz_id = q.id AND t.user_id = ? AND t.finished_at IS NOT NULL) AS my_best,
                (SELECT COUNT(*) FROM quiz_attempts t WHERE t.quiz_id = q.id AND t.user_id = ? AND t.finished_at IS NOT NULL) AS my_attempts
             FROM quizzes q WHERE q.course_id = ? $pub ORDER BY q.created_at DESC",
            [uid(), uid(), $course['id']]
        );
        foreach ($quizzes as &$q) {
            $q['state'] = $this->quizState($q);
        }
        unset($q);
        view('quizzes/index', ['title' => 'Kuis · ' . $course['title'], 'course' => $course, 'quizzes' => $quizzes]);
    }

    public function create($courseId)
    {
        $course = load_course($courseId, 'manage');
        view('quizzes/form', ['title' => 'Buat Kuis', 'course' => $course, 'quiz' => null]);
    }

    private function collect()
    {
        return [
            'title' => mb_substr(input('title'), 0, 190),
            'description' => mb_substr(input('description'), 0, 5000),
            'time_limit' => max(0, min(600, input_int('time_limit'))),
            'max_attempts' => max(0, min(100, input_int('max_attempts', 1))),
            'pass_score' => max(0, min(100, input_int('pass_score', 70))),
            'shuffle_questions' => input_bool('shuffle_questions'),
            'show_answers' => input_bool('show_answers'),
            'open_at' => input_datetime('open_at'),
            'close_at' => input_datetime('close_at'),
            'is_published' => input_bool('is_published'),
        ];
    }

    public function store($courseId)
    {
        $course = load_course($courseId, 'manage');
        $data = $this->collect();
        if (mb_strlen($data['title']) < 3) {
            flash('error', 'Judul kuis minimal 3 karakter.');
            with_input();
            back();
        }
        $data['course_id'] = $course['id'];
        $data['created_at'] = now();
        $data['updated_at'] = now();
        $id = db_insert('quizzes', $data);
        flash('success', 'Kuis dibuat. Sekarang tambahkan soal-soalnya.');
        redirect('/quizzes/' . $id);
    }

    public function edit($id)
    {
        list($q, $course) = $this->load($id, 'manage');
        view('quizzes/form', ['title' => 'Pengaturan Kuis', 'course' => $course, 'quiz' => $q]);
    }

    public function update($id)
    {
        list($q, $course) = $this->load($id, 'manage');
        $data = $this->collect();
        if (mb_strlen($data['title']) < 3) {
            flash('error', 'Judul kuis minimal 3 karakter.');
            back();
        }
        $data['updated_at'] = now();
        db_update('quizzes', $data, 'id = ?', [$q['id']]);
        if ($data['is_published'] && !$q['is_published']) {
            notify(course_student_ids($course['id']), 'Kuis baru: ' . $data['title'] . ' (' . $course['title'] . ')', '/quizzes/' . $q['id'], 'quiz');
        }
        flash('success', 'Pengaturan kuis disimpan.');
        redirect('/quizzes/' . $q['id']);
    }

    public function destroy($id)
    {
        list($q, $course) = $this->load($id, 'manage');
        db_query('DELETE FROM quizzes WHERE id = ?', [$q['id']]);
        flash('success', 'Kuis dihapus.');
        redirect('/courses/' . $course['id'] . '/quizzes');
    }

    public function show($id)
    {
        list($q, $course) = $this->load($id, 'view');
        $state = $this->quizState($q);
        if ($course['can_manage']) {
            $attempts = db_all(
                'SELECT t.*, u.name, u.avatar, u.identity_number FROM quiz_attempts t JOIN users u ON u.id = t.user_id
                 WHERE t.quiz_id = ? ORDER BY u.name, t.started_at DESC',
                [$q['id']]
            );
            $finished = array_filter($attempts, function ($a) { return $a['finished_at'] !== null; });
            $scores = array_map('floatval', array_column($finished, 'score'));
            $summary = [
                'count' => count($finished),
                'avg' => $scores ? round(array_sum($scores) / count($scores), 1) : null,
                'max' => $scores ? max($scores) : null,
                'min' => $scores ? min($scores) : null,
                'passed' => count(array_filter($scores, function ($s) use ($q) { return $s >= $q['pass_score']; })),
            ];
            view('quizzes/manage', [
                'title' => $q['title'], 'quiz' => $q, 'course' => $course, 'state' => $state,
                'questions' => $this->questions($q['id']), 'attempts' => $attempts, 'summary' => $summary,
                'tab' => input('tab', 'questions'),
            ]);
            return;
        }
        $myAttempts = db_all('SELECT * FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? ORDER BY started_at DESC', [$q['id'], uid()]);
        $finishedCount = count(array_filter($myAttempts, function ($a) { return $a['finished_at'] !== null; }));
        $unfinished = null;
        foreach ($myAttempts as $a) {
            if ($a['finished_at'] === null) {
                $unfinished = $a;
            }
        }
        view('quizzes/show', [
            'title' => $q['title'], 'quiz' => $q, 'course' => $course, 'state' => $state,
            'questionCount' => (int) db_val('SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?', [$q['id']]),
            'myAttempts' => $myAttempts, 'finishedCount' => $finishedCount, 'unfinished' => $unfinished,
        ]);
    }

    // ----- Soal -----
    private function collectQuestion()
    {
        $texts = array_map('trim', (array) ($_POST['options'] ?? []));
        $correct = input_int('correct', -1);
        $opts = [];
        foreach ($texts as $i => $t) {
            if ($t !== '') {
                $opts[] = ['text' => mb_substr($t, 0, 2000), 'correct' => $i === $correct];
            }
        }
        $q = [
            'question' => mb_substr(input('question'), 0, 5000),
            'explanation' => mb_substr(input('explanation'), 0, 5000) ?: null,
            'points' => max(1, min(100, input_int('points', 1))),
        ];
        $err = null;
        if ($q['question'] === '') {
            $err = 'Teks pertanyaan wajib diisi.';
        } elseif (count($opts) < 2) {
            $err = 'Minimal 2 pilihan jawaban.';
        } elseif (!array_filter(array_column($opts, 'correct'))) {
            $err = 'Pilih satu jawaban yang benar (yang terisi).';
        }
        return [$q, $opts, $err];
    }

    private function saveOptions($questionId, array $opts)
    {
        db_query('DELETE FROM quiz_options WHERE question_id = ?', [$questionId]);
        foreach ($opts as $i => $o) {
            db_insert('quiz_options', ['question_id' => $questionId, 'option_text' => $o['text'], 'is_correct' => $o['correct'] ? 1 : 0, 'position' => $i + 1]);
        }
    }

    public function storeQuestion($quizId)
    {
        list($quiz, $course) = $this->load($quizId, 'manage');
        list($q, $opts, $err) = $this->collectQuestion();
        if ($err) {
            flash('error', $err);
            with_input();
            redirect('/quizzes/' . $quiz['id'] . '#add-question');
        }
        $q['quiz_id'] = $quiz['id'];
        $q['position'] = (int) db_val('SELECT COALESCE(MAX(position), 0) + 1 FROM quiz_questions WHERE quiz_id = ?', [$quiz['id']]);
        $q['created_at'] = now();
        $qid = db_insert('quiz_questions', $q);
        $this->saveOptions($qid, $opts);
        flash('success', 'Soal ditambahkan.');
        redirect('/quizzes/' . $quiz['id'] . '#add-question');
    }

    public function editQuestion($id)
    {
        $question = db_one('SELECT * FROM quiz_questions WHERE id = ?', [(int) $id]);
        if (!$question) {
            abort(404);
        }
        list($quiz, $course) = $this->load($question['quiz_id'], 'manage');
        $question['options'] = db_all('SELECT * FROM quiz_options WHERE question_id = ? ORDER BY position, id', [$question['id']]);
        view('quizzes/question_edit', ['title' => 'Ubah Soal', 'quiz' => $quiz, 'course' => $course, 'question' => $question]);
    }

    public function updateQuestion($id)
    {
        $question = db_one('SELECT * FROM quiz_questions WHERE id = ?', [(int) $id]);
        if (!$question) {
            abort(404);
        }
        list($quiz, $course) = $this->load($question['quiz_id'], 'manage');
        list($q, $opts, $err) = $this->collectQuestion();
        if ($err) {
            flash('error', $err);
            back();
        }
        db_update('quiz_questions', $q, 'id = ?', [$question['id']]);
        $this->saveOptions($question['id'], $opts);
        flash('success', 'Soal diperbarui.');
        redirect('/quizzes/' . $quiz['id'] . '#q-' . $question['id']);
    }

    public function deleteQuestion($id)
    {
        $question = db_one('SELECT * FROM quiz_questions WHERE id = ?', [(int) $id]);
        if (!$question) {
            abort(404);
        }
        list($quiz, $course) = $this->load($question['quiz_id'], 'manage');
        db_query('DELETE FROM quiz_questions WHERE id = ?', [$question['id']]);
        flash('success', 'Soal dihapus.');
        redirect('/quizzes/' . $quiz['id']);
    }

    /**
     * Impor soal format Aiken:
     *   Pertanyaan
     *   A. Pilihan
     *   B. Pilihan
     *   ANSWER: B
     */
    public function importQuestions($quizId)
    {
        list($quiz, $course) = $this->load($quizId, 'manage');
        $text = str_replace(["\r\n", "\r"], "\n", (string) ($_POST['aiken'] ?? ''));
        $blocks = preg_split("/\n\s*\n/", trim($text));
        $pos = (int) db_val('SELECT COALESCE(MAX(position), 0) FROM quiz_questions WHERE quiz_id = ?', [$quiz['id']]);
        $ok = 0;
        $fail = 0;
        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), 'strlen'));
            if (count($lines) < 4) {
                if ($lines) {
                    $fail++;
                }
                continue;
            }
            $qLines = [];
            $opts = [];
            $answer = null;
            foreach ($lines as $ln) {
                if (preg_match('/^(?:ANSWER|JAWABAN|KUNCI)\s*[:=]\s*([A-H])\b/i', $ln, $m)) {
                    $answer = strtoupper($m[1]);
                } elseif (preg_match('/^\*?\s*([A-H])[\.\)]\s+(.+)$/', $ln, $m)) {
                    $opts[strtoupper($m[1])] = $m[2];
                    if ($ln[0] === '*') {
                        $answer = strtoupper($m[1]);
                    }
                } elseif (!$opts) {
                    $qLines[] = preg_replace('/^\d+[\.\)]\s*/', '', $ln);
                }
            }
            if (!$qLines || count($opts) < 2 || !$answer || !isset($opts[$answer])) {
                $fail++;
                continue;
            }
            $qid = db_insert('quiz_questions', [
                'quiz_id' => $quiz['id'], 'question' => mb_substr(implode("\n", $qLines), 0, 5000),
                'points' => 1, 'position' => ++$pos, 'created_at' => now(),
            ]);
            $list = [];
            foreach ($opts as $letter => $t) {
                $list[] = ['text' => mb_substr($t, 0, 2000), 'correct' => $letter === $answer];
            }
            $this->saveOptions($qid, $list);
            $ok++;
        }
        flash($ok ? 'success' : 'error', $ok . ' soal berhasil diimpor.' . ($fail ? ' ' . $fail . ' blok gagal dibaca — periksa formatnya.' : ''));
        redirect('/quizzes/' . $quiz['id']);
    }

    // ----- Pengerjaan -----
    public function start($id)
    {
        list($quiz, $course) = $this->load($id, 'view');
        if (!$course['is_enrolled']) {
            flash('info', 'Mode pratinjau: hanya peserta yang dapat mengerjakan kuis.');
            redirect('/quizzes/' . $quiz['id']);
        }
        $unfinished = db_one('SELECT * FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND finished_at IS NULL ORDER BY id DESC LIMIT 1', [$quiz['id'], uid()]);
        if ($unfinished) {
            redirect('/attempts/' . $unfinished['id']);
        }
        $state = $this->quizState($quiz);
        if ($state !== 'open') {
            flash('error', $state === 'upcoming' ? 'Kuis belum dibuka.' : 'Kuis sudah ditutup.');
            redirect('/quizzes/' . $quiz['id']);
        }
        $count = (int) db_val('SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?', [$quiz['id']]);
        if (!$count) {
            flash('error', 'Kuis ini belum memiliki soal.');
            redirect('/quizzes/' . $quiz['id']);
        }
        $done = (int) db_val('SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND finished_at IS NOT NULL', [$quiz['id'], uid()]);
        if ($quiz['max_attempts'] > 0 && $done >= $quiz['max_attempts']) {
            flash('error', 'Kesempatan mengerjakan kuis sudah habis.');
            redirect('/quizzes/' . $quiz['id']);
        }
        $aid = db_insert('quiz_attempts', ['quiz_id' => $quiz['id'], 'user_id' => uid(), 'started_at' => now(), 'total_questions' => $count]);
        redirect('/attempts/' . $aid);
    }

    private function loadAttempt($id)
    {
        $a = db_one('SELECT * FROM quiz_attempts WHERE id = ?', [(int) $id]);
        if (!$a) {
            abort(404);
        }
        list($quiz, $course) = $this->load($a['quiz_id'], 'view');
        if ((int) $a['user_id'] !== uid() && !$course['can_manage']) {
            abort(403);
        }
        return [$a, $quiz, $course];
    }

    private function deadline($attempt, $quiz)
    {
        $deadline = null;
        if ($quiz['time_limit'] > 0) {
            $deadline = strtotime($attempt['started_at']) + $quiz['time_limit'] * 60;
        }
        if ($quiz['close_at']) {
            $close = strtotime($quiz['close_at']);
            $deadline = $deadline ? min($deadline, $close) : $close;
        }
        return $deadline;
    }

    private function orderedQuestions($attempt, $quiz)
    {
        $qs = $this->questions($quiz['id']);
        if ($quiz['shuffle_questions']) {
            usort($qs, function ($a, $b) use ($attempt) {
                return crc32($attempt['id'] . '-' . $a['id']) <=> crc32($attempt['id'] . '-' . $b['id']);
            });
        }
        return $qs;
    }

    public function attempt($id)
    {
        list($attempt, $quiz, $course) = $this->loadAttempt($id);
        $questions = $this->orderedQuestions($attempt, $quiz);
        if ($attempt['finished_at'] === null) {
            if ((int) $attempt['user_id'] !== uid()) {
                flash('info', 'Peserta masih mengerjakan kuis ini.');
                redirect('/quizzes/' . $quiz['id'] . '?tab=results');
            }
            $deadline = $this->deadline($attempt, $quiz);
            if ($deadline && time() > $deadline + 30) {
                $this->finalize($attempt, $quiz, []);
                flash('warning', 'Waktu pengerjaan telah habis.');
                redirect('/attempts/' . $attempt['id']);
            }
            view('quizzes/take', [
                'title' => $quiz['title'], 'quiz' => $quiz, 'course' => $course, 'attempt' => $attempt,
                'questions' => $questions, 'remaining' => $deadline ? max(0, $deadline - time()) : null,
            ]);
            return;
        }
        $answers = json_decode($attempt['answers'] ?: '{}', true) ?: [];
        $student = db_one('SELECT id, name, avatar FROM users WHERE id = ?', [$attempt['user_id']]);
        view('quizzes/result', [
            'title' => 'Hasil · ' . $quiz['title'], 'quiz' => $quiz, 'course' => $course, 'attempt' => $attempt,
            'questions' => $questions, 'answers' => $answers, 'student' => $student,
            'reveal' => $course['can_manage'] || $quiz['show_answers'],
        ]);
    }

    private function finalize($attempt, $quiz, array $posted)
    {
        $questions = $this->questions($quiz['id']);
        $total = 0;
        $earned = 0;
        $correct = 0;
        $answers = [];
        foreach ($questions as $q) {
            $total += (int) $q['points'];
            $chosen = isset($posted[$q['id']]) ? (int) $posted[$q['id']] : 0;
            $answers[$q['id']] = $chosen ?: null;
            foreach ($q['options'] as $o) {
                if ((int) $o['id'] === $chosen && $o['is_correct']) {
                    $earned += (int) $q['points'];
                    $correct++;
                }
            }
        }
        $score = $total > 0 ? round($earned / $total * 100, 2) : 0;
        db_update('quiz_attempts', [
            'finished_at' => now(), 'score' => $score, 'correct_count' => $correct,
            'total_questions' => count($questions), 'answers' => json_encode($answers),
        ], 'id = ? AND finished_at IS NULL', [$attempt['id']]);
        return $score;
    }

    public function submitAttempt($id)
    {
        list($attempt, $quiz, $course) = $this->loadAttempt($id);
        if ((int) $attempt['user_id'] !== uid()) {
            abort(403);
        }
        if ($attempt['finished_at'] !== null) {
            redirect('/attempts/' . $attempt['id']);
        }
        $posted = is_array($_POST['answer'] ?? null) ? $_POST['answer'] : [];
        $score = $this->finalize($attempt, $quiz, $posted);
        notify($course['teacher_id'], user()['name'] . ' menyelesaikan kuis "' . $quiz['title'] . '" (nilai ' . score_fmt($score) . ')', '/quizzes/' . $quiz['id'] . '?tab=results', 'quiz');
        flash('success', 'Jawaban terkirim! Nilai Anda: ' . score_fmt($score));
        redirect('/attempts/' . $attempt['id']);
    }

    public function deleteAttempt($id)
    {
        list($attempt, $quiz, $course) = $this->loadAttempt($id);
        if (!$course['can_manage']) {
            abort(403);
        }
        db_query('DELETE FROM quiz_attempts WHERE id = ?', [$attempt['id']]);
        flash('success', 'Percobaan dihapus. Peserta dapat mengerjakan ulang.');
        redirect('/quizzes/' . $quiz['id'] . '?tab=results');
    }
}
