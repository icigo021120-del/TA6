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
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirmasi'] ?? '';

    if (empty($username) || empty($email) || empty($password) || empty($konfirm)) {
        $error = "Semua kolom wajib diisi!";
    } elseif ($password !== $konfirm) {
        $error = "Konfirmasi password tidak cocok!";
    } elseif ($userObj->isExist($username, $email)) {
        $error = "Username atau email sudah terdaftar!";
    } else {
        if ($userObj->register($username, $email, $password)) {
            header("Location: login.php?registered=1");
            exit();
        } else {
            $error = "Terjadi kesalahan server.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registrasi – Museum Kota Bandung</title>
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

.register-wrapper {
    min-height: calc(100vh - 100px);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 40px 20px;
}

.register-card {
    width: 420px;
    background: rgba(0,0,0,.60);
    padding: 40px 35px;
    border-radius: 16px;
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.1);
    box-shadow: 0 20px 50px rgba(0,0,0,.4);
}

.logo-area { text-align: center; margin-bottom: 18px; }
.logo-area img { height: 60px; }

h2 {
    text-align: center;
    font-size: 22px;
    font-weight: 700;
    margin: 0 0 4px;
    letter-spacing: 1px;
}
p.subtitle {
    text-align: center;
    font-size: 13px;
    color: #ddd;
    margin: 0 0 22px;
}

.input-group {
    position: relative;
    margin-bottom: 14px;
}
.input-group i.icon-left {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #aaa;
    font-size: 14px;
}
.input-group input {
    width: 100%;
    padding: 12px 14px 12px 40px;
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

.toggle-pass {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #aaa;
    font-size: 14px;
}
.toggle-pass:hover { color: #f9b05d; }

/* Password strength */
.strength-bar { height: 4px; border-radius: 4px; margin: -8px 0 12px; background: #555; overflow: hidden; }
.strength-fill { height: 100%; width: 0; transition: width .4s, background .4s; border-radius: 4px; }

.btn-register {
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
.btn-register:hover { opacity: .9; transform: translateY(-1px); }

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

.login-link {
    text-align: center;
    margin-top: 18px;
    font-size: 13px;
    color: #ccc;
}
.login-link a { color: #f9b05d; font-weight: 600; text-decoration: none; }
.login-link a:hover { text-decoration: underline; }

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
    .register-card { width: 90%; }
    .nav-links { display: none; }
}
</style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <img src="logomuseumkotabandung.png" class="logo-navbar" alt="Logo Museum">
    <div class="nav-links">
        <a href="index.html">Beranda</a>
        <a href="login.php" style="color:#ffe69c;">Login</a>
        <a href="register.php" style="background:rgba(255,255,255,.2);">Daftar</a>
    </div>
</div>

<!-- Register Form -->
<div class="register-wrapper">
    <div class="register-card">

        <div class="logo-area">
            <img src="logomuseumkotabandung.png" alt="Logo Museum Kota Bandung">
        </div>

        <h2>DAFTAR AKUN</h2>
        <p class="subtitle">Museum Kota Bandung</p>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fa fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="input-group">
                <i class="fa fa-user icon-left"></i>
                <input type="text" name="username" placeholder="Username (min. 4 karakter)" required
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>

            <div class="input-group">
                <i class="fa fa-envelope icon-left"></i>
                <input type="email" name="email" placeholder="Alamat Email" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="input-group">
                <i class="fa fa-lock icon-left"></i>
                <input type="password" name="password" id="pass1"
                       placeholder="Password (min. 6 karakter)" required
                       oninput="checkStrength(this.value)">
                <span class="toggle-pass" onclick="togglePass('pass1','eye1')">
                    <i class="fa fa-eye" id="eye1"></i>
                </span>
            </div>
            <div class="strength-bar">
                <div class="strength-fill" id="strengthFill"></div>
            </div>

            <div class="input-group">
                <i class="fa fa-lock icon-left"></i>
                <input type="password" name="konfirmasi" id="pass2"
                       placeholder="Konfirmasi Password" required>
                <span class="toggle-pass" onclick="togglePass('pass2','eye2')">
                    <i class="fa fa-eye" id="eye2"></i>
                </span>
            </div>

            <button type="submit" class="btn-register">
                <i class="fa fa-user-plus"></i> DAFTAR SEKARANG
            </button>
        </form>

        <div class="login-link">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
    </div>
</div>

<!-- Footer -->
<div class="footer">
    <h2>© 2025 Museum Kota Bandung</h2>
    <p>Website resmi Museum Kota Bandung | Dibuat oleh Kelompok 1</p>
</div>

<script>
function togglePass(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa fa-eye';
    }
}

function checkStrength(val) {
    const fill = document.getElementById('strengthFill');
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const pct   = (score / 5) * 100;
    const color = score <= 1 ? '#dc3545' : score <= 3 ? '#ffc107' : '#28a745';
    fill.style.width      = pct + '%';
    fill.style.background = color;
}
</script>
</body>
</html>