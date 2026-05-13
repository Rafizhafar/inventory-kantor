<?php
require_once '../../auth.php';
require_once '../../koneksi.php';
requireLogin('admin');
require_once '../../model.php';

// HAPUS USER
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $userobj = new User($conn);
    $userobj->hapus($id);
    header("Location: user.php?msg=hapus");
    exit;
}

// AMBIL SEMUA USER
$userobj = new User($conn);
$users = $userobj->semua();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data User | Office Inventory</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
:root {
    --sky: #0ea5e9; --sky-light: #e0f2fe; --sky-dark: #0284c7;
    --ink: #0f172a; --muted: #64748b; --border: #e2e8f0; --bg: #f8fafc;
}
body { background: var(--bg); color: var(--ink); }
.wrap { display: flex; height: 100vh; }

/* SIDEBAR */
.side { width: 230px; background: #fff; border-right: 1px solid var(--border); display: flex; flex-direction: column; justify-content: space-between; padding: 20px 16px; flex-shrink: 0; }
.logo { font-size: 18px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px; }
.logo span { color: var(--sky); }
.nav { display: flex; flex-direction: column; gap: 4px; }
.nav a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; text-decoration: none; color: var(--muted); font-size: 13.5px; font-weight: 500; transition: .2s; }
.nav a i { font-size: 17px; }
.nav a:hover { background: var(--sky-light); color: var(--sky); }
.nav a.active { background: var(--sky); color: #fff; }
.logout a { display: block; text-align: center; padding: 11px; border-radius: 10px; background: #fee2e2; color: #dc2626; text-decoration: none; font-size: 13.5px; font-weight: 600; }
.logout a:hover { background: #fecaca; }

/* MAIN */
.main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
.topbar { background: #fff; height: 65px; display: flex; align-items: center; justify-content: space-between; padding: 0 28px; border-bottom: 1px solid var(--border); }
.topbar small { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
.topbar h3 { font-size: 16px; font-weight: 600; }

.body { padding: 24px 28px; overflow-y: auto; flex: 1; }
.page-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
.page-head h1 { font-size: 22px; font-weight: 700; letter-spacing: -0.5px; }
.page-head small { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; display: block; }

/* ALERT */
.alert { display: flex; align-items: center; gap: 8px; padding: 12px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 18px; }
.alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.alert-success i { color: #16a34a; }

/* TOMBOL TAMBAH */
.btn-add { display: flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--sky); color: #fff; border-radius: 10px; text-decoration: none; font-size: 13.5px; font-weight: 600; transition: .2s; }
.btn-add:hover { background: var(--sky-dark); }

/* TABLE CARD */
.table-card { background: #fff; border-radius: 14px; border: 1px solid var(--border); overflow: hidden; }
table { width: 100%; border-collapse: collapse; }
thead { background: var(--bg); }
thead th { padding: 13px 18px; text-align: left; font-size: 11.5px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid var(--border); }
tbody tr { border-bottom: 1px solid var(--border); transition: .15s; }
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: var(--bg); }
tbody td { padding: 13px 18px; font-size: 13.5px; }

.avatar { width: 34px; height: 34px; border-radius: 10px; background: var(--sky-light); color: var(--sky); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; }

.badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.badge-admin { background: #ede9fe; color: #7c3aed; }
.badge-staff { background: #dcfce7; color: #16a34a; }

.actions { display: flex; gap: 8px; }
.btn-edit { display: flex; align-items: center; gap: 5px; padding: 7px 13px; border-radius: 8px; background: var(--sky-light); color: var(--sky); text-decoration: none; font-size: 12.5px; font-weight: 600; transition: .2s; }
.btn-edit:hover { background: var(--sky); color: #fff; }
.btn-del { display: flex; align-items: center; gap: 5px; padding: 7px 13px; border-radius: 8px; background: #fee2e2; color: #dc2626; text-decoration: none; font-size: 12.5px; font-weight: 600; transition: .2s; }
.btn-del:hover { background: #dc2626; color: #fff; }

.empty { text-align: center; padding: 48px; color: var(--muted); }
.empty i { font-size: 40px; display: block; margin-bottom: 10px; }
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
            <div>
                <small>Manajemen</small>
                <h3>Data User</h3>
            </div>
        </div>

        <div class="body">

            <?php if (isset($_GET['msg'])): ?>
                <?php $msgs = ['tambah'=>'User berhasil ditambahkan.','edit'=>'User berhasil diperbarui.','hapus'=>'User berhasil dihapus.']; ?>
                <div class="alert alert-success">
                    <i class="ti ti-circle-check"></i>
                    <?= $msgs[$_GET['msg']] ?? '' ?>
                </div>
            <?php endif; ?>

            <div class="page-head">
                <div>
                    <small>Overview</small>
                    <h1>Daftar User</h1>
                </div>
                <a href="tambah_user.php" class="btn-add"><i class="ti ti-plus"></i> Tambah User</a>
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>User</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php $no = 1; foreach ($users as $u): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px">
                                    <div class="avatar"><?= strtoupper(substr($u['nama'], 0, 1)) ?></div>
                                    <span><?= htmlspecialchars($u['nama']) ?></span>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a href="edit_user.php?id=<?= $u['id_user'] ?>" class="btn-edit"><i class="ti ti-pencil"></i> Edit</a>
                                    <a href="user.php?hapus=<?= $u['id_user'] ?>" class="btn-del" onclick="return confirm('Hapus user ini?')"><i class="ti ti-trash"></i> Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5"><div class="empty"><i class="ti ti-users-off"></i>Belum ada data user.</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

</body>
</html>