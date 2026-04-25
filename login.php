<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once "classes/User.php";
$userObj = new User();
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Username dan password wajib diisi!";
    } else {
        // Memanggil fungsi login dari Class User
        $user = $userObj->login($username, $password);

        if ($user) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            // Cookie untuk informasi login terakhir
            setcookie("username", $user['username'], time()+86400, "/");

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Username atau password salah!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin – Museum Kota Bandung</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* { box-sizing: border-box; font-family: "Poppins", Arial, sans-serif; }

body {
    margin: 0;
    min-height: 100vh;
    background-image: url('images.jpeg');
    background-size: cover;
    background-repeat: no-repeat;
    background-position: center;
    color: white;
}

/* ── Navbar ── */
.navbar {
    display: flex;
    align-items: center;
    background: linear-gradient(to right, #f9b05d, #d27e4a);
    padding: 10px 20px;
    position: sticky;
    top: 0;
    z-index: 999;
}
.logo-navbar { height: 70px; margin-right: 10px; }
.nav-links { display: flex; align-items: center; gap: 40px; }
.nav-links a {
    color: white; text-decoration: none; font-weight: 600;
    padding: 8px 12px; border-radius: 12px; transition: .3s;
}
.nav-links a:hover { background: rgba(255,255,255,.25); }
.dropdown { position: relative; }
.dropdown-menu {
    display: none; position: absolute; top: 110%; left: 0;
    background: white; min-width: 200px; border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,.15); overflow: hidden;
}
.dropdown-menu a { display: block; color: #333; padding: 12px 15px; }
.dropdown-menu a:hover { background: #f9b05d; color: white; }
.dropdown:hover .dropdown-menu { display: block; }
.arrow { font-size: 12px; transition: transform .5s ease; }
.dropdown:hover .arrow { transform: rotate(180deg); }

/* ── Login Card ── */
.login-wrapper {
    min-height: calc(100vh - 100px);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 40px 20px;
}

.login-card {
    width: 380px;
    background: rgba(0,0,0,.60);
    padding: 40px 35px;
    border-radius: 16px;
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.1);
    box-shadow: 0 20px 50px rgba(0,0,0,.4);
}

.login-card .logo-area {
    text-align: center;
    margin-bottom: 20px;
}
.login-card .logo-area img { height: 65px; }
.login-card h2 {
    text-align: center;
    font-size: 22px;
    font-weight: 700;
    margin: 0 0 6px;
    letter-spacing: 1px;
}
.login-card p.subtitle {
    text-align: center;
    font-size: 13px;
    color: #ddd;
    margin: 0 0 25px;
}

.input-group {
    position: relative;
    margin-bottom: 16px;
}
.input-group i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #aaa;
    font-size: 15px;
}
.input-group input {
    width: 100%;
    padding: 13px 14px 13px 40px;
    border: 1px solid rgba(255,255,255,.2);
    background: rgba(255,255,255,.12);
    color: white;
    font-size: 14px;
    border-radius: 8px;
    outline: none;
    transition: border .3s;
}
.input-group input::placeholder { color: #bbb; }
.input-group input:focus { border-color: #f9b05d; background: rgba(255,255,255,.18); }

/* toggle password */
.toggle-pass {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #aaa;
    font-size: 15px;
}
.toggle-pass:hover { color: #f9b05d; }

.btn-login {
    width: 100%;
    padding: 13px;
    border: none;
    background: linear-gradient(to right, #f9b05d, #d27e4a);
    color: white;
    font-size: 15px;
    font-weight: 700;
    border-radius: 8px;
    cursor: pointer;
    letter-spacing: .5px;
    transition: opacity .3s, transform .2s;
    margin-top: 4px;
}
.btn-login:hover { opacity: .9; transform: translateY(-1px); }

.alert {
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.alert-error { background: rgba(220,53,69,.25); border: 1px solid rgba(220,53,69,.5); color: #ff8a8a; }
.alert-success { background: rgba(40,167,69,.25); border: 1px solid rgba(40,167,69,.5); color: #7dffb3; }

.register-link {
    text-align: center;
    margin-top: 20px;
    font-size: 13px;
    color: #ccc;
}
.register-link a { color: #f9b05d; font-weight: 600; text-decoration: none; }
.register-link a:hover { text-decoration: underline; }

/* ── Footer ── */
.footer {
    padding: 20px;
    text-align: center;
    background: linear-gradient(to right, #f9b05d, #d27e4a);
    color: white;
    font-size: 13px;
}
.footer h2 { margin: 0; font-size: 15px; }
.footer p  { margin: 4px 0 0; color: #eee; font-size: 12px; }

@media(max-width:480px) {
    .login-card { width: 90%; }
    .nav-links { display: none; }
}
</style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <img src="logomuseumkotabandung.png" class="logo-navbar" alt="Logo Museum Kota Bandung">
    <div class="nav-links">
        <a href="index.html">Beranda</a>
        <a href="appointment.html">Reservasi Museum</a>
        <a href="registrasi.php">Registrasi Pengunjung</a>
        <div class="dropdown">
            <a href="#" class="dropdown-toggle">Museum Virtual <span class="arrow">▼</span></a>
            <div class="dropdown-menu">
                <a href="museumLayout.html">Layout Interaktif</a>
                <a href="virtualTour.html">Virtual Tour</a>
                <a href="virtualTour3D.html">Virtual Tour 3D</a>
            </div>
        </div>
        <div class="dropdown">
            <a href="#" class="dropdown-toggle">Informasi <span class="arrow">▼</span></a>
            <div class="dropdown-menu">
                <a href="maps.html">Maps</a>
                <a href="contactform.html">Contact Us</a>
                <a href="event.html">Jadwal Event</a>
                <a href="pameran.html">Pameran</a>
                <a href="Relawan.html">Relawan & Donatur</a>
            </div>
        </div>
        <a href="login.php" style="color:#ffe69c;">Login</a>
    </div>
</div>

<!-- Login Form -->
<div class="login-wrapper">
    <div class="login-card">

        <div class="logo-area">
            <img src="logomuseumkotabandung.png" alt="Logo Museum Kota Bandung">
        </div>

        <h2>LOGIN ADMIN</h2>
        <p class="subtitle">Museum Kota Bandung</p>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fa fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">
            <i class="fa fa-circle-check"></i> Registrasi berhasil! Silakan login.
        </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="input-group">
                <i class="fa fa-user"></i>
                <input type="text" name="username" placeholder="Username" required
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>
            <div class="input-group">
                <i class="fa fa-lock"></i>
                <input type="password" name="password" id="password" placeholder="Password" required>
                <span class="toggle-pass" onclick="togglePassword()">
                    <i class="fa fa-eye" id="eyeIcon"></i>
                </span>
            </div>
            <button type="submit" class="btn-login">
                <i class="fa fa-right-to-bracket"></i> MASUK
            </button>
        </form>

        <div class="register-link">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
        </div>
    </div>
</div>

<!-- Footer -->
<div class="footer">
    <h2>© 2025 Museum Kota Bandung</h2>
    <p>Website resmi Museum Kota Bandung | Dibuat oleh Kelompok 1</p>
</div>

<script>
function togglePassword() {
    const input   = document.getElementById('password');
    const icon    = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa fa-eye';
    }
}
</script>
</body>
</html>