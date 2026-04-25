<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "koneksi.php";
require_once "classes/Pengunjung.php";
require_once "classes/User.php"; // 1. Panggil class User di sini

$pengunjung = new Pengunjung();
$userObj    = new User(); // 2. Buat objek User di sini

$username   = htmlspecialchars($_SESSION['username']);
$role       = htmlspecialchars($_SESSION['role']);
$cookieUser = $_COOKIE['username'] ?? 'Guest';

// Data Pengunjung
$total      = $pengunjung->countAll();
$aktif      = $pengunjung->countAktif();
$totalOrang = $pengunjung->sumOrang();
$recent     = $pengunjung->getRecent();

// 3. Ganti kode manual yang tadi dengan fungsi dari class User
$totalUser  = $userObj->countUsers(); 
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard – Museum Kota Bandung</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* CSS kamu tetap sama, tidak ada perubahan */
* { box-sizing: border-box; font-family: "Poppins", Arial, sans-serif; margin: 0; padding: 0; }
body { background: #fff5eb; color: #333; display: flex; min-height: 100vh; }
.sidebar { width: 230px; min-height: 100vh; background: linear-gradient(180deg, #d27e4a 0%, #a85a2a 100%); color: white; position: fixed; top: 0; left: 0; display: flex; flex-direction: column; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,.2); }
.sidebar-logo { padding: 20px 16px 16px; border-bottom: 1px solid rgba(255,255,255,.2); display: flex; align-items: center; gap: 10px; }
.sidebar-logo img { height: 45px; }
.sidebar-logo span { font-size: 13px; font-weight: 700; line-height: 1.3; }
.sidebar-menu { padding: 16px 0; flex: 1; }
.sidebar-menu a { display: flex; align-items: center; gap: 10px; padding: 12px 20px; color: rgba(255,255,255,.85); text-decoration: none; font-size: 14px; transition: all .25s; border-left: 3px solid transparent; }
.sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,.15); color: white; border-left-color: #ffe69c; }
.sidebar-menu a i { width: 18px; text-align: center; }
.sidebar-user { padding: 14px 16px; border-top: 1px solid rgba(255,255,255,.2); font-size: 12px; color: rgba(255,255,255,.8); }
.sidebar-user b { display: block; color: white; font-size: 14px; margin-bottom: 2px; }
.main { margin-left: 230px; flex: 1; display: flex; flex-direction: column; }
.topbar { background: linear-gradient(to right, #f9b05d, #d27e4a); padding: 14px 28px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 8px rgba(0,0,0,.15); position: sticky; top: 0; z-index: 50; }
.topbar h1 { color: white; font-size: 18px; font-weight: 700; }
.btn-logout { background: rgba(255,255,255,.25); border: 1px solid rgba(255,255,255,.5); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 600; transition: background .3s; }
.btn-logout:hover { background: rgba(255,255,255,.4); }
.content { padding: 28px; }
.welcome-banner { background: linear-gradient(135deg, #f9b05d, #d27e4a); color: white; border-radius: 16px; padding: 28px 32px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 8px 25px rgba(210,126,74,.35); }
.welcome-banner h1 { font-size: 22px; margin-bottom: 4px; }
.welcome-banner p { font-size: 13px; opacity: .9; }
.welcome-banner i { font-size: 55px; opacity: .25; }
.stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 24px; }
.stat-card { background: white; border-radius: 14px; padding: 20px; display: flex; align-items: center; gap: 14px; box-shadow: 0 3px 12px rgba(0,0,0,.07); border-left: 5px solid #f9b05d; }
.stat-card .ic { width: 50px; height: 50px; border-radius: 12px; background: linear-gradient(135deg, #f9b05d, #d27e4a); display: flex; align-items: center; justify-content: center; color: white; font-size: 20px; }
.stat-card h3 { font-size: 22px; color: #d27e4a; margin-bottom: 2px; }
.stat-card p  { font-size: 12px; color: #888; }
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.card { background: white; border-radius: 14px; box-shadow: 0 3px 12px rgba(0,0,0,.07); overflow: hidden; }
.card-header { background: linear-gradient(to right, #f9b05d, #d27e4a); color: white; padding: 14px 20px; font-weight: 700; font-size: 14px; display: flex; align-items: center; gap: 8px; justify-content: space-between; }
.card-header a { color: #ffe69c; font-size: 12px; text-decoration: none; }
.card-body { padding: 18px; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th { padding: 10px 12px; background: #fff8f0; color: #d27e4a; font-weight: 700; border-bottom: 2px solid #f9b05d44; text-align: left; }
td { padding: 10px 12px; border-bottom: 1px solid #f0e8df; }
tbody tr:hover { background: #fff8f0; }
tbody tr:last-child td { border-bottom: none; }
.badge { padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 700; }
.badge-aktif { background: #d4edda; color: #155724; }
.badge-selesai { background: #d1ecf1; color: #0c5460; }
.badge-dibatalkan { background: #f8d7da; color: #721c24; }
.menu-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.menu-card { padding: 20px; border-radius: 12px; background: #fff8f0; border: 1.5px solid #f9b05d44; text-align: center; text-decoration: none; color: #333; transition: all .25s; }
.menu-card:hover { background: linear-gradient(135deg,#f9b05d,#d27e4a); color: white; transform: translateY(-3px); }
.menu-card i { font-size: 28px; color: #f9b05d; margin-bottom: 8px; display: block; }
.menu-card:hover i { color: white; }
.menu-card h4 { font-size: 13px; margin-bottom: 3px; }
.menu-card p { font-size: 11px; opacity: .7; }
@media(max-width:900px) { .stats { grid-template-columns: repeat(2,1fr); } .grid-2 { grid-template-columns: 1fr; } }
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-logo">
        <img src="Logomuseum.png" alt="Logo">
        <span>Museum<br>Kota Bandung</span>
    </div>
    <nav class="sidebar-menu">
        <a href="dashboard.php" class="active"><i class="fa fa-gauge"></i> Dashboard</a>
        <a href="pengunjung.php"><i class="fa fa-users"></i> Data Pengunjung</a>
        <a href="index.html"><i class="fa fa-house"></i> Beranda Web</a>
        <a href="appointment.html"><i class="fa fa-calendar-plus"></i> Reservasi</a>
        <a href="event.html"><i class="fa fa-star"></i> Jadwal Event</a>
    </nav>
    <div class="sidebar-user">
        <b><i class="fa fa-circle-user"></i> <?= $username ?></b>
        <a href="logout.php" style="color:#ffe69c;text-decoration:none;font-size:12px;">
            <i class="fa fa-right-from-bracket"></i> Logout
        </a>
    </div>
</div>

<div class="main">
    <div class="topbar">
        <h1><i class="fa fa-gauge"></i> Dashboard Admin</h1>
        <a href="logout.php" class="btn-logout"><i class="fa fa-right-from-bracket"></i> Logout</a>
    </div>

    <div class="content">
        <div class="welcome-banner">
    <div>
        <h1>Selamat Datang, <?= $username ?>! 👋</h1>
        <p><?= date('l, d F Y') ?> &nbsp;|&nbsp; Panel Admin Museum Kota Bandung</p>
        <p style="font-size:12px; opacity:.8;">
            Login terakhir: <?= htmlspecialchars($cookieUser) ?>
        </p>
    </div>
            <i class="fa fa-building-columns"></i>
        </div>

        <div class="stats">
            <div class="stat-card">
                <div class="ic"><i class="fa fa-ticket"></i></div>
                <div><h3><?= $total ?></h3><p>Total Kunjungan</p></div>
            </div>
            <div class="stat-card">
                <div class="ic"><i class="fa fa-calendar-check"></i></div>
                <div><h3><?= $aktif ?></h3><p>Kunjungan Aktif</p></div>
            </div>
            <div class="stat-card">
                <div class="ic"><i class="fa fa-person-walking"></i></div>
                <div><h3><?= number_format($totalOrang) ?></h3><p>Total Orang</p></div>
            </div>
            <div class="stat-card">
                <div class="ic"><i class="fa fa-users-gear"></i></div>
                <div><h3><?= $totalUser ?></h3><p>Pengguna Sistem</p></div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-header">
                    <span><i class="fa fa-clock-rotate-left"></i> Pengunjung Terbaru</span>
                    <a href="pengunjung.php">Lihat Semua →</a>
                </div>
                <div class="card-body">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Kota</th>
                                <th>Foto</th> <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (mysqli_num_rows($recent) > 0): ?>
                            <?php while ($r = mysqli_fetch_assoc($recent)): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['nama']) ?></td>
                                <td><?= htmlspecialchars($r['asal_kota']) ?></td>
                                <td>
                                    <?php if(!empty($r['foto'])): ?>
                                        <img src="uploads/<?= $r['foto'] ?>" width="40" height="40" style="border-radius: 5px; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="fa fa-image" style="color:#ccc"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php $sc = strtolower(str_replace(' ','',$r['status'])); ?>
                                    <span class="badge badge-<?= $sc ?>"><?= $r['status'] ?></span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center;color:#999;padding:20px">Belum ada data</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span><i class="fa fa-th-large"></i> Menu Cepat</span>
                </div>
                <div class="card-body">
                    <div class="menu-grid">
                        <a href="tambah_pengunjung.php" class="menu-card">
                            <i class="fa fa-user-plus"></i>
                            <h4>Tambah Pengunjung</h4>
                            <p>Input Data & Upload Foto</p>
                        </a>
                        <a href="pengunjung.php" class="menu-card">
                            <i class="fa fa-users"></i>
                            <h4>Data Pengunjung</h4>
                            <p>Kelola (Edit/Hapus)</p>
                        </a>
                        <a href="appointment.html" class="menu-card">
                            <i class="fa fa-calendar-plus"></i>
                            <h4>Reservasi</h4>
                            <p>Kelola reservasi</p>
                        </a>
                        <a href="index.html" class="menu-card">
                            <i class="fa fa-globe"></i>
                            <h4>Website</h4>
                            <p>Ke halaman utama</p>
                        </a>
                    </div>
                </div>
            </div>

        </div></div></div></body>
</html>