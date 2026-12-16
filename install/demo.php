<?php
/**
 * Data contoh untuk mencoba aplikasi.
 */
function install_demo_data(PDO $pdo)
{
    $now = time();
    $dt = function ($offsetSec) use ($now) { return date('Y-m-d H:i:s', $now + $offsetSec); };
    $day = 86400;
    $ins = function ($table, array $data) use ($pdo) {
        $cols = array_keys($data);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        $pdo->prepare($sql)->execute(array_values($data));
        return (int) $pdo->lastInsertId();
    };

    // Pengguna
    $teacher = $ins('users', ['name' => 'Budi Santoso, S.Pd.', 'email' => 'guru@demo.test', 'password' => password_hash('guru12345', PASSWORD_DEFAULT), 'role' => 'teacher', 'identity_number' => '198702142015031002', 'bio' => 'Pengajar Matematika & Informatika.', 'is_active' => 1, 'created_at' => $dt(-30 * $day)]);
    $s1 = $ins('users', ['name' => 'Ani Lestari', 'email' => 'siswa@demo.test', 'password' => password_hash('siswa12345', PASSWORD_DEFAULT), 'role' => 'student', 'identity_number' => '2024001', 'is_active' => 1, 'created_at' => $dt(-20 * $day)]);
    $s2 = $ins('users', ['name' => 'Rizky Pratama', 'email' => 'siswa2@demo.test', 'password' => password_hash('siswa12345', PASSWORD_DEFAULT), 'role' => 'student', 'identity_number' => '2024002', 'is_active' => 1, 'created_at' => $dt(-19 * $day)]);
    $s3 = $ins('users', ['name' => 'Dewi Kartika', 'email' => 'siswa3@demo.test', 'password' => password_hash('siswa12345', PASSWORD_DEFAULT), 'role' => 'student', 'identity_number' => '2024003', 'is_active' => 1, 'created_at' => $dt(-18 * $day)]);
    // Pendaftaran mandiri yang menunggu verifikasi admin
    $ins('users', ['name' => 'Putri Ayu Ningsih', 'email' => 'putri@demo.test', 'password' => password_hash('siswa12345', PASSWORD_DEFAULT), 'role' => 'student', 'identity_number' => '2024015', 'phone' => '081234567890', 'registration_note' => 'X IPA 2', 'is_active' => 1, 'approval_status' => 'pending', 'created_at' => $dt(-5 * 3600)]);
    $ins('users', ['name' => 'Fajar Nugroho', 'email' => 'fajar@demo.test', 'password' => password_hash('siswa12345', PASSWORD_DEFAULT), 'role' => 'student', 'identity_number' => '2024021', 'registration_note' => 'X IPS 1', 'is_active' => 1, 'approval_status' => 'pending', 'created_at' => $dt(-50 * 60)]);

    // Kategori
    $catMath = $ins('categories', ['name' => 'Matematika', 'color' => '#4f46e5', 'created_at' => $dt(-30 * $day)]);
    $catIt = $ins('categories', ['name' => 'Informatika', 'color' => '#0d9488', 'created_at' => $dt(-30 * $day)]);
    $ins('categories', ['name' => 'Bahasa', 'color' => '#db2777', 'created_at' => $dt(-30 * $day)]);

    // ===== Kelas 1: Matematika =====
    $c1 = $ins('courses', [
        'category_id' => $catMath, 'teacher_id' => $teacher, 'code' => 'MTK-X', 'title' => 'Matematika Dasar — Kelas X',
        'description' => "Kelas ini membahas konsep dasar matematika: bilangan bulat, persamaan linear, dan fungsi.\nTujuan: peserta mampu menyelesaikan soal-soal dasar secara mandiri dan sistematis.",
        'color' => '#4f46e5', 'period' => 'Semester Ganjil 2026/2027', 'enroll_code' => 'MTK10X', 'enroll_type' => 'code', 'is_published' => 1,
        'created_at' => $dt(-25 * $day), 'updated_at' => $dt(-2 * $day),
    ]);
    $m1 = $ins('modules', ['course_id' => $c1, 'title' => 'Pertemuan 1 — Bilangan Bulat', 'position' => 1, 'created_at' => $dt(-25 * $day)]);
    $m2 = $ins('modules', ['course_id' => $c1, 'title' => 'Pertemuan 2 — Persamaan Linear Satu Variabel', 'position' => 2, 'created_at' => $dt(-25 * $day)]);

    $l1 = $ins('lessons', ['module_id' => $m1, 'course_id' => $c1, 'title' => 'Pengenalan Bilangan Bulat', 'type' => 'text', 'duration_min' => 10, 'position' => 1, 'is_published' => 1, 'created_at' => $dt(-24 * $day),
        'content' => '<h2>Apa itu bilangan bulat?</h2><p>Bilangan bulat adalah himpunan bilangan yang terdiri dari <strong>bilangan bulat negatif</strong>, <strong>nol</strong>, dan <strong>bilangan bulat positif</strong>.</p><blockquote>ℤ = { …, −3, −2, −1, 0, 1, 2, 3, … }</blockquote><h3>Sifat-sifat penting</h3><ul><li>Penjumlahan dua bilangan bulat selalu menghasilkan bilangan bulat (tertutup).</li><li>Setiap bilangan bulat <em>a</em> memiliki lawan <em>−a</em> sehingga <em>a + (−a) = 0</em>.</li><li>Pada garis bilangan, nilai semakin besar ke arah kanan.</li></ul><h3>Contoh</h3><p>Suhu di puncak gunung pagi ini −4°C dan siang hari naik 9°C. Suhu siang hari adalah <strong>−4 + 9 = 5°C</strong>.</p>']);
    $l2 = $ins('lessons', ['module_id' => $m1, 'course_id' => $c1, 'title' => 'Operasi Hitung Bilangan Bulat', 'type' => 'text', 'duration_min' => 15, 'position' => 2, 'is_published' => 1, 'created_at' => $dt(-24 * $day),
        'content' => '<h2>Aturan tanda perkalian & pembagian</h2><table><thead><tr><th>Operasi</th><th>Hasil</th></tr></thead><tbody><tr><td>(+) × (+)</td><td>+</td></tr><tr><td>(+) × (−)</td><td>−</td></tr><tr><td>(−) × (+)</td><td>−</td></tr><tr><td>(−) × (−)</td><td>+</td></tr></tbody></table><p>Aturan yang sama berlaku untuk pembagian.</p><h3>Latihan singkat</h3><ol><li>(−6) × 4 = …</li><li>(−18) : (−3) = …</li><li>7 − (−5) = …</li></ol>']);
    $ins('lessons', ['module_id' => $m1, 'course_id' => $c1, 'title' => 'Bacaan Tambahan: Bilangan Bulat (Wikipedia)', 'type' => 'link', 'external_url' => 'https://id.wikipedia.org/wiki/Bilangan_bulat', 'duration_min' => 10, 'position' => 3, 'is_published' => 1, 'created_at' => $dt(-24 * $day),
        'content' => '<p>Baca artikel berikut untuk memperdalam pemahaman tentang sejarah dan sifat bilangan bulat.</p>']);
    $ins('lessons', ['module_id' => $m2, 'course_id' => $c1, 'title' => 'Konsep Persamaan Linear', 'type' => 'text', 'duration_min' => 15, 'position' => 1, 'is_published' => 1, 'created_at' => $dt(-20 * $day),
        'content' => '<h2>Bentuk umum</h2><p>Persamaan linear satu variabel berbentuk <code>ax + b = c</code> dengan <em>a ≠ 0</em>.</p><h3>Langkah penyelesaian</h3><ol><li>Pindahkan konstanta ke ruas kanan.</li><li>Bagi kedua ruas dengan koefisien variabel.</li></ol><p><strong>Contoh:</strong> 3x + 5 = 20 → 3x = 15 → <strong>x = 5</strong></p>']);
    $ins('lessons', ['module_id' => $m2, 'course_id' => $c1, 'title' => 'Soal Cerita Persamaan Linear', 'type' => 'text', 'duration_min' => 20, 'position' => 2, 'is_published' => 1, 'created_at' => $dt(-20 * $day),
        'content' => '<p>Harga 3 buku dan sebuah pena adalah Rp25.000. Jika harga pena Rp4.000, berapakah harga sebuah buku?</p><p><strong>Penyelesaian:</strong> 3b + 4.000 = 25.000 → 3b = 21.000 → b = Rp7.000.</p>']);

    $a1 = $ins('assignments', ['course_id' => $c1, 'title' => 'Latihan Soal Bilangan Bulat', 'description' => '<p>Kerjakan 10 soal pada lembar kerja, lalu unggah foto/scan jawaban Anda dalam format PDF atau JPG.</p><ul><li>Tulis nama dan NIS di bagian atas.</li><li>Sertakan langkah pengerjaan.</li></ul>',
        'due_at' => $dt(5 * $day), 'max_score' => 100, 'allow_late' => 1, 'is_published' => 1, 'created_at' => $dt(-10 * $day)]);
    $ins('assignments', ['course_id' => $c1, 'title' => 'Proyek Mini: Persamaan Linear di Kehidupan Sehari-hari', 'description' => '<p>Buat 3 soal cerita persamaan linear dari pengalaman sehari-hari beserta penyelesaiannya.</p>',
        'due_at' => $dt(12 * $day), 'max_score' => 100, 'allow_late' => 0, 'is_published' => 1, 'created_at' => $dt(-3 * $day)]);

    $ins('submissions', ['assignment_id' => $a1, 'user_id' => $s1, 'content' => 'Berikut jawaban saya. Langkah-langkah sudah saya tuliskan lengkap.', 'submitted_at' => $dt(-2 * $day), 'score' => 88, 'feedback' => 'Bagus! Perhatikan lagi tanda negatif pada soal nomor 7.', 'graded_at' => $dt(-1 * $day), 'graded_by' => $teacher]);
    $ins('submissions', ['assignment_id' => $a1, 'user_id' => $s2, 'content' => 'Jawaban: 1) -24  2) 6  3) 12 …', 'submitted_at' => $dt(-1 * $day)]);

    $quiz = $ins('quizzes', ['course_id' => $c1, 'title' => 'Kuis 1: Bilangan Bulat', 'description' => 'Pilih satu jawaban yang paling tepat. Waktu pengerjaan 15 menit.', 'time_limit' => 15, 'max_attempts' => 2, 'pass_score' => 70,
        'shuffle_questions' => 0, 'show_answers' => 1, 'open_at' => null, 'close_at' => $dt(9 * $day), 'is_published' => 1, 'created_at' => $dt(-8 * $day)]);
    $questions = [
        ['Hasil dari (−6) × 4 adalah …', ['−24', '24', '−10', '10'], 0, 'Positif × negatif = negatif, sehingga hasilnya −24.'],
        ['Hasil dari (−18) : (−3) adalah …', ['−6', '6', '−15', '21'], 1, 'Negatif : negatif = positif.'],
        ['7 − (−5) = …', ['2', '−12', '12', '−2'], 2, 'Mengurangi bilangan negatif sama dengan menambah: 7 + 5 = 12.'],
        ['Bilangan bulat yang terletak di antara −3 dan 2 adalah …', ['−3, −2, −1, 0, 1, 2', '−2, −1, 0, 1', '−2, −1, 1', '−1, 0, 1'], 1, null],
        ['Suhu −4°C naik 9°C. Suhu sekarang adalah …', ['−13°C', '13°C', '−5°C', '5°C'], 3, '−4 + 9 = 5.'],
    ];
    foreach ($questions as $i => $q) {
        $qid = $ins('quiz_questions', ['quiz_id' => $quiz, 'question' => $q[0], 'explanation' => $q[3], 'points' => 1, 'position' => $i + 1, 'created_at' => $dt(-8 * $day)]);
        foreach ($q[1] as $j => $opt) {
            $ins('quiz_options', ['question_id' => $qid, 'option_text' => $opt, 'is_correct' => $j === $q[2] ? 1 : 0, 'position' => $j + 1]);
        }
    }
    // Ani sudah mengerjakan kuis (4 dari 5 benar)
    $optIds = $pdo->query('SELECT o.id, o.question_id, o.is_correct FROM quiz_options o JOIN quiz_questions q ON q.id = o.question_id WHERE q.quiz_id = ' . (int) $quiz . ' ORDER BY q.position, o.position')->fetchAll(PDO::FETCH_ASSOC);
    $answers = [];
    $qi = 0;
    foreach ($optIds as $o) {
        if (!isset($answers[$o['question_id']])) {
            $qi++;
            $answers[$o['question_id']] = null;
        }
        if ($qi === 4) {
            if ($answers[$o['question_id']] === null && !$o['is_correct']) {
                $answers[$o['question_id']] = (int) $o['id'];
            }
        } elseif ($o['is_correct']) {
            $answers[$o['question_id']] = (int) $o['id'];
        }
    }
    $ins('quiz_attempts', ['quiz_id' => $quiz, 'user_id' => $s1, 'started_at' => $dt(-3 * $day), 'finished_at' => $dt(-3 * $day + 540), 'score' => 80, 'correct_count' => 4, 'total_questions' => 5, 'answers' => json_encode($answers)]);

    $ins('announcements', ['course_id' => $c1, 'user_id' => $teacher, 'title' => 'Selamat datang di kelas Matematika Dasar!', 'body' => "Halo semuanya 👋\nSilakan pelajari materi Pertemuan 1 terlebih dahulu, lalu kerjakan Kuis 1 sebelum tenggat. Jangan ragu bertanya di forum diskusi.", 'created_at' => $dt(-7 * $day)]);
    $d1 = $ins('discussions', ['course_id' => $c1, 'user_id' => $s1, 'title' => 'Kenapa negatif × negatif hasilnya positif?', 'body' => 'Saya masih bingung kenapa (−2) × (−3) = 6, bukan −6. Ada yang bisa jelaskan dengan contoh sederhana?', 'is_pinned' => 0, 'created_at' => $dt(-4 * $day), 'updated_at' => $dt(-3 * $day)]);
    $ins('discussion_replies', ['discussion_id' => $d1, 'user_id' => $teacher, 'body' => "Pertanyaan bagus, Ani! Bayangkan perkalian dengan bilangan negatif sebagai \"membalik arah\" pada garis bilangan. Membalik arah dua kali akan kembali ke arah semula (positif).", 'created_at' => $dt(-3 * $day)]);
    $ins('discussion_replies', ['discussion_id' => $d1, 'user_id' => $s2, 'body' => 'Oh begitu, jadi seperti "bukan tidak" = "iya" ya Pak. Terima kasih!', 'created_at' => $dt(-3 * $day + 3600)]);

    // ===== Kelas 2: Pemrograman Web =====
    $c2 = $ins('courses', [
        'category_id' => $catIt, 'teacher_id' => $teacher, 'code' => 'IF-101', 'title' => 'Dasar Pemrograman Web',
        'description' => "Belajar membuat halaman web dari nol menggunakan HTML dan CSS.\nCocok untuk pemula, tidak memerlukan pengalaman pemrograman sebelumnya.",
        'color' => '#0d9488', 'period' => 'Semester Ganjil 2026/2027', 'enroll_code' => 'WEB101', 'enroll_type' => 'open', 'is_published' => 1,
        'created_at' => $dt(-22 * $day), 'updated_at' => $dt(-1 * $day),
    ]);
    $m3 = $ins('modules', ['course_id' => $c2, 'title' => 'Minggu 1 — Mengenal HTML', 'position' => 1, 'created_at' => $dt(-22 * $day)]);
    $m4 = $ins('modules', ['course_id' => $c2, 'title' => 'Minggu 2 — Mempercantik dengan CSS', 'position' => 2, 'created_at' => $dt(-22 * $day)]);
    $l5 = $ins('lessons', ['module_id' => $m3, 'course_id' => $c2, 'title' => 'Struktur Dasar Dokumen HTML', 'type' => 'text', 'duration_min' => 15, 'position' => 1, 'is_published' => 1, 'created_at' => $dt(-21 * $day),
        'content' => '<p>Setiap halaman web dimulai dari kerangka HTML berikut:</p><pre><code>&lt;!DOCTYPE html&gt;
&lt;html lang="id"&gt;
&lt;head&gt;
  &lt;meta charset="utf-8"&gt;
  &lt;title&gt;Halaman Pertamaku&lt;/title&gt;
&lt;/head&gt;
&lt;body&gt;
  &lt;h1&gt;Halo, Dunia!&lt;/h1&gt;
&lt;/body&gt;
&lt;/html&gt;</code></pre><p>Simpan sebagai <code>index.html</code> lalu buka di peramban.</p>']);
    $ins('lessons', ['module_id' => $m3, 'course_id' => $c2, 'title' => 'Tag Teks, Tautan & Gambar', 'type' => 'text', 'duration_min' => 20, 'position' => 2, 'is_published' => 1, 'created_at' => $dt(-21 * $day),
        'content' => '<ul><li><code>&lt;h1&gt;</code>–<code>&lt;h6&gt;</code> untuk judul</li><li><code>&lt;p&gt;</code> untuk paragraf</li><li><code>&lt;a href="…"&gt;</code> untuk tautan</li><li><code>&lt;img src="…" alt="…"&gt;</code> untuk gambar</li></ul>']);
    $ins('lessons', ['module_id' => $m3, 'course_id' => $c2, 'title' => 'Referensi HTML (MDN Web Docs)', 'type' => 'link', 'external_url' => 'https://developer.mozilla.org/id/docs/Web/HTML', 'position' => 3, 'is_published' => 1, 'created_at' => $dt(-21 * $day), 'content' => '']);
    $ins('lessons', ['module_id' => $m4, 'course_id' => $c2, 'title' => 'Selector, Warna & Font', 'type' => 'text', 'duration_min' => 20, 'position' => 1, 'is_published' => 1, 'created_at' => $dt(-15 * $day),
        'content' => '<pre><code>h1 {
  color: #4f46e5;
  font-family: system-ui, sans-serif;
}</code></pre><p>Selector menentukan elemen mana yang diberi gaya.</p>']);
    $ins('assignments', ['course_id' => $c2, 'title' => 'Membuat Halaman Profil Sederhana', 'description' => '<p>Buat halaman profil diri menggunakan HTML & CSS. Kumpulkan dalam bentuk <strong>.zip</strong> atau tautan GitHub Pages.</p>',
        'due_at' => $dt(10 * $day), 'max_score' => 100, 'allow_late' => 1, 'is_published' => 1, 'created_at' => $dt(-5 * $day)]);
    $ins('announcements', ['course_id' => $c2, 'user_id' => $teacher, 'title' => 'Siapkan teks editor', 'body' => 'Sebelum Minggu 1, silakan pasang Visual Studio Code atau editor teks favorit Anda.', 'created_at' => $dt(-6 * $day)]);

    // Pendaftaran & progres
    foreach ([[$c1, $s1], [$c1, $s2], [$c1, $s3], [$c2, $s1], [$c2, $s3]] as $e) {
        $ins('enrollments', ['course_id' => $e[0], 'user_id' => $e[1], 'enrolled_at' => $dt(-15 * $day)]);
    }
    foreach ([[$s1, $l1, $c1], [$s1, $l2, $c1], [$s2, $l1, $c1], [$s1, $l5, $c2], [$s3, $l1, $c1]] as $p) {
        $ins('lesson_progress', ['user_id' => $p[0], 'lesson_id' => $p[1], 'course_id' => $p[2], 'completed_at' => $dt(-random_int(0, 6) * $day)]);
    }

    // Notifikasi
    $ins('notifications', ['user_id' => $s1, 'title' => 'Tugas "Latihan Soal Bilangan Bulat" telah dinilai: 88/100', 'link' => '/assignments/' . $a1, 'icon' => 'award', 'is_read' => 0, 'created_at' => $dt(-1 * $day)]);
    $ins('notifications', ['user_id' => $s1, 'title' => 'Budi Santoso, S.Pd. membalas diskusi "Kenapa negatif × negatif hasilnya positif?"', 'link' => '/discussions/' . $d1, 'icon' => 'message', 'is_read' => 0, 'created_at' => $dt(-3 * $day)]);
    $ins('notifications', ['user_id' => $teacher, 'title' => 'Rizky Pratama mengumpulkan tugas "Latihan Soal Bilangan Bulat"', 'link' => '/assignments/' . $a1 . '?filter=ungraded', 'icon' => 'upload', 'is_read' => 0, 'created_at' => $dt(-1 * $day)]);
}
