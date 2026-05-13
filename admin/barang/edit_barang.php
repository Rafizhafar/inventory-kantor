<?php
require_once '../../auth.php';
require_once '../../koneksi.php';
require_once '../../model.php';
requireLogin('admin');

$barangobj = new Barang($conn);
$error = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: barang.php");
    exit;
}

$id     = (int) $_GET['id'];
$barang = $barangobj->satu($id);

if (!$barang) {
    header("Location: barang.php?msg=notfound");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_barang = trim($_POST['nama_barang']);
    $kategori    = trim($_POST['kategori']);
    $jumlah      = (int) $_POST['jumlah'];
    $kondisi     = $_POST['kondisi'];

    if (empty($nama_barang) || empty($kategori) || empty($kondisi)) {
        $error = "Semua field harus diisi.";
    } elseif ($jumlah < 1) {
        $error = "Jumlah barang minimal 1.";
    } else {
        if ($barangobj->edit($id, $nama_barang, $kategori, $jumlah, $kondisi)) {
            header("Location: barang.php?msg=edit");
            exit;
        } else {
            $error = "Gagal memperbarui data barang.";
        }
    }

    // Jika error, pakai nilai POST untuk repopulate form
    $barang['nama_barang'] = $nama_barang;
    $barang['kategori']    = $kategori;
    $barang['jumlah']      = $jumlah;
    $barang['kondisi']     = $kondisi;
}

$val_nama    = htmlspecialchars($barang['nama_barang']);
$val_kat     = htmlspecialchars($barang['kategori']);
$val_jml     = max(1, (int)$barang['jumlah']);
$val_kondisi = $barang['kondisi'];

$kondisi_badge = [
    'Baik'   => ['class' => 'badge-kondisi-baik',   'label' => 'Baik'],
    'Rusak'  => ['class' => 'badge-kondisi-rusak',  'label' => 'Rusak'],
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Barang | Office Inventory</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
:root { --sky: #0ea5e9; --sky-light: #e0f2fe; --sky-dark: #0284c7; --ink: #0f172a; --muted: #64748b; --border: #e2e8f0; --bg: #f8fafc; --amber: #d97706; --amber-light: #fef3c7; }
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
.logout a:hover { background: #fecaca; }

.main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
.topbar { background: #fff; height: 65px; display: flex; align-items: center; padding: 0 28px; border-bottom: 1px solid var(--border); gap: 14px; }
.topbar a.back { color: var(--muted); text-decoration: none; font-size: 20px; display: flex; transition: .2s; }
.topbar a.back:hover { color: var(--sky); }
.topbar h3 { font-size: 16px; font-weight: 600; }
.id-chip { margin-left: auto; background: var(--bg); border: 1px solid var(--border); padding: 5px 12px; border-radius: 8px; font-size: 12px; color: var(--muted); font-weight: 500; }
.id-chip strong { color: var(--ink); }

.body { padding: 24px 28px; overflow-y: auto; flex: 1; }

.form-card { background: #fff; border-radius: 14px; border: 1px solid var(--border); padding: 28px; max-width: 560px; }

.form-header { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid var(--border); }
.form-header-icon { width: 42px; height: 42px; border-radius: 12px; background: var(--amber-light); color: var(--amber); display: flex; align-items: center; justify-content: center; font-size: 20px; }
.form-header h2 { font-size: 17px; font-weight: 700; }
.form-header p { font-size: 12px; color: var(--muted); margin-top: 2px; }

.info-strip { display: flex; align-items: center; gap: 8px; padding: 11px 14px; background: var(--amber-light); border: 1px solid #fde68a; border-radius: 10px; margin-bottom: 18px; font-size: 12.5px; color: #92400e; }
.info-strip i { font-size: 16px; flex-shrink: 0; }

.error { display: flex; align-items: center; gap: 8px; background: #fee2e2; color: #b91c1c; padding: 12px 14px; border-radius: 10px; margin-bottom: 18px; font-size: 13px; border: 1px solid #fecaca; }

.field-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
.field-full { grid-column: 1 / -1; }
.field { margin-bottom: 16px; }
.field label { display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 6px; }
.req { color: #dc2626; margin-left: 2px; }

.input-wrap { position: relative; }
.input-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 17px; color: var(--muted); pointer-events: none; }
.input-wrap input,
.input-wrap select {
    width: 100%; padding: 10px 13px 10px 40px;
    border-radius: 10px; border: 1px solid var(--border);
    font-size: 13.5px; font-family: 'Plus Jakarta Sans', sans-serif;
    outline: none; transition: .2s; background: var(--bg); color: var(--ink);
    appearance: none;
}
.input-wrap input:focus,
.input-wrap select:focus { border-color: var(--sky); background: #fff; box-shadow: 0 0 0 3px rgba(14,165,233,.1); }

.badge-preview { margin-top: 6px; }
.badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.badge-kondisi-baik     { background: #dcfce7; color: #15803d; }
.badge-kondisi-sedang   { background: #fef3c7; color: #b45309; }
.badge-kondisi-rusak    { background: #fee2e2; color: #dc2626; }
.badge-status-tersedia  { background: #dcfce7; color: #16a34a; }
.badge-status-dipinjam  { background: #ede9fe; color: #7c3aed; }
.badge-status-rusak     { background: #fee2e2; color: #dc2626; }

.divider { border: none; border-top: 1px solid var(--border); margin: 4px 0 18px; }

.actions { display: flex; gap: 10px; }
.btn-submit { display: flex; align-items: center; gap: 8px; padding: 11px 22px; background: var(--amber); color: #fff; border: none; border-radius: 10px; font-size: 13.5px; font-weight: 600; font-family: 'Plus Jakarta Sans', sans-serif; cursor: pointer; transition: .2s; }
.btn-submit:hover { background: #b45309; }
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
                <a href="../users/user.php"><i class="ti ti-users"></i> Data User</a>
                <a href="barang.php" class="active"><i class="ti ti-package"></i> Data Barang</a>
                <a href="../ajuan/ajuan.php"><i class="ti ti-file-analytics"></i> Ajuan</a>
            </nav>
        </div>
        <div class="logout"><a href="../../index.php?logout=true">Logout</a></div>
    </div>

    <div class="main">
        <div class="topbar">
            <a href="barang.php" class="back"><i class="ti ti-arrow-left"></i></a>
            <h3>Edit Barang</h3>
            <div class="id-chip">ID: <strong>#<?= $id ?></strong></div>
        </div>

        <div class="body">
            <div class="form-card">

                <div class="form-header">
                    <div class="form-header-icon"><i class="ti ti-pencil"></i></div>
                    <div>
                        <h2>Form Edit Barang</h2>
                        <p>Perbarui informasi: <strong><?= $val_nama ?></strong></p>
                    </div>
                </div>

                <div class="info-strip">
                    <i class="ti ti-info-circle"></i>
                    Anda sedang mengedit data barang. Perubahan akan langsung tersimpan ke database.
                </div>

                <?php if ($error): ?>
                    <div class="error"><i class="ti ti-alert-circle"></i><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="field-grid">

                        <div class="field field-full">
                            <label>Nama Barang <span class="req">*</span></label>
                            <div class="input-wrap">
                                <i class="ti ti-tag"></i>
                                <input type="text" name="nama_barang" placeholder="Nama barang" value="<?= $val_nama ?>" required>
                            </div>
                        </div>

                        <div class="field field-full">
                            <label>Kategori <span class="req">*</span></label>
                            <div class="input-wrap">
                                <i class="ti ti-folder"></i>
                                <input type="text" name="kategori" placeholder="Kategori barang" value="<?= $val_kat ?>" required>
                            </div>
                        </div>

                        <div class="field">
                            <label>Jumlah <span class="req">*</span></label>
                            <div class="input-wrap">
                                <i class="ti ti-hash"></i>
                                <input type="number" name="jumlah" min="1" value="<?= $val_jml ?>" required>
                            </div>
                        </div>

                        <div class="field">
                            <label>Kondisi <span class="req">*</span></label>
                            <div class="input-wrap">
                                <i class="ti ti-heart-rate-monitor"></i>
                                <select name="kondisi" required>
                                    <option value="">-- Pilih Kondisi --</option>
                                    <option value="Baik"   <?= $val_kondisi === 'Baik'   ? 'selected' : '' ?>>Baik</option>
                                    <option value="Rusak"  <?= $val_kondisi === 'Rusak'  ? 'selected' : '' ?>>Rusak</option>
                                </select>
                            </div>
                            <?php if ($val_kondisi && isset($kondisi_badge[$val_kondisi])): ?>
                                <div class="badge-preview">
                                    <span class="badge <?= $kondisi_badge[$val_kondisi]['class'] ?>">
                                        <?= $kondisi_badge[$val_kondisi]['label'] ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <hr class="divider">

                    <div class="actions">
                        <button type="submit" class="btn-submit"><i class="ti ti-device-floppy"></i> Simpan Perubahan</button>
                        <a href="barang.php" class="btn-back"><i class="ti ti-x"></i> Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>