<?php
require_once 'koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

if (($_GET['aksi'] ?? '') === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$kategoriFilter = $_GET['kategori'] ?? 'semua';
$cari           = trim($_GET['cari'] ?? '');
$today          = date('Y-m-d');

$sql = "SELECT * FROM events WHERE 1=1";
$params = [];

if ($kategoriFilter !== 'semua') {
    $sql .= " AND kategori = :kategori";
    $params[':kategori'] = $kategoriFilter;
}
if ($cari !== '') {
    $sql .= " AND (judul LIKE :cari OR lokasi LIKE :cari OR penyelenggara LIKE :cari)";
    $params[':cari'] = '%' . $cari . '%';
}
$sql .= " ORDER BY tanggal ASC";

$stmt = $koneksi->prepare($sql);
$stmt->execute($params);
$eventTampil = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Mahasiswa — Smart Event Campus</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <div class="brand">
    <div class="brand-mark">SC</div>
    <div class="brand-text">
      <div class="title">Smart Event Campus</div>
      <div class="sub">Dashboard Mahasiswa</div>
    </div>
  </div>
  <div class="topbar-right">
    <span class="who">Halo, <?= htmlspecialchars($_SESSION['username']) ?></span>
    <a class="btn-ghost" href="dashboaruser.php?aksi=logout">Keluar</a>
  </div>
</header>

<main>
  <div class="page-head">
    <div>
      <h1>Informasi Kegiatan Kampus</h1>
      <p>Lihat jadwal seminar, workshop, lomba, dan pelatihan terbaru dari kampus.</p>
    </div>
  </div>

  <form class="toolbar" method="GET">
    <input type="search" name="cari" placeholder="Cari judul, lokasi, atau penyelenggara…" value="<?= htmlspecialchars($cari) ?>">
    <div class="chip-group">
      <?php
      $daftarKategori = ['semua' => 'Semua', 'Seminar' => 'Seminar', 'Workshop' => 'Workshop', 'Lomba' => 'Lomba', 'Pelatihan' => 'Pelatihan'];
      foreach ($daftarKategori as $key => $label):
          $active = $kategoriFilter === $key ? 'active' : '';
      ?>
        <button type="submit" name="kategori" value="<?= $key ?>" class="chip <?= $active ?>"><?= $label ?></button>
      <?php endforeach; ?>
    </div>
  </form>

  <?php if (empty($eventTampil)): ?>
    <div class="empty-state">
      <div class="glyph">🔍</div>
      <h3>Belum ada event yang cocok</h3>
      <p>Coba ubah kata kunci pencarian, atau tunggu event terbaru dari admin.</p>
    </div>
  <?php else: ?>
    <div class="event-grid">
      <?php foreach ($eventTampil as $ev):
          if ($ev['tanggal'] > $today) { $statusLabel = 'Akan Datang'; $statusClass = 'status-upcoming'; }
          elseif ($ev['tanggal'] === $today) { $statusLabel = 'Berlangsung'; $statusClass = 'status-ongoing'; }
          else { $statusLabel = 'Selesai'; $statusClass = 'status-done'; }

          $catClass = ['Seminar'=>'cat-seminar','Workshop'=>'cat-workshop','Lomba'=>'cat-lomba','Pelatihan'=>'cat-pelatihan'][$ev['kategori']] ?? 'cat-seminar';
      ?>
      <div class="event-card">
        <?php if (!empty($ev['foto'])): ?>
          <img src="uploads/<?= htmlspecialchars($ev['foto']) ?>" alt="<?= htmlspecialchars($ev['judul']) ?>" class="event-photo">
        <?php endif; ?>
        <div class="card-top">
          <span class="event-code"><?= htmlspecialchars($ev['kode']) ?></span>
          <div class="badge-stack">
            <span class="cat-badge <?= $catClass ?>"><?= htmlspecialchars($ev['kategori']) ?></span>
            <span class="status-stamp <?= $statusClass ?>"><?= $statusLabel ?></span>
          </div>
        </div>
        <h3 class="event-title"><?= htmlspecialchars($ev['judul']) ?></h3>
        <div class="event-meta">
          <span><b>Tanggal</b> <?= date('d F Y', strtotime($ev['tanggal'])) ?>, <?= substr($ev['waktu'],0,5) ?></span>
          <span><b>Lokasi</b> <?= htmlspecialchars($ev['lokasi']) ?></span>
          <span><b>Panitia</b> <?= htmlspecialchars($ev['penyelenggara']) ?></span>
          <span><b>Kuota</b> <?= (int)$ev['kuota'] ?> peserta</span>
        </div>
        <div class="event-desc"><?= nl2br(htmlspecialchars($ev['deskripsi'])) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
