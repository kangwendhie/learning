<?php

class AdminController
{
    public function __construct()
    {
        require_role('admin');
    }

    // ---------------- Pengguna ----------------
    public function users()
    {
        $q = input('q');
        $role = input('role');
        $where = ["approval_status = 'approved'"];
        $params = [];
        if ($q !== '') {
            $where[] = '(name LIKE ? OR email LIKE ? OR identity_number LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        if (in_array($role, ['admin', 'teacher', 'student'], true)) {
            $where[] = 'role = ?';
            $params[] = $role;
        }
        $w = implode(' AND ', $where);
        $total = (int) db_val("SELECT COUNT(*) FROM users WHERE $w", $params);
        $p = paginate($total, 20);
        $users = db_all("SELECT * FROM users WHERE $w ORDER BY created_at DESC, id DESC LIMIT " . (int) $p['offset'] . ', ' . (int) $p['per'], $params);
        $counts = [];
        foreach (db_all("SELECT role, COUNT(*) n FROM users WHERE approval_status = 'approved' GROUP BY role") as $r) {
            $counts[$r['role']] = (int) $r['n'];
        }
        view('admin/users', ['title' => 'Pengguna', 'users' => $users, 'p' => $p, 'q' => $q, 'role' => $role, 'counts' => $counts, 'total' => array_sum($counts)]);
    }

    public function userCreate()
    {
        view('admin/user_form', ['title' => 'Tambah Pengguna', 'u' => null]);
    }

    private function validateUser($id = null)
    {
        $data = [
            'name' => mb_substr(input('name'), 0, 120),
            'email' => mb_strtolower(input('email')),
            'role' => in_array(input('role'), ['admin', 'teacher', 'student'], true) ? input('role') : 'student',
            'identity_number' => mb_substr(input('identity_number'), 0, 50) ?: null,
            'phone' => mb_substr(input('phone'), 0, 30) ?: null,
            'is_active' => input_bool('is_active'),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $err = null;
        if (mb_strlen($data['name']) < 3) {
            $err = 'Nama minimal 3 karakter.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $err = 'Format email tidak valid.';
        } elseif (db_val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$data['email'], (int) $id])) {
            $err = 'Email sudah digunakan.';
        } elseif ($data['identity_number'] && db_val('SELECT 1 FROM users WHERE identity_number = ? AND id <> ?', [$data['identity_number'], (int) $id])) {
            $err = 'NIS/NIM/NIP sudah digunakan.';
        } elseif ((!$id || $password !== '') && strlen($password) < 8) {
            $err = 'Kata sandi minimal 8 karakter.';
        }
        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        return [$data, $err];
    }

    public function userStore()
    {
        list($data, $err) = $this->validateUser();
        if ($err) {
            flash('error', $err);
            with_input();
            back();
        }
        $data['created_at'] = now();
        db_insert('users', $data);
        flash('success', 'Pengguna ' . $data['name'] . ' berhasil ditambahkan.');
        redirect('/admin/users');
    }

    public function userEdit($id)
    {
        $u = db_one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$u) {
            abort(404);
        }
        $courses = $u['role'] === 'student'
            ? db_all('SELECT c.id, c.title FROM courses c JOIN enrollments e ON e.course_id = c.id WHERE e.user_id = ? ORDER BY c.title', [$u['id']])
            : db_all('SELECT id, title FROM courses WHERE teacher_id = ? ORDER BY title', [$u['id']]);
        view('admin/user_form', ['title' => 'Ubah Pengguna', 'u' => $u, 'courses' => $courses]);
    }

    public function userUpdate($id)
    {
        $u = db_one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$u) {
            abort(404);
        }
        list($data, $err) = $this->validateUser($u['id']);
        if ((int) $u['id'] === uid()) {
            $data['role'] = 'admin';
            $data['is_active'] = 1;
        }
        if ($err) {
            flash('error', $err);
            back();
        }
        $data['updated_at'] = now();
        db_update('users', $data, 'id = ?', [$u['id']]);
        flash('success', 'Data pengguna diperbarui.');
        redirect('/admin/users');
    }

    public function userToggle($id)
    {
        if ((int) $id === uid()) {
            flash('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
            back();
        }
        db_query('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [(int) $id]);
        flash('success', 'Status pengguna diubah.');
        back('/admin/users');
    }

    public function userDelete($id)
    {
        if ((int) $id === uid()) {
            flash('error', 'Anda tidak dapat menghapus akun sendiri.');
            back();
        }
        $u = db_one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if ($u) {
            delete_public_image($u['avatar']);
            db_query('DELETE FROM users WHERE id = ?', [$u['id']]);
            flash('success', 'Pengguna ' . $u['name'] . ' dihapus.');
        }
        redirect('/admin/users');
    }

    // ---------------- Impor CSV ----------------
    public function importForm()
    {
        view('admin/import', ['title' => 'Impor Pengguna']);
    }

    public function importTemplate()
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template-impor-pengguna.csv"');
        echo "\xEF\xBB\xBF";
        echo "nama;email;peran;password;nis_nim\n";
        echo "Budi Santoso;budi@contoh.sch.id;student;rahasia123;2024001\n";
        echo "Siti Aminah;siti@contoh.sch.id;student;rahasia123;2024002\n";
        echo "Drs. Ahmad;ahmad@contoh.sch.id;teacher;rahasia123;198501012010011001\n";
        exit;
    }

    public function import()
    {
        if (!has_upload('csv')) {
            flash('error', 'Pilih berkas CSV terlebih dahulu.');
            back();
        }
        $f = $_FILES['csv'];
        if ($f['error'] !== UPLOAD_ERR_OK || strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'csv') {
            flash('error', 'Berkas harus berformat .csv');
            back();
        }
        $content = file_get_contents($f['tmp_name']);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        if (count($lines) < 2) {
            flash('error', 'CSV kosong atau hanya berisi header.');
            back();
        }
        $delim = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(function ($h) { return strtolower(trim($h)); }, str_getcsv($lines[0], $delim));
        $col = function ($names) use ($header) {
            foreach ((array) $names as $n) {
                $i = array_search($n, $header, true);
                if ($i !== false) {
                    return $i;
                }
            }
            return null;
        };
        $iName = $col(['nama', 'name']);
        $iEmail = $col(['email']);
        $iRole = $col(['peran', 'role']);
        $iPass = $col(['password', 'kata_sandi', 'sandi']);
        $iId = $col(['nis_nim', 'nis', 'nim', 'nip', 'identity_number']);
        if ($iName === null || $iEmail === null) {
            flash('error', 'Header CSV wajib memiliki kolom "nama" dan "email".');
            back();
        }
        $defaultPass = (string) ($_POST['default_password'] ?? '');
        $roleMap = ['student' => 'student', 'siswa' => 'student', 'mahasiswa' => 'student', 'teacher' => 'teacher', 'guru' => 'teacher', 'dosen' => 'teacher', 'admin' => 'admin'];
        $ok = 0;
        $skip = [];
        $enrollCourse = input_int('course_id');
        for ($n = 1; $n < count($lines); $n++) {
            if (trim($lines[$n]) === '') {
                continue;
            }
            $r = str_getcsv($lines[$n], $delim);
            $name = trim($r[$iName] ?? '');
            $email = mb_strtolower(trim($r[$iEmail] ?? ''));
            $role = $roleMap[strtolower(trim($iRole !== null ? ($r[$iRole] ?? '') : ''))] ?? 'student';
            $pass = trim($iPass !== null ? ($r[$iPass] ?? '') : '') ?: $defaultPass;
            $ident = trim($iId !== null ? ($r[$iId] ?? '') : '') ?: null;
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skip[] = 'baris ' . ($n + 1) . ' (data tidak valid)';
                continue;
            }
            if (strlen($pass) < 8) {
                $skip[] = 'baris ' . ($n + 1) . ' (sandi < 8 karakter)';
                continue;
            }
            if (db_val('SELECT 1 FROM users WHERE email = ?', [$email]) || ($ident && db_val('SELECT 1 FROM users WHERE identity_number = ?', [$ident]))) {
                $skip[] = $email . ' (sudah ada)';
                continue;
            }
            $uid = db_insert('users', [
                'name' => mb_substr($name, 0, 120), 'email' => $email, 'password' => password_hash($pass, PASSWORD_DEFAULT),
                'role' => $role, 'identity_number' => $ident ? mb_substr($ident, 0, 50) : null, 'is_active' => 1, 'created_at' => now(),
            ]);
            if ($enrollCourse && $role === 'student' && db_val('SELECT 1 FROM courses WHERE id = ?', [$enrollCourse])) {
                db_insert('enrollments', ['course_id' => $enrollCourse, 'user_id' => $uid, 'enrolled_at' => now()]);
            }
            $ok++;
        }
        flash('success', $ok . ' pengguna berhasil diimpor.');
        if ($skip) {
            flash('warning', count($skip) . ' dilewati: ' . implode(', ', array_slice($skip, 0, 8)) . (count($skip) > 8 ? '…' : ''));
        }
        redirect('/admin/users');
    }

    // ---------------- Verifikasi pendaftaran ----------------
    public function registrations()
    {
        $status = input('status') === 'rejected' ? 'rejected' : 'pending';
        $q = input('q');
        $where = 'u.approval_status = ?';
        $params = [$status];
        if ($q !== '') {
            $where .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.identity_number LIKE ? OR u.registration_note LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        $total = (int) db_val("SELECT COUNT(*) FROM users u WHERE $where", $params);
        $p = paginate($total, 30);
        $rows = db_all(
            "SELECT u.*, r.name AS reviewer_name FROM users u LEFT JOIN users r ON r.id = u.reviewed_by
             WHERE $where ORDER BY u.created_at " . ($status === 'pending' ? 'ASC' : 'DESC') . ', u.id LIMIT ' . (int) $p['offset'] . ', ' . (int) $p['per'],
            $params
        );
        $counts = ['pending' => 0, 'rejected' => 0];
        foreach (db_all("SELECT approval_status s, COUNT(*) n FROM users WHERE approval_status IN ('pending','rejected') GROUP BY approval_status") as $r) {
            $counts[$r['s']] = (int) $r['n'];
        }
        view('admin/registrations', [
            'title' => 'Verifikasi Pendaftaran', 'rows' => $rows, 'p' => $p, 'q' => $q,
            'status' => $status, 'counts' => $counts,
        ]);
    }

    /** Ambil id pendaftaran valid (bukan akun yang sudah aktif). */
    private function registrationIds($ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
        if (!$ids) {
            return [];
        }
        $in = db_in($ids);
        return array_map('intval', array_column(db_all("SELECT id FROM users WHERE id IN ($in) AND approval_status IN ('pending','rejected')", $ids), 'id'));
    }

    private function approve(array $ids)
    {
        foreach ($ids as $id) {
            db_update('users', [
                'approval_status' => 'approved', 'is_active' => 1, 'reject_reason' => null,
                'reviewed_by' => uid(), 'reviewed_at' => now(), 'updated_at' => now(),
            ], 'id = ?', [$id]);
        }
        notify($ids, 'Akun Anda telah diverifikasi administrator. Selamat datang dan selamat belajar!', '/', 'check-circle');
        return count($ids);
    }

    private function reject(array $ids, $reason)
    {
        $reason = mb_substr(trim((string) $reason), 0, 255);
        foreach ($ids as $id) {
            db_update('users', [
                'approval_status' => 'rejected', 'reject_reason' => $reason !== '' ? $reason : null,
                'reviewed_by' => uid(), 'reviewed_at' => now(), 'updated_at' => now(),
            ], 'id = ?', [$id]);
        }
        return count($ids);
    }

    private function deleteRegistrations(array $ids)
    {
        if (!$ids) {
            return 0;
        }
        // Hanya pendaftaran yang ditolak yang boleh dihapus dari sini
        return db_query('DELETE FROM users WHERE id IN (' . db_in($ids) . ") AND approval_status = 'rejected'", $ids)->rowCount();
    }

    public function registrationApprove($id)
    {
        $n = $this->approve($this->registrationIds([$id]));
        flash($n ? 'success' : 'error', $n ? 'Pendaftaran disetujui. Akun kini dapat digunakan.' : 'Pendaftaran tidak ditemukan.');
        back('/admin/registrations');
    }

    public function registrationReject($id)
    {
        $n = $this->reject($this->registrationIds([$id]), input('reason'));
        flash($n ? 'success' : 'error', $n ? 'Pendaftaran ditolak.' : 'Pendaftaran tidak ditemukan.');
        back('/admin/registrations');
    }

    public function registrationDelete($id)
    {
        $n = $this->deleteRegistrations($this->registrationIds([$id]));
        flash($n ? 'success' : 'error', $n ? 'Data pendaftaran dihapus.' : 'Hanya pendaftaran yang ditolak yang dapat dihapus.');
        back('/admin/registrations?status=rejected');
    }

    public function registrationBulk()
    {
        $ids = $this->registrationIds($_POST['ids'] ?? []);
        if (!$ids) {
            flash('warning', 'Pilih minimal satu pendaftaran terlebih dahulu.');
            back('/admin/registrations');
        }
        switch (input('do')) {
            case 'approve':
                flash('success', $this->approve($ids) . ' pendaftaran disetujui.');
                break;
            case 'reject':
                flash('success', $this->reject($ids, input('reason')) . ' pendaftaran ditolak.');
                break;
            case 'delete':
                flash('success', $this->deleteRegistrations($ids) . ' data pendaftaran dihapus.');
                break;
            default:
                flash('error', 'Aksi tidak dikenal.');
        }
        back('/admin/registrations');
    }

    // ---------------- Kategori ----------------
    public function categories()
    {
        $cats = db_all('SELECT c.*, (SELECT COUNT(*) FROM courses WHERE category_id = c.id) AS courses FROM categories c ORDER BY c.name');
        view('admin/categories', ['title' => 'Kategori', 'cats' => $cats]);
    }

    public function categoryStore()
    {
        $name = mb_substr(input('name'), 0, 100);
        if ($name === '') {
            flash('error', 'Nama kategori wajib diisi.');
            back();
        }
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', input('color')) ? input('color') : '#4f46e5';
        db_insert('categories', ['name' => $name, 'color' => $color, 'created_at' => now()]);
        flash('success', 'Kategori ditambahkan.');
        redirect('/admin/categories');
    }

    public function categoryUpdate($id)
    {
        $name = mb_substr(input('name'), 0, 100);
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', input('color')) ? input('color') : '#4f46e5';
        if ($name !== '') {
            db_update('categories', ['name' => $name, 'color' => $color], 'id = ?', [(int) $id]);
            flash('success', 'Kategori diperbarui.');
        }
        redirect('/admin/categories');
    }

    public function categoryDelete($id)
    {
        db_query('DELETE FROM categories WHERE id = ?', [(int) $id]);
        flash('success', 'Kategori dihapus. Kelas terkait menjadi tanpa kategori.');
        redirect('/admin/categories');
    }

    // ---------------- Pengaturan ----------------
    public function settings()
    {
        view('admin/settings', ['title' => 'Pengaturan', 's' => settings_all(), 'timezones' => ['Asia/Jakarta' => 'WIB (Asia/Jakarta)', 'Asia/Makassar' => 'WITA (Asia/Makassar)', 'Asia/Jayapura' => 'WIT (Asia/Jayapura)']]);
    }

    public function saveSettings()
    {
        $fields = ['site_name', 'site_tagline', 'institution_name', 'label_student', 'label_teacher', 'footer_text'];
        foreach ($fields as $f) {
            setting_save($f, mb_substr(input($f), 0, 255));
        }
        setting_save('allow_registration', input_bool('allow_registration') ? '1' : '0');
        $color = input('primary_color');
        setting_save('primary_color', preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#4f46e5');
        $tz = input('timezone');
        setting_save('timezone', in_array($tz, timezone_identifiers_list(), true) ? $tz : 'Asia/Jakarta');
        setting_save('max_upload_mb', (string) max(1, min(1024, input_int('max_upload_mb', 20))));
        try {
            if (has_upload('logo')) {
                $old = setting('logo');
                setting_save('logo', store_public_image('logo', 'branding'));
                delete_public_image($old);
            } elseif (input_bool('remove_logo')) {
                delete_public_image(setting('logo'));
                setting_save('logo', '');
            }
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
        }
        settings_all(true);
        flash('success', 'Pengaturan disimpan.');
        redirect('/admin/settings');
    }
}
