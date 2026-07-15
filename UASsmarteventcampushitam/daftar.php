<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'dashboardadmin.php' : 'dashboaruser.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $cek = $koneksi->prepare("SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1");
        $cek->bindParam(':username', $username);
        $cek->bindParam(':email', $email);
        $cek->execute();

        if ($cek->fetch()) {
            $error = 'Username atau email sudah terdaftar.';
        } else {
            // Registrasi mandiri selalu dibuat sebagai role "user".
            // Akun admin sengaja tidak bisa dibuat lewat form ini demi keamanan.
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare("INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, 'user')");
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $hash);
            $stmt->execute();

            header('Location: login.php?daftar=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Akun — Smart Event Campus</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body class="auth-body">
  <div class="auth-wrap">
    <div class="auth-hero">
      <div>
        <div class="hero-eyebrow">Smart Event Campus</div>
        <h1 class="hero-title">Gabung, dan jangan <em>lewatkan satu pun.</em></h1>
        <p class="hero-sub">Daftar sebagai mahasiswa untuk melihat dan mengikuti semua event kampus yang sedang menyala.</p>
      </div>
      <div>
        <div class="hero-dots"><span></span><span class="on"></span><span></span></div>
        <div class="hero-foot" style="margin-top:14px;">SEC · SISTEM INFORMASI EVENT KAMPUS</div>
      </div>
    </div>
    <div class="auth-form-side">
    <form class="login-card" method="POST" autocomplete="off">
      <div class="badge-seal">SEC<br>DAFTAR</div>
      <div class="login-eyebrow">Smart Event Campus</div>
      <h1 class="login-title">Buat Akun Baru</h1>
      <p class="login-sub">Daftar sebagai mahasiswa untuk melihat info event kampus</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="cth. mahasiswa_baru" required
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="nama@kampus.ac.id" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="password">Kata Sandi</label>
        <input type="password" id="password" name="password" placeholder="minimal 6 karakter" required>
      </div>
      <div class="field">
        <label for="confirm_password">Konfirmasi Kata Sandi</label>
        <input type="password" id="confirm_password" name="confirm_password" placeholder="ulangi kata sandi" required>
      </div>
      <button type="submit" class="btn-primary">Daftar</button>

      <p class="auth-switch">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
    </form>
    </div>
  </div>
</body>
</html>
