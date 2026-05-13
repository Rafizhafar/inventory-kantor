<?php
session_start();

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit;
}

include 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? 'admin/dashboard_admin.php' : 'staff/dashboard_staff.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user) {
        if ($password == $user['password']) {
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];
            header("Location: " . ($user['role'] == 'admin' ? 'admin/dashboard_admin.php' : 'staff/dashboard_staff.php'));
            exit;
        } else {
            $error = "Password salah.";
        }
    } else {
        $error = "Username tidak ditemukan.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Office Inventory</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }

:root {
    --sky: #0ea5e9;
    --sky-dark: #0284c7;
    --sky-light: #e0f2fe;
    --ink: #0f172a;
    --muted: #64748b;
    --border: #e2e8f0;
    --bg: #f8fafc;
}

body {
    background: var(--bg);
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}

.container {
    width: 900px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #fff;
    border-radius: 20px;
    border: 1px solid var(--border);
    overflow: hidden;
}

/* LEFT */
.left {
    background: var(--sky);
    padding: 52px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    color: #fff;
}

.left-logo {
    width: 48px;
    height: 48px;
    background: rgba(255,255,255,.2);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    margin-bottom: 28px;
}

.left h1 {
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.5px;
    margin-bottom: 12px;
}

.left p {
    font-size: 14px;
    line-height: 1.7;
    opacity: .85;
}

.left-features {
    margin-top: 32px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.feat {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13.5px;
    opacity: .9;
}

.feat i { font-size: 17px; }

/* RIGHT */
.right {
    padding: 52px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.right small {
    font-size: 11px;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.right h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--ink);
    margin-top: 4px;
    margin-bottom: 24px;
    letter-spacing: -0.5px;
}

/* ERROR */
.error {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #fee2e2;
    color: #b91c1c;
    padding: 12px 14px;
    border-radius: 10px;
    margin-bottom: 16px;
    font-size: 13px;
}
.error i { font-size: 16px; flex-shrink: 0; }

/* INPUT */
.input-group { margin-bottom: 14px; }

.input-group label {
    display: block;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--ink);
    margin-bottom: 6px;
}

.input-wrap {
    position: relative;
}

.input-wrap i {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 17px;
    color: var(--muted);
}

.input-wrap input {
    width: 100%;
    padding: 11px 13px 11px 40px;
    border-radius: 10px;
    border: 1px solid var(--border);
    font-size: 13.5px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    outline: none;
    transition: .2s;
    color: var(--ink);
    background: var(--bg);
}

.input-wrap input:focus {
    border-color: var(--sky);
    background: #fff;
}

/* BUTTON */
.btn {
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 10px;
    background: var(--sky);
    color: #fff;
    font-size: 14px;
    font-weight: 600;
    font-family: 'Plus Jakarta Sans', sans-serif;
    cursor: pointer;
    margin-top: 8px;
    transition: .2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn:hover { background: var(--sky-dark); }

@media (max-width: 700px) {
    .container { grid-template-columns: 1fr; width: 92%; }
    .left { display: none; }
    .right { padding: 40px 32px; }
}

</style>
</head>
<body>

<div class="container">

    <!-- LEFT -->
    <div class="left">
        <div class="left-logo"><i class="ti ti-building-warehouse"></i></div>
        <h1>Office Inventory</h1>
        <p>Sistem inventaris modern untuk mengelola barang, transaksi, dan data pengguna secara efisien.</p>
        <div class="left-features">
            <div class="feat"><i class="ti ti-box"></i> Manajemen barang inventaris</div>
            <div class="feat"><i class="ti ti-clipboard-list"></i> Pencatatan transaksi real-time</div>
            <div class="feat"><i class="ti ti-file-analytics"></i> Laporan lengkap & terstruktur</div>
        </div>
    </div>

    <!-- RIGHT -->
    <div class="right">
        <small>Selamat datang</small>
        <h2>Masuk ke Dashboard</h2>

        <?php if ($error != ''): ?>
            <div class="error"><i class="ti ti-alert-circle"></i><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="input-group">
                <label>Username</label>
                <div class="input-wrap">
                    <i class="ti ti-user"></i>
                    <input type="text" name="username" placeholder="Masukkan username" required>
                </div>
            </div>

            <div class="input-group">
                <label>Password</label>
                <div class="input-wrap">
                    <i class="ti ti-lock"></i>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
            </div>

            <button class="btn" type="submit">
                <i class="ti ti-login"></i> Login
            </button>

        </form>
    </div>

</div>

</body>
</html>