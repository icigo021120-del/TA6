<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once "koneksi.php";
if (!isset($conn)) {
    $db = new Database();
    $conn = $db->conn;
}

$username = htmlspecialchars($_SESSION['username']);
$pesan    = "";
$tipe_pesan = "";

// ============================================================
// CREATE – Tambah Pengunjung
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah') {
    $nama         = trim($_POST['nama'] ?? '');
    $asal_kota    = trim($_POST['asal_kota'] ?? '');
    $tgl_kunjung  = $_POST['tgl_kunjung'] ?? '';
    $jenis_tiket  = $_POST['jenis_tiket'] ?? 'Reguler';
    $jumlah_orang = (int)($_POST['jumlah_orang'] ?? 1);
    $no_telepon   = trim($_POST['no_telepon'] ?? '');
    $status       = $_POST['status'] ?? 'Aktif';
    $foto = "";
if (!empty($_FILES['foto']['name'])) {
    $folder = "uploads/";

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $namaFile = time() . "_" . basename($_FILES['foto']['name']);
    $target   = $folder . $namaFile;

    move_uploaded_file($_FILES['foto']['tmp_name'], $target);
    $foto = $namaFile;
}

    if ($nama && $asal_kota && $tgl_kunjung) {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO pengunjung (nama, asal_kota, tgl_kunjung, jenis_tiket, jumlah_orang, no_telepon, status, foto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssisss",
    $nama, $asal_kota, $tgl_kunjung, $jenis_tiket, $jumlah_orang, $no_telepon, $status, $foto);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "✅ Data pengunjung <b>$nama</b> berhasil ditambahkan!";
            $tipe_pesan = "success";
        } else {
            $pesan = "❌ Gagal menambahkan data: " . mysqli_error($conn);
            $tipe_pesan = "error";
        }
    } else {
        $pesan = "⚠️ Nama, asal kota, dan tanggal kunjung wajib diisi!";
        $tipe_pesan = "warning";
    }
}

// ============================================================
// UPDATE – Edit Pengunjung
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id           = (int)$_POST['id'];
    $nama         = trim($_POST['nama'] ?? '');
    $asal_kota    = trim($_POST['asal_kota'] ?? '');
    $tgl_kunjung  = $_POST['tgl_kunjung'] ?? '';
    $jenis_tiket  = $_POST['jenis_tiket'] ?? 'Reguler';
    $jumlah_orang = (int)($_POST['jumlah_orang'] ?? 1);
    $no_telepon   = trim($_POST['no_telepon'] ?? '');
    $status       = $_POST['status'] ?? 'Aktif';
    $foto         = trim($_POST['foto'] ?? '');
    $stmt = mysqli_prepare($conn,
        "UPDATE pengunjung SET nama=?, asal_kota=?, tgl_kunjung=?, jenis_tiket=?,
         jumlah_orang=?, no_telepon=?, status=?, foto=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "ssssisssi",
    $nama, $asal_kota, $tgl_kunjung, $jenis_tiket, $jumlah_orang, $no_telepon, $status, $foto, $id);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = "✅ Data pengunjung <b>$nama</b> berhasil diperbarui!";
        $tipe_pesan = "success";
    } else {
        $pesan = "❌ Gagal mengupdate data: " . mysqli_error($conn);
        $tipe_pesan = "error";
    }
}

// ============================================================
// DELETE – Hapus Pengunjung
// ============================================================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM pengunjung WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = "🗑️ Data pengunjung berhasil dihapus.";
        $tipe_pesan = "info";
    } else {
        $pesan = "❌ Gagal menghapus: " . mysqli_error($conn);
        $tipe_pesan = "error";
    }
}

// ============================================================
// READ – Ambil data untuk edit (isi form)
// ============================================================
$data_edit = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM pengunjung WHERE id=$id LIMIT 1");
    $data_edit = mysqli_fetch_assoc($res);
}

// ============================================================
// READ – Ambil semua data pengunjung (dengan search)
// ============================================================
$keyword = trim($_GET['cari'] ?? '');
if ($keyword) {
    $k = mysqli_real_escape_string($conn, $keyword);
    $query = "SELECT * FROM pengunjung WHERE nama LIKE '%$k%' OR asal_kota LIKE '%$k%' OR jenis_tiket LIKE '%$k%' ORDER BY created_at DESC";
} else {
    $query = "SELECT * FROM pengunjung ORDER BY created_at DESC";
}
$db = new Database(); // Inisialisasi dulu class databasenya
$conn = $db->conn;    // Ambil koneksinya dari dalam class
$result = mysqli_query($conn, $query);

// Statistik
$totalPengunjung = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM pengunjung"))[0];
$totalAktif      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM pengunjung WHERE status='Aktif'"))[0];
$totalOrang      = mysqli_fetch_row(mysqli_query($conn, "SELECT SUM(jumlah_orang) FROM pengunjung"))[0] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Pengunjung – Museum Kota Bandung</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* { box-sizing: border-box; font-family: "Poppins", Arial, sans-serif; margin: 0; padding: 0; }
body { background: #fff5eb; color: #333; display: flex; min-height: 100vh; }

/* ── SIDEBAR ── */
.sidebar {
    width: 230px;
    min-height: 100vh;
    background: linear-gradient(180deg, #d27e4a 0%, #a85a2a 100%);
    color: white;
    position: fixed;
    top: 0; left: 0;
    display: flex;
    flex-direction: column;
    z-index: 100;
    box-shadow: 4px 0 15px rgba(0,0,0,.2);
}
.sidebar-logo {
    padding: 20px 16px 16px;
    border-bottom: 1px solid rgba(255,255,255,.2);
    display: flex;
    align-items: center;
    gap: 10px;
}
.sidebar-logo img { height: 45px; }
.sidebar-logo span { font-size: 13px; font-weight: 700; line-height: 1.3; }
.sidebar-menu { padding: 16px 0; flex: 1; }
.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    color: rgba(255,255,255,.85);
    text-decoration: none;
    font-size: 14px;
    transition: all .25s;
    border-left: 3px solid transparent;
}
.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: rgba(255,255,255,.15);
    color: white;
    border-left-color: #ffe69c;
}
.sidebar-menu a i { width: 18px; text-align: center; }
.sidebar-user {
    padding: 14px 16px;
    border-top: 1px solid rgba(255,255,255,.2);
    font-size: 12px;
    color: rgba(255,255,255,.8);
}
.sidebar-user b { display: block; color: white; font-size: 14px; margin-bottom: 2px; }

/* ── MAIN CONTENT ── */
.main { margin-left: 230px; flex: 1; display: flex; flex-direction: column; }

/* ── TOPBAR ── */
.topbar {
    background: linear-gradient(to right, #f9b05d, #d27e4a);
    padding: 14px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 2px 8px rgba(0,0,0,.15);
    position: sticky; top: 0; z-index: 50;
}
.topbar h1 { color: white; font-size: 18px; font-weight: 700; }
.btn-logout {
    background: rgba(255,255,255,.25);
    border: 1px solid rgba(255,255,255,.5);
    color: white;
    padding: 7px 16px;
    border-radius: 20px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: background .3s;
}
.btn-logout:hover { background: rgba(255,255,255,.4); }

/* ── CONTENT AREA ── */
.content { padding: 28px; }

/* ── STATS ── */
.stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-bottom: 24px; }
.stat-card {
    background: white;
    border-radius: 14px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 3px 12px rgba(0,0,0,.07);
    border-left: 5px solid #f9b05d;
}
.stat-card .ic {
    width: 50px; height: 50px;
    border-radius: 12px;
    background: linear-gradient(135deg, #f9b05d, #d27e4a);
    display: flex; align-items: center; justify-content: center;
    color: white; font-size: 20px;
}
.stat-card h3 { font-size: 24px; color: #d27e4a; margin-bottom: 2px; }
.stat-card p  { font-size: 12px; color: #888; }

/* ── ALERT ── */
.alert {
    padding: 12px 18px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: fadeIn .4s ease;
}
@keyframes fadeIn { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
.alert-success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
.alert-error   { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
.alert-warning { background: #fff3cd; border: 1px solid #ffeeba; color: #856404; }
.alert-info    { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }

/* ── CARD ── */
.card {
    background: white;
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(0,0,0,.07);
    margin-bottom: 24px;
    overflow: hidden;
}
.card-header {
    background: linear-gradient(to right, #f9b05d, #d27e4a);
    color: white;
    padding: 14px 20px;
    font-weight: 700;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.card-body { padding: 22px; }

/* ── FORM GRID ── */
.form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
.form-group { display: flex; flex-direction: column; gap: 5px; }
.form-group label { font-size: 12px; font-weight: 600; color: #555; }
.form-group input,
.form-group select {
    padding: 10px 13px;
    border: 1.5px solid #ddd;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
    transition: border .25s;
    background: #fafafa;
}
.form-group input:focus,
.form-group select:focus { border-color: #f9b05d; background: white; }
.form-actions { margin-top: 16px; display: flex; gap: 10px; }

/* ── BUTTONS ── */
.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all .25s;
    text-decoration: none;
}
.btn-primary { background: linear-gradient(to right, #f9b05d, #d27e4a); color: white; }
.btn-primary:hover { opacity: .88; transform: translateY(-1px); }
.btn-warning { background: #ffc107; color: #333; }
.btn-warning:hover { background: #e0a800; }
.btn-danger  { background: #dc3545; color: white; }
.btn-danger:hover { background: #c82333; }
.btn-secondary { background: #6c757d; color: white; }
.btn-secondary:hover { background: #5a6268; }
.btn-sm { padding: 6px 12px; font-size: 12px; }

/* ── SEARCH BAR ── */
.search-bar {
    display: flex;
    gap: 10px;
    margin-bottom: 14px;
    align-items: center;
}
.search-bar input {
    flex: 1;
    padding: 10px 14px;
    border: 1.5px solid #ddd;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
}
.search-bar input:focus { border-color: #f9b05d; }

/* ── TABLE ── */
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
thead tr { background: linear-gradient(to right, #f9b05d22, #d27e4a22); }
th { padding: 12px 14px; text-align: left; font-weight: 700; color: #d27e4a; border-bottom: 2px solid #f9b05d55; white-space: nowrap; }
td { padding: 12px 14px; border-bottom: 1px solid #f0e8df; vertical-align: middle; }
tbody tr:hover { background: #fff8f0; }
tbody tr:last-child td { border-bottom: none; }

/* Badge status */
.badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.badge-aktif      { background: #d4edda; color: #155724; }
.badge-selesai    { background: #d1ecf1; color: #0c5460; }
.badge-dibatalkan { background: #f8d7da; color: #721c24; }

/* Badge tiket */
.badge-reguler   { background: #e2e3e5; color: #383d41; }
.badge-pelajar   { background: #cce5ff; color: #004085; }
.badge-rombongan { background: #d4edda; color: #155724; }
.badge-vip       { background: #fff3cd; color: #856404; }

.no-data { text-align: center; padding: 40px; color: #999; font-size: 14px; }
.no-data i { font-size: 40px; display: block; margin-bottom: 10px; opacity: .4; }

/* ── MODAL EDIT ── */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.5);
    z-index: 200;
    align-items: center;
    justify-content: center;
}
.modal-overlay.show { display: flex; }
.modal-box {
    background: white;
    border-radius: 16px;
    width: 90%;
    max-width: 640px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,.3);
    animation: slideUp .3s ease;
}
@keyframes slideUp { from { transform: translateY(30px); opacity:0; } to { transform: translateY(0); opacity:1; } }
.modal-header {
    background: linear-gradient(to right, #f9b05d, #d27e4a);
    color: white;
    padding: 16px 22px;
    font-weight: 700;
    font-size: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.modal-close { cursor: pointer; font-size: 20px; opacity: .8; }
.modal-close:hover { opacity: 1; }
.modal-body { padding: 24px; }

@media(max-width:768px) {
    .sidebar { width: 200px; }
    .main { margin-left: 200px; }
    .stats { grid-template-columns: 1fr; }
    .form-grid { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<div class="sidebar">
    <div class="sidebar-logo">
        <img src="Logomuseum.png" alt="Logo">
        <span>Museum<br>Kota Bandung</span>
    </div>
    <nav class="sidebar-menu">
        <a href="dashboard.php"><i class="fa fa-gauge"></i> Dashboard</a>
        <a href="pengunjung.php" class="active"><i class="fa fa-users"></i> Data Pengunjung</a>
        <a href="index.html"><i class="fa fa-house"></i> Beranda Web</a>
        <a href="appointment.html"><i class="fa fa-calendar-plus"></i> Reservasi</a>
        <a href="event.html"><i class="fa fa-star"></i> Jadwal Event</a>
    </nav>
    <div class="sidebar-user">
        <b><i class="fa fa-circle-user"></i> <?= $username ?></b>
        <a href="logout.php" style="color:#ffe69c;font-size:12px;text-decoration:none;">
            <i class="fa fa-right-from-bracket"></i> Logout
        </a>
    </div>
</div>

<!-- ── MAIN CONTENT ── -->
<div class="main">

    <!-- Topbar -->
    <div class="topbar">
        <h1><i class="fa fa-users"></i> Manajemen Data Pengunjung</h1>
        <a href="logout.php" class="btn-logout"><i class="fa fa-right-from-bracket"></i> Logout</a>
    </div>

    <div class="content">

        <!-- Alert -->
        <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe_pesan ?>">
            <i class="fa fa-<?= $tipe_pesan==='success'?'circle-check':($tipe_pesan==='error'?'circle-xmark':($tipe_pesan==='warning'?'triangle-exclamation':'circle-info')) ?>"></i>
            <?= $pesan ?>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats">
            <div class="stat-card">
                <div class="ic"><i class="fa fa-users"></i></div>
                <div><h3><?= $totalPengunjung ?></h3><p>Total Kunjungan</p></div>
            </div>
            <div class="stat-card">
                <div class="ic"><i class="fa fa-calendar-check"></i></div>
                <div><h3><?= $totalAktif ?></h3><p>Kunjungan Aktif</p></div>
            </div>
            <div class="stat-card">
                <div class="ic"><i class="fa fa-person-walking"></i></div>
                <div><h3><?= number_format($totalOrang) ?></h3><p>Total Pengunjung (orang)</p></div>
            </div>
        </div>

        <!-- ── FORM TAMBAH (CREATE) ── -->
        <div class="card">
            <div class="card-header">
                <i class="fa fa-plus-circle"></i> Tambah Pengunjung Baru
            </div>
            <div class="card-body">
                <form method="POST" action="pengunjung.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="tambah">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nama Lengkap *</label>
                            <input type="text" name="nama" placeholder="Nama pengunjung" required>
                        </div>
                        <div class="form-group">
                            <label>Asal Kota *</label>
                            <input type="text" name="asal_kota" placeholder="Kota asal" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Kunjung *</label>
                            <input type="date" name="tgl_kunjung" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label>Jenis Tiket</label>
                            <select name="jenis_tiket">
                                <option value="Reguler">Reguler</option>
                                <option value="Pelajar">Pelajar</option>
                                <option value="Rombongan">Rombongan</option>
                                <option value="VIP">VIP</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Jumlah Orang</label>
                            <input type="number" name="jumlah_orang" min="1" value="1" required>
                        </div>
                        <div class="form-group">
                            <label>No. Telepon</label>
                            <input type="text" name="no_telepon" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="Aktif">Aktif</option>
                                <option value="Selesai">Selesai</option>
                                <option value="Dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Upload Foto</label>
                             <input type="file" name="foto">
                            </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-plus"></i> Tambah Pengunjung
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ── TABEL (READ) ── -->
        <div class="card">
            <div class="card-header">
                <i class="fa fa-table-list"></i> Daftar Pengunjung Museum
            </div>
            <div class="card-body">

                <!-- Search -->
                <form method="GET" action="pengunjung.php">
                    <div class="search-bar">
                        <input type="text" name="cari" placeholder="🔍  Cari nama, kota, atau jenis tiket..."
                               value="<?= htmlspecialchars($keyword) ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($keyword): ?>
                        <a href="pengunjung.php" class="btn btn-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Asal Kota</th>
                                <th>Tgl. Kunjung</th>
                                <th>Tiket</th>
                                <th>Jml. Orang</th>
                                <th>No. Telepon</th>
                                <th>Foto</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><b>#<?= $row['id'] ?></b></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                <td><i class="fa fa-location-dot" style="color:#f9b05d"></i> <?= htmlspecialchars($row['asal_kota']) ?></td>
                                <td><?= date('d/m/Y', strtotime($row['tgl_kunjung'])) ?></td>
                                <td>
                                    <?php
                                    $tc = strtolower($row['jenis_tiket']);
                                    echo "<span class='badge badge-$tc'>{$row['jenis_tiket']}</span>";
                                    ?>
                                </td>
                                <td style="text-align:center"><b><?= $row['jumlah_orang'] ?></b></td>
                                <td><?= htmlspecialchars($row['no_telepon'] ?: '-') ?></td>
                                <td>
                                    <?php if ($row['foto']): ?>
                                    <img src="uploads/<?= $row['foto'] ?>" width="60">
                                    <?php else: ?>
                                    -
                                    <?php endif; ?>
                                    </td>
                                <td>
                                    <?php
                                    $sc = strtolower(str_replace(' ', '', $row['status']));
                                    echo "<span class='badge badge-$sc'>{$row['status']}</span>";
                                    ?>
                                </td>
                                <td style="white-space:nowrap">
                                    <!-- EDIT (UPDATE) -->
                                    <button class="btn btn-warning btn-sm"
                                        onclick="bukaModal(
                                            <?= $row['id'] ?>,
                                            '<?= addslashes($row['nama']) ?>',
                                            '<?= addslashes($row['asal_kota']) ?>',
                                            '<?= $row['tgl_kunjung'] ?>',
                                            '<?= $row['jenis_tiket'] ?>',
                                            <?= $row['jumlah_orang'] ?>,
                                            '<?= addslashes($row['no_telepon']) ?>',
                                            '<?= $row['status'] ?>'
                                        )">
                                        <i class="fa fa-pen"></i> Edit
                                    </button>
                                    <!-- DELETE -->
                                    <a href="pengunjung.php?hapus=<?= $row['id'] ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus data pengunjung ini?')">
                                        <i class="fa fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="no-data">
                                    <i class="fa fa-inbox"></i>
                                    <?= $keyword ? "Tidak ada data yang cocok dengan \"<b>$keyword</b>\"" : "Belum ada data pengunjung." ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /content -->
</div><!-- /main -->

<!-- ══════════════════════════════════════════
     MODAL EDIT (UPDATE)
════════════════════════════════════════════ -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal-box">
        <div class="modal-header">
            <span><i class="fa fa-pen"></i> Edit Data Pengunjung</span>
            <span class="modal-close" onclick="tutupModal()">✕</span>
        </div>
        <div class="modal-body">
            <form method="POST" action="pengunjung.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama" id="edit_nama" required>
                    </div>
                    <div class="form-group">
                        <label>Asal Kota *</label>
                        <input type="text" name="asal_kota" id="edit_asal_kota" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Kunjung *</label>
                        <input type="date" name="tgl_kunjung" id="edit_tgl_kunjung" required>
                    </div>
                    <div class="form-group">
                        <label>Jenis Tiket</label>
                        <select name="jenis_tiket" id="edit_jenis_tiket">
                            <option value="Reguler">Reguler</option>
                            <option value="Pelajar">Pelajar</option>
                            <option value="Rombongan">Rombongan</option>
                            <option value="VIP">VIP</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Orang</label>
                        <input type="number" name="jumlah_orang" id="edit_jumlah_orang" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telepon" id="edit_no_telepon">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="edit_status">
                            <option value="Aktif">Aktif</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Dibatalkan">Dibatalkan</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions" style="margin-top:20px">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="tutupModal()">
                        <i class="fa fa-xmark"></i> Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function bukaModal(id, nama, asal_kota, tgl, tiket, jumlah, telepon, status) {
    document.getElementById('edit_id').value          = id;
    document.getElementById('edit_nama').value        = nama;
    document.getElementById('edit_asal_kota').value   = asal_kota;
    document.getElementById('edit_tgl_kunjung').value = tgl;
    document.getElementById('edit_jenis_tiket').value = tiket;
    document.getElementById('edit_jumlah_orang').value= jumlah;
    document.getElementById('edit_no_telepon').value  = telepon;
    document.getElementById('edit_status').value      = status;
    document.getElementById('modalEdit').classList.add('show');
}
function tutupModal() {
    document.getElementById('modalEdit').classList.remove('show');
}
// Tutup modal jika klik di luar kotak
document.getElementById('modalEdit').addEventListener('click', function(e) {
    if (e.target === this) tutupModal();
});
</script>
</body>
</html>