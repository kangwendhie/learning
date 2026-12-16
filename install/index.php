<?php
/**
 * EduNusa LMS - Wizard Instalasi
 */
define('BASE_PATH', dirname(__DIR__));
define('APP_VERSION', '1.0.0');
define('MIN_PHP', '7.4.0');

require BASE_PATH . '/app/helpers.php';

session_name('edunusa_install');
session_start();

$root = rtrim(dirname(base_path()), '/\\.');
$lock = BASE_PATH . '/storage/installed.lock';
$configFile = BASE_PATH . '/config/config.php';
$step = isset($_GET['step']) ? (int) $_GET['step'] : 1;
$error = null;

function install_url($step) { return '?step=' . (int) $step; }
function install_token()
{
    if (empty($_SESSION['install_token'])) {
        $_SESSION['install_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['install_token'];
}
function install_check_token()
{
    return isset($_POST['_token']) && hash_equals(install_token(), (string) $_POST['_token']);
}
function install_pdo(array $db, $withDb = true)
{
    $dsn = 'mysql:host=' . $db['host'] . ';port=' . (int) $db['port'] . ($withDb ? ';dbname=' . $db['name'] : '') . ';charset=utf8mb4';
    return new PDO($dsn, $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}

// Sudah terpasang?
if (is_file($lock) && $step !== 4) {
    $step = 0;
}

// ---------------------------------------------------------------- Persyaratan
$requirements = [
    ['PHP versi ' . MIN_PHP . ' atau lebih baru', version_compare(PHP_VERSION, MIN_PHP, '>='), PHP_VERSION, true],
    ['Ekstensi PDO MySQL (pdo_mysql)', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'Aktif' : 'Tidak ada', true],
    ['Ekstensi mbstring', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'Aktif' : 'Tidak ada', true],
    ['Ekstensi JSON', function_exists('json_encode'), function_exists('json_encode') ? 'Aktif' : 'Tidak ada', true],
    ['Ekstensi fileinfo', extension_loaded('fileinfo'), extension_loaded('fileinfo') ? 'Aktif' : 'Disarankan', false],
    ['Ekstensi DOM/XML', class_exists('DOMDocument'), class_exists('DOMDocument') ? 'Aktif' : 'Disarankan', false],
];
$writable = ['config', 'storage', 'storage/uploads', 'storage/logs', 'storage/sessions', 'uploads', 'uploads/avatars', 'uploads/covers', 'uploads/branding'];
foreach ($writable as $dir) {
    $path = BASE_PATH . '/' . $dir;
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    $ok = is_dir($path) && is_writable($path);
    $requirements[] = ['Folder <code>' . $dir . '/</code> dapat ditulis', $ok, $ok ? 'OK' : 'Tidak dapat ditulis', true];
}
$requirementsOk = true;
foreach ($requirements as $r) {
    if ($r[3] && !$r[1]) {
        $requirementsOk = false;
    }
}

// ---------------------------------------------------------------- Proses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step > 0) {
    if (!install_check_token()) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif ($step === 2) {
        $db = [
            'host' => trim($_POST['db_host'] ?? 'localhost') ?: 'localhost',
            'port' => (int) ($_POST['db_port'] ?? 3306) ?: 3306,
            'name' => trim($_POST['db_name'] ?? ''),
            'user' => trim($_POST['db_user'] ?? ''),
            'pass' => (string) ($_POST['db_pass'] ?? ''),
        ];
        $_SESSION['db'] = $db;
        if ($db['name'] === '' || $db['user'] === '') {
            $error = 'Nama database dan username wajib diisi.';
        } else {
            try {
                $pdo = install_pdo($db);
                $version = $pdo->query('SELECT VERSION()')->fetchColumn();
                $exists = (bool) $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
                $_SESSION['db_ok'] = true;
                $_SESSION['db_version'] = $version;
                $_SESSION['db_has_tables'] = $exists;
                header('Location: ' . install_url(3));
                exit;
            } catch (PDOException $ex) {
                $error = 'Gagal terhubung ke database: ' . $ex->getMessage();
            }
        }
    } elseif ($step === 3 && !empty($_SESSION['db_ok'])) {
        $site = [
            'site_name' => trim($_POST['site_name'] ?? '') ?: 'EduNusa LMS',
            'institution_name' => trim($_POST['institution_name'] ?? ''),
            'label_student' => trim($_POST['label_student'] ?? '') ?: 'Siswa/Mahasiswa',
            'label_teacher' => trim($_POST['label_teacher'] ?? '') ?: 'Guru/Dosen',
        ];
        $admin = [
            'name' => trim($_POST['admin_name'] ?? ''),
            'email' => mb_strtolower(trim($_POST['admin_email'] ?? '')),
            'password' => (string) ($_POST['admin_password'] ?? ''),
        ];
        $_SESSION['site'] = $site;
        $_SESSION['admin'] = ['name' => $admin['name'], 'email' => $admin['email']];
        if (mb_strlen($admin['name']) < 3) {
            $error = 'Nama administrator minimal 3 karakter.';
        } elseif (!filter_var($admin['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Email administrator tidak valid.';
        } elseif (strlen($admin['password']) < 8) {
            $error = 'Kata sandi administrator minimal 8 karakter.';
        } elseif ($admin['password'] !== ($_POST['admin_password_confirmation'] ?? '')) {
            $error = 'Konfirmasi kata sandi tidak cocok.';
        } elseif (!empty($_SESSION['db_has_tables']) && empty($_POST['reset_tables'])) {
            $error = 'Database sudah berisi tabel. Centang opsi "Hapus tabel lama" untuk melanjutkan, atau gunakan database lain.';
        }
        if (!$error) {
            try {
                $pdo = install_pdo($_SESSION['db']);
                $now = date('Y-m-d H:i:s');
                if (!empty($_POST['reset_tables'])) {
                    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                    foreach (['notifications', 'discussion_replies', 'discussions', 'announcements', 'quiz_attempts', 'quiz_options', 'quiz_questions', 'quizzes', 'submissions', 'assignments', 'lesson_progress', 'lessons', 'modules', 'enrollments', 'courses', 'categories', 'files', 'login_attempts', 'settings', 'users'] as $t) {
                        $pdo->exec("DROP TABLE IF EXISTS `$t`");
                    }
                    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
                }
                // Skema
                $sql = file_get_contents(__DIR__ . '/schema.sql');
                $sql = preg_replace('/^--.*$/m', '', $sql);
                foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                    $pdo->exec($stmt);
                }
                // Pengaturan
                $settings = $site + [
                    'site_tagline' => 'Belajar lebih mudah, kapan saja dan di mana saja.',
                    'allow_registration' => '1',
                    'primary_color' => '#4f46e5',
                    'timezone' => 'Asia/Jakarta',
                    'max_upload_mb' => '20',
                    'schema_version' => '2', // samakan dengan SCHEMA_VERSION di app/migrations.php
                    'footer_text' => '© ' . date('Y') . ' ' . ($site['institution_name'] ?: $site['site_name']),
                ];
                $st = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
                foreach ($settings as $k => $v) {
                    $st->execute([$k, $v]);
                }
                // Administrator
                $pdo->prepare('DELETE FROM users WHERE email = ?')->execute([$admin['email']]);
                $pdo->prepare('INSERT INTO users (name, email, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, ?)')
                    ->execute([$admin['name'], $admin['email'], password_hash($admin['password'], PASSWORD_DEFAULT), 'admin', $now]);
                // Data contoh
                if (!empty($_POST['demo'])) {
                    require __DIR__ . '/demo.php';
                    install_demo_data($pdo);
                    $_SESSION['demo'] = true;
                }
                // Tulis konfigurasi
                $config = [
                    'db' => $_SESSION['db'],
                    'debug' => false,
                    'index_php' => !empty($_POST['index_php']),
                    'app_key' => bin2hex(random_bytes(32)),
                ];
                $php = "<?php\n// Dibuat otomatis oleh installer pada " . $now . "\nreturn " . var_export($config, true) . ";\n";
                if (@file_put_contents($configFile, $php) === false) {
                    throw new RuntimeException('Tidak dapat menulis config/config.php. Periksa izin folder config/.');
                }
                @chmod($configFile, 0640);
                file_put_contents($lock, 'Installed: ' . $now . "\nVersion: " . APP_VERSION . "\n");
                $_SESSION['installed_index_php'] = $config['index_php'];
                header('Location: ' . install_url(4));
                exit;
            } catch (Throwable $ex) {
                $error = 'Instalasi gagal: ' . $ex->getMessage();
            }
        }
    }
}
if ($step === 3 && empty($_SESSION['db_ok'])) {
    $step = 2;
}
if ($step === 4 && !is_file($lock)) {
    $step = 1;
}
$db = $_SESSION['db'] ?? ['host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'pass' => ''];
$site = $_SESSION['site'] ?? ['site_name' => 'EduNusa LMS', 'institution_name' => '', 'label_student' => 'Siswa/Mahasiswa', 'label_teacher' => 'Guru/Dosen'];
$adm = $_SESSION['admin'] ?? ['name' => '', 'email' => ''];
$v = function ($arr, $k) { return e($_POST[$k] ?? ($arr[$k] ?? '')); };
?><!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Instalasi · EduNusa LMS</title>
<link rel="icon" href="<?= e($root) ?>/assets/img/favicon.svg">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e($root) ?>/assets/css/app.css?v=<?= APP_VERSION ?>">
</head>
<body>
<div class="install-wrap">
  <div class="flex items-center gap-3 mb-4">
    <span class="brand-logo"><?= icon('graduation') ?></span>
    <div><div class="brand-name" style="font-size:1.3rem">EduNusa LMS</div><div class="brand-sub">Wizard Instalasi · versi <?= APP_VERSION ?></div></div>
  </div>

  <?php if ($step > 0): ?>
  <div class="steps">
    <?php foreach ([1 => 'Persyaratan', 2 => 'Database', 3 => 'Situs & Admin', 4 => 'Selesai'] as $n => $label): ?>
      <div class="step<?= $step === $n ? ' active' : ($step > $n ? ' done' : '') ?>"><span class="n"><?= $step > $n ? '✓' : $n ?></span><span class="hide-sm"><?= $label ?></span></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($error): ?><div class="alert alert-error"><?= icon('alert') ?><div><?= e($error) ?></div></div><?php endif; ?>

  <?php if ($step === 0): ?>
    <div class="card"><div class="empty">
      <div class="empty-icon"><?= icon('check-circle') ?></div>
      <h3>Aplikasi sudah terpasang</h3>
      <p>Untuk keamanan, hapus folder <code>install/</code> dari server. Untuk memasang ulang, hapus berkas <code>storage/installed.lock</code> terlebih dahulu.</p>
      <a class="btn btn-primary" href="<?= e($root) ?>/">Buka Aplikasi</a>
    </div></div>

  <?php elseif ($step === 1): ?>
    <div class="card">
      <div class="card-header"><h3>Pemeriksaan Server</h3></div>
      <div class="card-body">
        <p class="text-muted">Selamat datang! Wizard ini akan memasang EduNusa LMS dalam beberapa langkah. Pastikan semua persyaratan berikut terpenuhi.</p>
        <div class="req-list">
          <?php foreach ($requirements as $r): ?>
          <div class="req-item"><span><?= $r[0] ?></span><span class="badge <?= $r[1] ? 'badge-success' : ($r[3] ? 'badge-danger' : 'badge-warning') ?>"><?= $r[1] ? icon('check') : icon('x') ?> <?= e($r[2]) ?></span></div>
          <?php endforeach; ?>
        </div>
        <?php if (!$requirementsOk): ?>
          <div class="alert alert-warning mt-3"><?= icon('info') ?><div>Di aaPanel: buka <strong>App Store → PHP → Setting → Install extensions</strong> untuk mengaktifkan ekstensi, dan pastikan pemilik folder situs adalah <code>www</code> (izin 755).</div></div>
        <?php endif; ?>
      </div>
      <div class="card-footer flex justify-end">
        <?php if ($requirementsOk): ?><a class="btn btn-primary" href="<?= install_url(2) ?>">Lanjut <?= icon('arrow-right') ?></a>
        <?php else: ?><a class="btn btn-secondary" href="<?= install_url(1) ?>"><?= icon('refresh') ?> Periksa Ulang</a><?php endif; ?>
      </div>
    </div>

  <?php elseif ($step === 2): ?>
    <form class="card" method="post" action="<?= install_url(2) ?>">
      <input type="hidden" name="_token" value="<?= e(install_token()) ?>">
      <div class="card-header"><h3>Koneksi Database MySQL</h3></div>
      <div class="card-body">
        <p class="text-muted small">Buat database terlebih dahulu di aaPanel melalui menu <strong>Databases → Add database</strong>, lalu masukkan datanya di sini.</p>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Host database</label><input class="form-control" name="db_host" value="<?= $v($db, 'db_host') ?: e($db['host']) ?>" required></div>
          <div class="form-group"><label class="form-label">Port</label><input class="form-control" name="db_port" type="number" value="<?= e($_POST['db_port'] ?? $db['port']) ?>" required></div>
        </div>
        <div class="form-group"><label class="form-label">Nama database</label><input class="form-control" name="db_name" value="<?= e($_POST['db_name'] ?? $db['name']) ?>" required autofocus></div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Username</label><input class="form-control" name="db_user" value="<?= e($_POST['db_user'] ?? $db['user']) ?>" required autocomplete="off"></div>
          <div class="form-group"><label class="form-label">Password</label><input class="form-control" name="db_pass" type="password" value="<?= e($_POST['db_pass'] ?? $db['pass']) ?>" autocomplete="new-password"></div>
        </div>
      </div>
      <div class="card-footer flex justify-between">
        <a class="btn btn-secondary" href="<?= install_url(1) ?>"><?= icon('arrow-left') ?> Kembali</a>
        <button class="btn btn-primary" type="submit">Tes Koneksi & Lanjut <?= icon('arrow-right') ?></button>
      </div>
    </form>

  <?php elseif ($step === 3): ?>
    <form class="card" method="post" action="<?= install_url(3) ?>" id="setupForm">
      <input type="hidden" name="_token" value="<?= e(install_token()) ?>">
      <input type="hidden" name="index_php" id="index_php" value="">
      <div class="card-header"><h3>Pengaturan Situs & Akun Administrator</h3><span class="badge badge-success"><?= icon('check') ?> Terhubung ke <?= e($_SESSION['db_version'] ?? 'MySQL') ?></span></div>
      <div class="card-body">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Nama aplikasi</label><input class="form-control" name="site_name" value="<?= $v($site, 'site_name') ?>" required></div>
          <div class="form-group"><label class="form-label">Nama sekolah / kampus</label><input class="form-control" name="institution_name" value="<?= $v($site, 'institution_name') ?>" placeholder="SMA Negeri 1 … / Universitas …"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Sebutan peserta</label>
            <select class="form-control" name="label_student">
              <?php foreach (['Siswa/Mahasiswa', 'Siswa', 'Mahasiswa', 'Peserta'] as $o): ?><option<?= ($site['label_student'] === $o) ? ' selected' : '' ?>><?= $o ?></option><?php endforeach; ?>
            </select></div>
          <div class="form-group"><label class="form-label">Sebutan pengajar</label>
            <select class="form-control" name="label_teacher">
              <?php foreach (['Guru/Dosen', 'Guru', 'Dosen', 'Pengajar', 'Instruktur'] as $o): ?><option<?= ($site['label_teacher'] === $o) ? ' selected' : '' ?>><?= $o ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <hr>
        <h4>Akun Administrator</h4>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Nama lengkap</label><input class="form-control" name="admin_name" value="<?= $v($adm, 'admin_name') ?: e($adm['name']) ?>" required></div>
          <div class="form-group"><label class="form-label">Email (untuk login)</label><input class="form-control" type="email" name="admin_email" value="<?= e($_POST['admin_email'] ?? $adm['email']) ?>" required></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Kata sandi</label><input class="form-control" type="password" name="admin_password" minlength="8" required autocomplete="new-password"></div>
          <div class="form-group"><label class="form-label">Ulangi kata sandi</label><input class="form-control" type="password" name="admin_password_confirmation" minlength="8" required autocomplete="new-password"></div>
        </div>
        <label class="check mb-2"><input type="checkbox" name="demo" value="1" checked> <span>Isi <strong>data contoh</strong> (kelas, materi, tugas, kuis & akun demo) agar mudah mencoba</span></label>
        <?php if (!empty($_SESSION['db_has_tables'])): ?>
          <div class="alert alert-warning mt-3"><?= icon('alert') ?><div>Database ini sudah berisi tabel EduNusa.
            <label class="check mt-2"><input type="checkbox" name="reset_tables" value="1"> <span>Hapus tabel lama dan pasang ulang (data lama akan hilang)</span></label></div></div>
        <?php endif; ?>
        <div class="small text-muted mt-2" id="rewriteInfo"></div>
      </div>
      <div class="card-footer flex justify-between">
        <a class="btn btn-secondary" href="<?= install_url(2) ?>"><?= icon('arrow-left') ?> Kembali</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> Pasang Sekarang</button>
      </div>
    </form>
    <script>
    // Deteksi otomatis dukungan URL rewrite (mod_rewrite + .htaccess)
    fetch('<?= e($root) ?>/__rewrite-check-' + Date.now(), {redirect: 'manual', cache: 'no-store'}).then(function (r) {
      var noRewrite = r.status === 404;
      document.getElementById('index_php').value = noRewrite ? '1' : '';
      document.getElementById('rewriteInfo').innerHTML = noRewrite
        ? '⚠️ URL rewrite tidak terdeteksi — aplikasi akan memakai format URL <code>/index.php/…</code>. Aktifkan mod_rewrite/AllowOverride untuk URL yang lebih rapi.'
        : '✅ URL rewrite (.htaccess) aktif.';
    }).catch(function () {});
    </script>

  <?php elseif ($step === 4): ?>
    <div class="card"><div class="empty">
      <div class="empty-icon" style="background:color-mix(in srgb,var(--success) 14%,var(--surface));color:var(--success)"><?= icon('check-circle') ?></div>
      <h3>Instalasi berhasil! 🎉</h3>
      <p>EduNusa LMS siap digunakan. Masuk menggunakan akun administrator yang baru saja dibuat.</p>
      <?php if (!empty($_SESSION['demo'])): ?>
      <div class="card text-left mb-4" style="box-shadow:none;max-width:460px;margin:0 auto 1.5rem"><div class="card-body small">
        <strong>Akun demo (kata sandi masing-masing):</strong>
        <div class="info-list mt-2">
          <div><span class="k">Guru/Dosen</span><span class="v">guru@demo.test · guru12345</span></div>
          <div><span class="k">Siswa/Mahasiswa</span><span class="v">siswa@demo.test · siswa12345</span></div>
          <div><span class="k">Siswa/Mahasiswa</span><span class="v">siswa2@demo.test · siswa12345</span></div>
        </div>
        <div class="text-muted mt-2">Hapus atau ubah sandi akun demo sebelum digunakan secara resmi.</div>
      </div></div>
      <?php endif; ?>
      <div class="alert alert-warning text-left" style="max-width:520px;margin:0 auto 1.5rem"><?= icon('lock') ?><div><strong>Penting:</strong> hapus folder <code>install/</code> dari server setelah instalasi demi keamanan.</div></div>
      <a class="btn btn-primary btn-lg" href="<?= e($root) ?><?= !empty($_SESSION['installed_index_php']) ? '/index.php' : '' ?>/login"><?= icon('login') ?> Masuk ke Aplikasi</a>
    </div></div>
    <?php session_destroy(); ?>
  <?php endif; ?>

  <p class="text-center small text-muted mt-4">EduNusa LMS <?= APP_VERSION ?> · PHP <?= e(PHP_VERSION) ?></p>
</div>
</body>
</html>
