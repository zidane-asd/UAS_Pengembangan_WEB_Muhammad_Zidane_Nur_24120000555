<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'dashboardadmin.php' : 'dashboaruser.php'));
    exit;
}

$error = '';
$success = isset($_GET['daftar']) ? 'Akun berhasil dibuat. Silakan masuk.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } else {
        $stmt = $koneksi->prepare("SELECT id, username, password, role FROM users WHERE username = :username LIMIT 1");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            header('Location: ' . ($user['role'] === 'admin' ? 'dashboardadmin.php' : 'dashboaruser.php'));
            exit;
        } else {
            $error = 'Username atau kata sandi salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk — Smart Event Campus</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body class="auth-body">
  <div class="auth-wrap">
    <div class="auth-hero">
      <div>
        <div class="hero-eyebrow">Smart Event Campus</div>
        <h1 class="hero-title">Setiap event kampus, <em>satu tempat terang.</em></h1>
        <p class="hero-sub">Pantau seminar, workshop, lomba, dan pelatihan di kampusmu — dari satu dashboard yang selalu menyala.</p>
      </div>
      <div>
        <div class="hero-dots"><span class="on"></span><span></span><span></span></div>
        <div class="hero-foot" style="margin-top:14px;">SEC · SISTEM INFORMASI EVENT KAMPUS</div>
      </div>
    </div>
    <div class="auth-form-side">
    <form class="login-card" method="POST" autocomplete="off">
      <div class="badge-seal">SEC<br>LOGIN</div>
      <div class="login-eyebrow">Smart Event Campus</div>
      <h1 class="login-title">Masuk Akun</h1>
      <p class="login-sub">Masuk sebagai admin atau mahasiswa untuk melanjutkan</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="masukkan username" required>
      </div>
      <div class="field">
        <label for="password">Kata Sandi</label>
        <input type="password" id="password" name="password" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn-primary">Masuk</button>

      <p class="auth-switch">Belum punya akun? <a href="daftar.php">Daftar di sini</a></p>
      <div class="login-hint">
      Akun Demo <br>Admin : admin <br>Pw : admin123 <br>user : mahasiswa1 <br>pw : user123
      </div>
    </form>
    </div>
  </div>
</body>
</html>
