<?php
require_once '../../auth.php';
require_once '../../koneksi.php';
require_once '../../model.php';
requireLogin('admin');

$id = (int) ($_GET['id'] ?? 0);
$user_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id"));

if (!$user_data) {
    header("Location: user.php");
    exit;
}

$user_obj = new User($conn);

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama     = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role     = $_POST['role'];

    // cek username duplikat (kecuali milik sendiri)
    if ($user_obj->usernameAda($username, $id)) {
        $error = "Username sudah digunakan user lain.";
    } else {
        if ($user_obj->edit($id, $nama, $username, $password, $role)) {
            header("Location: user.php?msg=edit");
            exit;
        } else {
            $error = "Gagal mengedit user.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit User | Office Inventory</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
:root { --sky: #0ea5e9; --sky-light: #e0f2fe; --sky-dark: #0284c7; --ink: #0f172a; --muted: #64748b; --border: #e2e8f0; --bg: #f8fafc; }
body { background: var(--bg); color: var(--ink); }
.wrap { display: flex; height: 100vh; }

.side { width: 230px; background: #fff; border-right: 1px solid var(--border); display: flex; flex-direction: column; justify-content: space-between; padding: 20px 16px; flex-shrink: 0; }
.logo { font-size: 18px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px; }
.logo span { color: var(--sky); }
.nav { display: flex; flex-direction: column; gap: 4px; }
.nav a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; text-decoration: none; color: var(--muted); font-size: 13.5px; font-weight: 500; transition: .2s; }
.nav a i { font-size: 17px; }
.nav a:hover { background: var(--sky-light); color: var(--sky); }
.nav a.active { background: var(--sky); color: #fff; }
.logout a { display: block; text-align: center; padding: 11px; border-radius: 10px; background: #fee2e2; color: #dc2626; text-decoration: none; font-size: 13.5px; font-weight: 600; }

.main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
.topbar { background: #fff; height: 65px; display: flex; align-items: center; padding: 0 28px; border-bottom: 1px solid var(--border); gap: 14px; }
.topbar a { color: var(--muted); text-decoration: none; font-size: 20px; display: flex; }
.topbar a:hover { color: var(--sky); }
.topbar h3 { font-size: 16px; font-weight: 600; }

.body { padding: 24px 28px; overflow-y: auto; flex: 1; }

.form-card { background: #fff; border-radius: 14px; border: 1px solid var(--border); padding: 28px; max-width: 520px; }
.form-card h2 { font-size: 17px; font-weight: 700; margin-bottom: 4px; }
.form-card p { font-size: 13px; color: var(--muted); margin-bottom: 20px; }

.error { display: flex; align-items: center; gap: 8px; background: #fee2e2; color: #b91c1c; padding: 12px 14px; border-radius: 10px; margin-bottom: 16px; font-size: 13px; }

.field { margin-bottom: 16px; }
.field label { display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 6px; }
.field .hint { font-size: 11.5px; color: var(--muted); margin-top: 5px; }

.input-wrap { position: relative; }
.input-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 17px; color: var(--muted); pointer-events: none; }
.input-wrap input, .input-wrap select {
    width: 100%; padding: 11px 13px 11px 40px;
    border-radius: 10px; border: 1px solid var(--border);
    font-size: 13.5px; font-family: 'Plus Jakarta Sans', sans-serif;
    outline: none; transition: .2s; background: var(--bg); color: var(--ink);
}
.input-wrap input:focus, .input-wrap select:focus { border-color: var(--sky); background: #fff; }

.actions { display: flex; gap: 10px; margin-top: 8px; }
.btn-submit { display: flex; align-items: center; gap: 8px; padding: 11px 22px; background: var(--sky); color: #fff; border: none; border-radius: 10px; font-size: 13.5px; font-weight: 600; font-family: 'Plus Jakarta Sans', sans-serif; cursor: pointer; transition: .2s; }
.btn-submit:hover { background: var(--sky-dark); }
.btn-back { display: flex; align-items: center; gap: 8px; padding: 11px 22px; background: var(--bg); color: var(--muted); border: 1px solid var(--border); border-radius: 10px; text-decoration: none; font-size: 13.5px; font-weight: 600; transition: .2s; }
.btn-back:hover { border-color: var(--sky); color: var(--sky); }
</style>
</head>
<body>

<div class="wrap">
    <div class="side">
        <div>
            <div class="logo">Office <span>Inventory</span></div>
            <nav class="nav">
                <a href="../dashboard_admin.php"><i class="ti ti-layout-dashboard"></i> Dashboard</a>
                <a href="user.php" class="active"><i class="ti ti-users"></i> Data User</a>
                <a href="../barang/barang.php"><i class="ti ti-package"></i> Data Barang</a>
                <a href="../ajuan/ajuan.php"><i class="ti ti-file-analytics"></i> Ajuan</a>
            </nav>
        </div>
        <div class="logout"><a href="../../index.php?logout=true">Logout</a></div>
    </div>

    <div class="main">
        <div class="topbar">
            <a href="user.php"><i class="ti ti-arrow-left"></i></a>
            <h3>Edit User</h3>
        </div>

        <div class="body">
            <div class="form-card">
                <h2>Form Edit User</h2>
                <p>Kosongkan password jika tidak ingin mengubahnya.</p>

                <?php if ($error): ?>
                    <div class="error"><i class="ti ti-alert-circle"></i><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="field">
                        <label>Nama Lengkap</label>
                        <div class="input-wrap">
                            <i class="ti ti-user"></i>
                            <input type="text" name="nama" value="<?= htmlspecialchars($user_data['nama']) ?>" required>
                        </div>
                    </div>
                    <div class="field">
                        <label>Username</label>
                        <div class="input-wrap">
                            <i class="ti ti-at"></i>
                            <input type="text" name="username" value="<?= htmlspecialchars($user_data['username']) ?>" required>
                        </div>
                    </div>
                    <div class="field">
                        <label>Password Baru</label>
                        <div class="input-wrap">
                            <i class="ti ti-lock"></i>
                            <input type="password" name="password" placeholder="Kosongkan jika tidak diubah">
                        </div>
                        <div class="hint">Biarkan kosong jika tidak ingin mengganti password.</div>
                    </div>
                    <div class="field">
                        <label>Role</label>
                        <div class="input-wrap">
                            <i class="ti ti-shield"></i>
                            <select name="role">
                                <option value="staff" <?= $user_data['role']=='staff'?'selected':'' ?>>Staff</option>
                                <option value="admin" <?= $user_data['role']=='admin'?'selected':'' ?>>Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="actions">
                        <button type="submit" class="btn-submit"><i class="ti ti-device-floppy"></i> Simpan</button>
                        <a href="user.php" class="btn-back"><i class="ti ti-x"></i> Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>