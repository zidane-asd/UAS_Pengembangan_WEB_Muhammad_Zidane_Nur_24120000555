<?php
require_once 'koneksi.php';

// Proteksi halaman: harus login dan berperan sebagai admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

/**
 * Validasi & simpan foto event yang diupload ke folder uploads/.
 * Mengembalikan array ['sukses' => bool, 'nama' => string|null, 'pesan' => string]
 */
function simpanFotoEvent(array $file): array {
    $tipeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];
    $maksUkuran    = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $tipeDiizinkan, true)) {
        return ['sukses' => false, 'nama' => null, 'pesan' => 'Format foto harus JPG, PNG, atau WEBP.'];
    }
    if ($file['size'] > $maksUkuran) {
        return ['sukses' => false, 'nama' => null, 'pesan' => 'Ukuran foto maksimal 5MB.'];
    }

    $folderUpload = __DIR__ . '/uploads/';
    if (!is_dir($folderUpload)) {
        mkdir($folderUpload, 0755, true);
    }

    $ekstensi   = pathinfo($file['name'], PATHINFO_EXTENSION);
    $namaUnik   = 'event_' . uniqid() . '_' . time() . '.' . strtolower($ekstensi);
    $tujuan     = $folderUpload . $namaUnik;

    if (move_uploaded_file($file['tmp_name'], $tujuan)) {
        return ['sukses' => true, 'nama' => $namaUnik, 'pesan' => ''];
    }
    return ['sukses' => false, 'nama' => null, 'pesan' => 'Gagal menyimpan foto ke server.'];
}

$aksi = $_GET['aksi'] ?? '';

// ================= LOGOUT =================
if ($aksi === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$errorForm = '';
$paksaTampilan = null; // dipakai untuk memaksa tampilan tetap di form kalau ada error

// ================= PROSES SIMPAN TAMBAH EVENT =================
if ($aksi === 'simpan_tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul         = trim($_POST['judul'] ?? '');
    $kategori      = $_POST['kategori'] ?? 'Seminar';
    $tanggal       = $_POST['tanggal'] ?? '';
    $waktu         = $_POST['waktu'] ?? '';
    $lokasi        = trim($_POST['lokasi'] ?? '');
    $kuota         = (int)($_POST['kuota'] ?? 0);
    $penyelenggara = trim($_POST['penyelenggara'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');

    if ($judul === '' || $tanggal === '' || $waktu === '' || $lokasi === '' || $penyelenggara === '' || $kuota <= 0) {
        $errorForm = 'Mohon lengkapi semua kolom dengan benar.';
        $paksaTampilan = 'tambah';
    } else {
        // ===== PROSES UPLOAD FOTO (opsional) =====
        $namaFoto = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $hasilUpload = simpanFotoEvent($_FILES['foto']);
            if ($hasilUpload['sukses']) {
                $namaFoto = $hasilUpload['nama'];
            } else {
                $errorForm = $hasilUpload['pesan'];
                $paksaTampilan = 'tambah';
            }
        }

        if ($errorForm === '') {
            $maksPercobaan = 3;
            for ($percobaan = 1; $percobaan <= $maksPercobaan; $percobaan++) {
                try {
                    // Buat kode event otomatis: EVT-<tahun>-<nomor urut>
                    // Diambil dari kode TERBESAR yang pernah dipakai tahun ini, bukan dari jumlah baris,
                    // supaya tidak bentrok kalau ada event lama yang sudah dihapus.
                    $tahun = date('Y');
                    $stmtKode = $koneksi->prepare("SELECT kode FROM events WHERE kode LIKE :pola ORDER BY kode DESC LIMIT 1");
                    $stmtKode->execute([':pola' => "EVT-$tahun-%"]);
                    $kodeTerakhir = $stmtKode->fetch(PDO::FETCH_ASSOC);
                    $nomorTerakhir = $kodeTerakhir ? (int) substr($kodeTerakhir['kode'], -3) : 0;
                    $nomor = str_pad($nomorTerakhir + $percobaan, 3, '0', STR_PAD_LEFT);
                    $kode = "EVT-$tahun-$nomor";

                    $stmt = $koneksi->prepare(
                        "INSERT INTO events (kode, judul, kategori, tanggal, waktu, lokasi, kuota, penyelenggara, deskripsi, foto, dibuat_oleh)
                         VALUES (:kode, :judul, :kategori, :tanggal, :waktu, :lokasi, :kuota, :penyelenggara, :deskripsi, :foto, :dibuat_oleh)"
                    );
                    $stmt->execute([
                        ':kode' => $kode,
                        ':judul' => $judul,
                        ':kategori' => $kategori,
                        ':tanggal' => $tanggal,
                        ':waktu' => $waktu,
                        ':lokasi' => $lokasi,
                        ':kuota' => $kuota,
                        ':penyelenggara' => $penyelenggara,
                        ':deskripsi' => $deskripsi,
                        ':foto' => $namaFoto,
                        ':dibuat_oleh' => $_SESSION['user_id'],
                    ]);

                    header('Location: dashboardadmin.php?pesan=tambah');
                    exit;
                } catch (PDOException $e) {
                    $errorForm = 'Gagal menyimpan ke database: ' . $e->getMessage();
                    $paksaTampilan = 'tambah';
                    if ($e->getCode() === '23000' && $percobaan < $maksPercobaan) {
                        $errorForm = ''; // coba lagi dengan nomor berikutnya
                        continue;
                    }
                    break;
                }
            }
        }
    }
}

// ================= PROSES SIMPAN UBAH EVENT =================
if ($aksi === 'simpan_edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id            = (int)($_POST['id'] ?? 0);
    $judul         = trim($_POST['judul'] ?? '');
    $kategori      = $_POST['kategori'] ?? 'Seminar';
    $tanggal       = $_POST['tanggal'] ?? '';
    $waktu         = $_POST['waktu'] ?? '';
    $lokasi        = trim($_POST['lokasi'] ?? '');
    $kuota         = (int)($_POST['kuota'] ?? 0);
    $penyelenggara = trim($_POST['penyelenggara'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');

    if ($judul === '' || $tanggal === '' || $waktu === '' || $lokasi === '' || $penyelenggara === '' || $kuota <= 0) {
        $errorForm = 'Mohon lengkapi semua kolom dengan benar.';
        $paksaTampilan = 'edit';
    } else {
        // Ambil foto lama dulu, dipakai kalau tidak upload foto baru
        $stmtLama = $koneksi->prepare("SELECT foto FROM events WHERE id = :id LIMIT 1");
        $stmtLama->execute([':id' => $id]);
        $dataLama = $stmtLama->fetch(PDO::FETCH_ASSOC);
        $namaFoto = $dataLama['foto'] ?? null;

        // ===== PROSES UPLOAD FOTO BARU (opsional, menggantikan yang lama) =====
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $hasilUpload = simpanFotoEvent($_FILES['foto']);
            if ($hasilUpload['sukses']) {
                // Hapus file foto lama supaya tidak menumpuk di folder uploads
                if ($namaFoto && file_exists(__DIR__ . '/uploads/' . $namaFoto)) {
                    unlink(__DIR__ . '/uploads/' . $namaFoto);
                }
                $namaFoto = $hasilUpload['nama'];
            } else {
                $errorForm = $hasilUpload['pesan'];
                $paksaTampilan = 'edit';
            }
        }

        if ($errorForm === '') {
            try {
                $stmt = $koneksi->prepare(
                    "UPDATE events SET judul=:judul, kategori=:kategori, tanggal=:tanggal, waktu=:waktu,
                     lokasi=:lokasi, kuota=:kuota, penyelenggara=:penyelenggara, deskripsi=:deskripsi, foto=:foto
                     WHERE id=:id"
                );
                $stmt->execute([
                    ':judul' => $judul,
                    ':kategori' => $kategori,
                    ':tanggal' => $tanggal,
                    ':waktu' => $waktu,
                    ':lokasi' => $lokasi,
                    ':kuota' => $kuota,
                    ':penyelenggara' => $penyelenggara,
                    ':deskripsi' => $deskripsi,
                    ':foto' => $namaFoto,
                    ':id' => $id,
                ]);

                header('Location: dashboardadmin.php?pesan=ubah');
                exit;
            } catch (PDOException $e) {
                $errorForm = 'Gagal menyimpan ke database: ' . $e->getMessage();
                $paksaTampilan = 'edit';
            }
        }
    }
}

// ================= PROSES HAPUS EVENT =================
if ($aksi === 'hapus') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $koneksi->prepare("DELETE FROM events WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
    header('Location: dashboardadmin.php?pesan=hapus');
    exit;
}

// ================= TENTUKAN TAMPILAN YANG SEDANG DIBUKA =================
$tampilan  = $paksaTampilan ?? ($_GET['tampilan'] ?? 'list'); // list | tambah | edit
$eventEdit = null;

if ($tampilan === 'edit') {
    if ($paksaTampilan === 'edit') {
        // Gagal simpan perubahan: tampilkan lagi form edit dengan data yang tadi diketik, bukan data lama dari DB
        $eventEdit = [
            'id' => $id,
            'judul' => $judul,
            'kategori' => $kategori,
            'tanggal' => $tanggal,
            'waktu' => $waktu,
            'lokasi' => $lokasi,
            'kuota' => $kuota,
            'penyelenggara' => $penyelenggara,
            'deskripsi' => $deskripsi,
            'foto' => $namaFoto ?? null,
        ];
    } else {
        $idEdit = (int)($_GET['id'] ?? 0);
        $stmt = $koneksi->prepare("SELECT * FROM events WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $idEdit, PDO::PARAM_INT);
        $stmt->execute();
        $eventEdit = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$eventEdit) {
            header('Location: dashboardadmin.php');
            exit;
        }
    }
}

// ================= FILTER & PENCARIAN (hanya untuk tampilan list) =================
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

// Statistik ringkas (dihitung dari seluruh data, bukan hasil filter)
$semuaEvent = $koneksi->query("SELECT tanggal FROM events")->fetchAll(PDO::FETCH_ASSOC);
$total = count($semuaEvent);
$akanDatang = 0; $berlangsung = 0; $selesai = 0;
foreach ($semuaEvent as $ev) {
    if ($ev['tanggal'] > $today) $akanDatang++;
    elseif ($ev['tanggal'] === $today) $berlangsung++;
    else $selesai++;
}

$pesan = $_GET['pesan'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin — Smart Event Campus</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <div class="brand">
    <div class="brand-mark">SC</div>
    <div class="brand-text">
      <div class="title">Smart Event Campus</div>
      <div class="sub">Dashboard Administrator</div>
    </div>
  </div>
  <div class="topbar-right">
    <span class="who">Halo, <?= htmlspecialchars($_SESSION['username']) ?> (Admin)</span>
    <a class="btn-ghost" href="dashboardadmin.php?aksi=logout">Keluar</a>
  </div>
</header>

<main class="<?= $tampilan === 'list' ? '' : 'narrow' ?>">

<?php if ($tampilan === 'list'): ?>

  <div class="page-head">
    <div>
      <h1>Data Event Kampus</h1>
      <p>Catat, ubah, hapus, dan pantau seminar, workshop, lomba, dan pelatihan.</p>
    </div>
    <a class="btn-add" href="dashboardadmin.php?tampilan=tambah">+ Tambah Event</a>
  </div>

  <?php if ($pesan === 'tambah'): ?>
    <div class="alert alert-success">Event baru berhasil ditambahkan.</div>
  <?php elseif ($pesan === 'ubah'): ?>
    <div class="alert alert-success">Event berhasil diperbarui.</div>
  <?php elseif ($pesan === 'hapus'): ?>
    <div class="alert alert-success">Event berhasil dihapus.</div>
  <?php endif; ?>

  <div class="stats-row">
    <div class="stat-card"><div class="num"><?= $total ?></div><div class="lbl">Total Event</div></div>
    <div class="stat-card"><div class="num"><?= $akanDatang ?></div><div class="lbl">Akan Datang</div></div>
    <div class="stat-card"><div class="num"><?= $berlangsung ?></div><div class="lbl">Berlangsung</div></div>
    <div class="stat-card"><div class="num"><?= $selesai ?></div><div class="lbl">Selesai</div></div>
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
      <div class="glyph">＋</div>
      <h3>Belum ada event yang cocok</h3>
      <p>Coba ubah kata kunci pencarian, atau tambahkan event baru.</p>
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
        <div class="card-actions">
          <a class="btn-mini" href="dashboardadmin.php?tampilan=edit&id=<?= $ev['id'] ?>">Ubah</a>
          <a class="btn-mini danger" href="dashboardadmin.php?aksi=hapus&id=<?= $ev['id'] ?>"
             onclick="return confirm('Yakin ingin menghapus event ini secara permanen?');">Hapus</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php elseif ($tampilan === 'tambah'): ?>

  <div class="form-panel">
    <h2>Tambah Event Baru</h2>
    <p class="modal-sub">Lengkapi detail kegiatan yang akan dilaksanakan.</p>

    <?php if ($errorForm): ?>
      <div class="alert alert-error"><?= htmlspecialchars($errorForm) ?></div>
    <?php endif; ?>

    <form method="POST" action="dashboardadmin.php?aksi=simpan_tambah" enctype="multipart/form-data">
      <div class="form-row">
        <div class="field">
          <label>Judul Event</label>
          <input type="text" name="judul" required placeholder="cth. Seminar Karir Digital" value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Foto Event</label>
          <input type="file" name="foto" accept="image/png, image/jpeg, image/webp">
          <small>Format JPG/PNG/WEBP, maksimal 5MB. Opsional.</small>
        </div>
        <div class="field half">
          <label>Kategori</label>
          <select name="kategori">
            <?php foreach (['Seminar','Workshop','Lomba','Pelatihan'] as $k): ?>
              <option <?= (($_POST['kategori'] ?? '') === $k) ? 'selected' : '' ?>><?= $k ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field half">
          <label>Kuota Peserta</label>
          <input type="number" name="kuota" min="1" required placeholder="100" value="<?= htmlspecialchars($_POST['kuota'] ?? '') ?>">
        </div>
        <div class="field half">
          <label>Tanggal</label>
          <input type="date" name="tanggal" required value="<?= htmlspecialchars($_POST['tanggal'] ?? '') ?>">
        </div>
        <div class="field half">
          <label>Waktu</label>
          <input type="time" name="waktu" required value="<?= htmlspecialchars($_POST['waktu'] ?? '09:00') ?>">
        </div>
        <div class="field">
          <label>Lokasi</label>
          <input type="text" name="lokasi" required placeholder="cth. Aula Gedung Rektorat" value="<?= htmlspecialchars($_POST['lokasi'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Penyelenggara</label>
          <input type="text" name="penyelenggara" required placeholder="cth. BEM Fakultas Teknik" value="<?= htmlspecialchars($_POST['penyelenggara'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Deskripsi</label>
          <textarea name="deskripsi" placeholder="Ringkasan singkat kegiatan…"><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="modal-actions">
        <a class="btn-cancel" href="dashboardadmin.php">Batal</a>
        <button type="submit" class="btn-save">Simpan Event</button>
      </div>
    </form>
  </div>

<?php elseif ($tampilan === 'edit'): ?>

  <div class="form-panel">
    <h2>Ubah Event</h2>
    <p class="modal-sub">Kode event: <b><?= htmlspecialchars($eventEdit['kode']) ?></b> — perbarui detail di bawah ini.</p>

    <?php if ($errorForm): ?>
      <div class="alert alert-error"><?= htmlspecialchars($errorForm) ?></div>
    <?php endif; ?>

    <form method="POST" action="dashboardadmin.php?aksi=simpan_edit" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $eventEdit['id'] ?>">
      <div class="form-row">
        <div class="field">
          <label>Judul Event</label>
          <input type="text" name="judul" required value="<?= htmlspecialchars($eventEdit['judul']) ?>">
        </div>
        <div class="field">
          <label>Foto Event</label>
          <?php if (!empty($eventEdit['foto'])): ?>
            <img src="uploads/<?= htmlspecialchars($eventEdit['foto']) ?>" alt="Foto saat ini" class="foto-preview">
          <?php endif; ?>
          <input type="file" name="foto" accept="image/png, image/jpeg, image/webp">
          <small>Kosongkan jika tidak ingin mengganti foto. Maksimal 5MB.</small>
        </div>
        <div class="field half">
          <label>Kategori</label>
          <select name="kategori">
            <?php foreach (['Seminar','Workshop','Lomba','Pelatihan'] as $k): ?>
              <option <?= ($eventEdit['kategori'] === $k) ? 'selected' : '' ?>><?= $k ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field half">
          <label>Kuota Peserta</label>
          <input type="number" name="kuota" min="1" required value="<?= htmlspecialchars($eventEdit['kuota']) ?>">
        </div>
        <div class="field half">
          <label>Tanggal</label>
          <input type="date" name="tanggal" required value="<?= htmlspecialchars($eventEdit['tanggal']) ?>">
        </div>
        <div class="field half">
          <label>Waktu</label>
          <input type="time" name="waktu" required value="<?= htmlspecialchars(substr($eventEdit['waktu'],0,5)) ?>">
        </div>
        <div class="field">
          <label>Lokasi</label>
          <input type="text" name="lokasi" required value="<?= htmlspecialchars($eventEdit['lokasi']) ?>">
        </div>
        <div class="field">
          <label>Penyelenggara</label>
          <input type="text" name="penyelenggara" required value="<?= htmlspecialchars($eventEdit['penyelenggara']) ?>">
        </div>
        <div class="field">
          <label>Deskripsi</label>
          <textarea name="deskripsi"><?= htmlspecialchars($eventEdit['deskripsi']) ?></textarea>
        </div>
      </div>
      <div class="modal-actions">
        <a class="btn-cancel" href="dashboardadmin.php">Batal</a>
        <button type="submit" class="btn-save">Simpan Perubahan</button>
      </div>
    </form>
  </div>

<?php endif; ?>

</main>
</body>
</html>
