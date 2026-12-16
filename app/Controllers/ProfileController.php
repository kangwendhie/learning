<?php

class ProfileController
{
    public function edit()
    {
        $me = require_login();
        $stats = [];
        if ($me['role'] === 'student') {
            $stats = [
                ['Kelas diikuti', (int) db_val('SELECT COUNT(*) FROM enrollments WHERE user_id = ?', [$me['id']])],
                ['Materi selesai', (int) db_val('SELECT COUNT(*) FROM lesson_progress WHERE user_id = ?', [$me['id']])],
                ['Tugas dikumpulkan', (int) db_val('SELECT COUNT(*) FROM submissions WHERE user_id = ?', [$me['id']])],
            ];
        } else {
            $stats = [
                ['Kelas diampu', (int) db_val('SELECT COUNT(*) FROM courses WHERE teacher_id = ?', [$me['id']])],
                ['Materi dibuat', (int) db_val('SELECT COUNT(*) FROM lessons l JOIN courses c ON c.id = l.course_id WHERE c.teacher_id = ?', [$me['id']])],
            ];
        }
        view('profile/edit', ['title' => 'Profil Saya', 'me' => $me, 'stats' => $stats]);
    }

    public function update()
    {
        $me = require_login();
        $name = mb_substr(input('name'), 0, 120);
        $email = mb_strtolower(input('email'));
        if (mb_strlen($name) < 3) {
            flash('error', 'Nama minimal 3 karakter.');
            back();
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
            back();
        }
        if (db_val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $me['id']])) {
            flash('error', 'Email sudah digunakan akun lain.');
            back();
        }
        $data = [
            'name' => $name,
            'email' => $email,
            'phone' => mb_substr(input('phone'), 0, 30) ?: null,
            'bio' => mb_substr(input('bio'), 0, 1000) ?: null,
            'updated_at' => now(),
        ];
        if ($me['role'] !== 'student') {
            $identity = mb_substr(input('identity_number'), 0, 50);
            if ($identity !== '' && db_val('SELECT 1 FROM users WHERE identity_number = ? AND id <> ?', [$identity, $me['id']])) {
                flash('error', 'Nomor identitas sudah digunakan.');
                back();
            }
            $data['identity_number'] = $identity ?: null;
        }
        try {
            if (has_upload('avatar')) {
                $data['avatar'] = store_public_image('avatar', 'avatars');
                delete_public_image($me['avatar']);
            } elseif (input_bool('remove_avatar')) {
                delete_public_image($me['avatar']);
                $data['avatar'] = null;
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            back();
        }
        db_update('users', $data, 'id = ?', [$me['id']]);
        flash('success', 'Profil berhasil diperbarui.');
        redirect('/profile');
    }

    public function password()
    {
        $me = require_login();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        if (!password_verify($current, $me['password'])) {
            flash('error', 'Kata sandi saat ini salah.');
            redirect('/profile#password');
        }
        if (strlen($new) < 8) {
            flash('error', 'Kata sandi baru minimal 8 karakter.');
            redirect('/profile#password');
        }
        if ($new !== $confirm) {
            flash('error', 'Konfirmasi kata sandi tidak cocok.');
            redirect('/profile#password');
        }
        db_update('users', ['password' => password_hash($new, PASSWORD_DEFAULT), 'updated_at' => now()], 'id = ?', [$me['id']]);
        session_regenerate_id(true);
        flash('success', 'Kata sandi berhasil diubah.');
        redirect('/profile');
    }
}
