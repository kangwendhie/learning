<?php

class AuthController
{
    public function loginForm()
    {
        if (user()) {
            redirect('/');
        }
        view('auth/login', ['title' => 'Masuk', 'split' => true], 'auth');
    }

    public function login()
    {
        $email = mb_strtolower(input('email'));
        $password = (string) ($_POST['password'] ?? '');
        $ip = client_ip();

        // Batasi percobaan login: 10 kali per 15 menit per IP
        db_query('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        $recent = (int) db_val('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > ?', [$ip, date('Y-m-d H:i:s', time() - 900)]);
        if ($recent >= 10) {
            flash('error', 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam 15 menit.');
            with_input();
            redirect('/login');
        }

        $u = db_one('SELECT * FROM users WHERE email = ? OR (identity_number IS NOT NULL AND identity_number = ?) LIMIT 1', [$email, input('email')]);
        if (!$u || !password_verify($password, $u['password'])) {
            db_insert('login_attempts', ['ip_address' => $ip, 'email' => mb_substr($email, 0, 190), 'attempted_at' => now()]);
            flash('error', 'Email/NIS/NIM atau kata sandi salah.');
            with_input();
            redirect('/login');
        }
        if (!$u['is_active']) {
            flash('error', 'Akun Anda dinonaktifkan. Hubungi administrator.');
            redirect('/login');
        }

        db_query('DELETE FROM login_attempts WHERE ip_address = ?', [$ip]);
        if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
            db_update('users', ['password' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
        }
        db_update('users', ['last_login_at' => now()], 'id = ?', [$u['id']]);

        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        $intended = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);
        flash('success', 'Selamat datang kembali, ' . $u['name'] . '!');
        if ($intended && strpos($intended, base_path() . '/') === 0 && strpos($intended, '//') !== 0) {
            header('Location: ' . $intended);
            exit;
        }
        redirect('/');
    }

    public function registerForm()
    {
        if (user()) {
            redirect('/');
        }
        if (!setting('allow_registration', '1')) {
            flash('warning', 'Pendaftaran mandiri sedang ditutup. Hubungi administrator.');
            redirect('/login');
        }
        view('auth/register', ['title' => 'Daftar', 'split' => true], 'auth');
    }

    public function register()
    {
        if (!setting('allow_registration', '1')) {
            abort(403, 'Pendaftaran mandiri sedang ditutup.');
        }
        $name = input('name');
        $email = mb_strtolower(input('email'));
        $identity = input('identity_number');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $error = null;
        if (mb_strlen($name) < 3) {
            $error = 'Nama lengkap minimal 3 karakter.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } elseif (db_val('SELECT 1 FROM users WHERE email = ?', [$email])) {
            $error = 'Email sudah terdaftar. Silakan masuk.';
        } elseif ($identity !== '' && db_val('SELECT 1 FROM users WHERE identity_number = ?', [$identity])) {
            $error = 'NIS/NIM sudah terdaftar.';
        } elseif (strlen($password) < 8) {
            $error = 'Kata sandi minimal 8 karakter.';
        } elseif ($password !== $confirm) {
            $error = 'Konfirmasi kata sandi tidak cocok.';
        }
        if ($error) {
            flash('error', $error);
            with_input();
            redirect('/register');
        }

        $id = db_insert('users', [
            'name' => mb_substr($name, 0, 120),
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'student',
            'identity_number' => $identity !== '' ? mb_substr($identity, 0, 50) : null,
            'is_active' => 1,
            'created_at' => now(),
        ]);
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        db_update('users', ['last_login_at' => now()], 'id = ?', [$id]);
        flash('success', 'Pendaftaran berhasil! Selamat belajar.');
        redirect('/');
    }

    public function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        flash('success', 'Anda telah keluar.');
        redirect('/login');
    }
}
