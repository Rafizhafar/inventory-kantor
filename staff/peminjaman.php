<?php
require_once '../auth.php';
requireLogin('staff');

require_once '../koneksi.php';
require_once '../model.php';

$error   = '';
$success = '';

$barangobj = new Barang($conn);

// PROSES FORM PEMINJAMAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_barang   = (int) $_POST['id_barang'];
    $jumlah_pinjam = (int) $_POST['jumlah_pinjam'];
    $tgl_kembali = trim($_POST['tgl_kembali']);
    $keterangan  = trim($_POST['keterangan'] ?? '');

    $barang = $barangobj->satu($id_barang);

    if (!$barang) {
        $error = "Barang tidak ditemukan.";
    } elseif ($barang['kondisi'] !== 'Baik') {
        $error = "Barang tidak dalam kondisi baik untuk dipinjam.";
    } elseif ($jumlah_pinjam < 1 || $jumlah_pinjam > $barang['jumlah']) {
        $error = "Jumlah pinjam tidak valid. Stok tersedia: " . $barang['jumlah'] . " unit.";
    } elseif (empty($tgl_kembali)) {
        $error = "Tanggal kembali harus diisi.";
    } elseif ($tgl_kembali <= date('Y-m-d')) {
        $error = "Tanggal kembali harus lebih dari hari ini.";
    } else {
        $peminjamanobj = new Peminjaman($conn);
        $id_user = $_SESSION['user_id'];

        if ($peminjamanobj->tambah($id_user, $id_barang, $jumlah_pinjam, $tgl_kembali, $keterangan)) {
            header("Location: peminjaman.php?msg=berhasil");
            exit;
        } else {
            $error = "Gagal menyimpan peminjaman. Silakan coba lagi.";
        }
    }
}

// AMBIL SEMUA BARANG TERSEDIA (kondisi Baik)
$semua_barang = $barangobj->semua();
$barang_tersedia = array_filter($semua_barang, fn($b) => $b['kondisi'] === 'Baik');

// Filter pencarian
$keyword = trim($_GET['q'] ?? '');
if ($keyword !== '') {
    $barang_tersedia = array_filter($barang_tersedia, function($b) use ($keyword) {
        return stripos($b['nama_barang'], $keyword) !== false
            || stripos($b['kategori'], $keyword) !== false;
    });
}
$barang_tersedia = array_values($barang_tersedia);

// Barang yang dipilih (dari GET untuk pre-fill form)
$pilih_id = isset($_GET['pinjam']) ? (int)$_GET['pinjam'] : 0;
$barang_dipilih = $pilih_id ? $barangobj->satu($pilih_id) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Peminjaman Barang | Office Inventory</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
:root {
    --green: #10b981; --green-light: #dcfce7; --green-dark: #059669;
    --ink: #0f172a; --muted: #64748b; --border: #e2e8f0; --bg: #f8fafc;
    --sky: #0ea5e9; --sky-light: #e0f2fe;
    --amber: #d97706; --amber-light: #fef3c7;
    --red: #dc2626; --red-light: #fee2e2;
}
body { background: var(--bg); color: var(--ink); }
.wrap { display: flex; height: 100vh; }

/* SIDEBAR */
.side { width: 230px; background: #fff; border-right: 1px solid var(--border); display: flex; flex-direction: column; justify-content: space-between; padding: 20px 16px; flex-shrink: 0; }
.logo { font-size: 18px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px; }
.logo span { color: var(--green); }
.nav { display: flex; flex-direction: column; gap: 4px; }
.nav a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; text-decoration: none; color: var(--muted); font-size: 13.5px; font-weight: 500; transition: .2s; }
.nav a i { font-size: 17px; }
.nav a:hover { background: var(--green-light); color: var(--green); }
.nav a.active { background: var(--green); color: #fff; }
.logout a { display: block; text-align: center; padding: 11px; border-radius: 10px; background: #fee2e2; color: #dc2626; text-decoration: none; font-size: 13.5px; font-weight: 600; transition: .2s; }
.logout a:hover { background: #fecaca; }

/* MAIN */
.main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
.topbar { background: #fff; height: 65px; display: flex; align-items: center; justify-content: space-between; padding: 0 28px; border-bottom: 1px solid var(--border); }
.topbar small { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
.topbar h3 { font-size: 16px; font-weight: 600; }
.topbar-badge { background: var(--green-light); color: #059669; padding: 6px 14px; border-radius: 20px; font-size: 12.5px; font-weight: 600; }

/* BODY LAYOUT */
.body { padding: 24px 28px; overflow-y: auto; flex: 1; }
.body-grid { display: grid; grid-template-columns: 1fr 340px; gap: 22px; align-items: start; }

/* PAGE HEAD */
.page-head { margin-bottom: 18px; }
.page-head small { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; display: block; }
.page-head h1 { font-size: 22px; font-weight: 700; letter-spacing: -0.5px; }

/* ALERT */
.alert { display: flex; align-items: center; gap: 8px; padding: 12px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 16px; }
.alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.alert-error   { background: var(--red-light); color: #b91c1c; border: 1px solid #fecaca; }
.alert i { flex-shrink: 0; }

/* SEARCH */
.search-wrap { position: relative; margin-bottom: 14px; }
.search-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 16px; pointer-events: none; }
.search-wrap input { width: 100%; padding: 10px 12px 10px 38px; border: 1px solid var(--border); border-radius: 10px; font-size: 13.5px; font-family: 'Plus Jakarta Sans', sans-serif; outline: none; background: #fff; transition: .2s; }
.search-wrap input:focus { border-color: var(--green); box-shadow: 0 0 0 3px rgba(16,185,129,.1); }

/* BARANG GRID */
.barang-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }

.barang-card {
    background: #fff;
    border: 1.5px solid var(--border);
    border-radius: 14px;
    padding: 16px;
    text-decoration: none;
    color: var(--ink);
    transition: .2s;
    display: block;
    position: relative;
    overflow: hidden;
}
.barang-card:hover { border-color: var(--green); box-shadow: 0 4px 16px rgba(16,185,129,.1); transform: translateY(-2px); }
.barang-card.selected { border-color: var(--green); background: #f0fdf4; box-shadow: 0 0 0 3px rgba(16,185,129,.15); }

.barang-card-icon { width: 38px; height: 38px; border-radius: 10px; background: var(--green-light); color: var(--green); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-bottom: 10px; }
.barang-card.selected .barang-card-icon { background: var(--green); color: #fff; }

.barang-card-name { font-size: 13.5px; font-weight: 700; line-height: 1.3; margin-bottom: 4px; }
.barang-card-kat  { font-size: 11.5px; color: var(--muted); margin-bottom: 10px; }

.barang-card-footer { display: flex; align-items: center; justify-content: space-between; }
.stok-chip { font-size: 12px; font-weight: 600; color: var(--green-dark); background: var(--green-light); padding: 3px 10px; border-radius: 20px; }
.kondisi-chip { font-size: 11px; font-weight: 600; color: var(--muted); }

/* Selected checkmark */
.check-mark { position: absolute; top: 10px; right: 10px; width: 22px; height: 22px; background: var(--green); border-radius: 50%; display: none; align-items: center; justify-content: center; color: #fff; font-size: 13px; }
.barang-card.selected .check-mark { display: flex; }

/* Empty state */
.empty { text-align: center; padding: 40px; color: var(--muted); grid-column: 1/-1; }
.empty i { font-size: 36px; display: block; margin-bottom: 8px; }
.empty p { font-size: 13px; }

/* FORM PANEL */
.form-panel { background: #fff; border: 1px solid var(--border); border-radius: 14px; position: sticky; top: 0; }

.form-panel-head { padding: 18px 20px 14px; border-bottom: 1px solid var(--border); }
.form-panel-head h2 { font-size: 15px; font-weight: 700; }
.form-panel-head p  { font-size: 12px; color: var(--muted); margin-top: 2px; }

.form-panel-body { padding: 18px 20px; }

/* Barang terpilih preview */
.selected-preview {
    display: flex; align-items: center; gap: 10px;
    background: var(--green-light); border: 1px solid #a7f3d0;
    border-radius: 10px; padding: 12px 14px; margin-bottom: 16px;
}
.selected-preview-icon { width: 34px; height: 34px; border-radius: 9px; background: var(--green); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
.selected-preview-name { font-size: 13px; font-weight: 700; }
.selected-preview-sub  { font-size: 11.5px; color: var(--green-dark); }

/* Placeholder kosong */
.no-selection { text-align: center; padding: 20px 16px; color: var(--muted); background: var(--bg); border-radius: 10px; margin-bottom: 16px; font-size: 13px; border: 1.5px dashed var(--border); }
.no-selection i { font-size: 28px; display: block; margin-bottom: 6px; opacity: .5; }

.field { margin-bottom: 14px; }
.field label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 5px; color: var(--ink); }
.req { color: var(--red); margin-left: 2px; }

.input-wrap { position: relative; }
.input-wrap i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); font-size: 16px; color: var(--muted); pointer-events: none; }
.input-wrap input,
.input-wrap select,
.input-wrap textarea {
    width: 100%; padding: 9px 12px 9px 36px;
    border-radius: 9px; border: 1px solid var(--border);
    font-size: 13px; font-family: 'Plus Jakarta Sans', sans-serif;
    outline: none; transition: .2s; background: var(--bg); color: var(--ink);
    appearance: none;
}
.input-wrap textarea { padding: 9px 12px 9px 36px; resize: none; height: 72px; }
.input-wrap input:focus,
.input-wrap select:focus,
.input-wrap textarea:focus { border-color: var(--green); background: #fff; box-shadow: 0 0 0 3px rgba(16,185,129,.1); }

/* Hidden field tanpa icon */
.input-wrap.no-icon input,
.input-wrap.no-icon select { padding-left: 12px; }

.stok-info { font-size: 11.5px; color: var(--muted); margin-top: 4px; }
.stok-info strong { color: var(--green-dark); }

.btn-pinjam { width: 100%; padding: 12px; background: var(--green); color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 700; font-family: 'Plus Jakarta Sans', sans-serif; cursor: pointer; transition: .2s; display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 4px; }
.btn-pinjam:hover { background: var(--green-dark); }
.btn-pinjam:disabled { background: var(--border); color: var(--muted); cursor: not-allowed; }

.divider { border: none; border-top: 1px solid var(--border); margin: 14px 0; }

/* Result info */
.result-info { font-size: 12px; color: var(--muted); margin-bottom: 10px; }
</style>
</head>
<body>

<div class="wrap">

    <!-- SIDEBAR -->
    <div class="side">
        <div>
            <div class="logo">Office <span>Inventory</span></div>
            <nav class="nav">
                <a href="../staff/dashboard_staff.php"><i class="ti ti-layout-dashboard"></i> Dashboard</a>
                <a href="peminjaman.php" class="active"><i class="ti ti-clipboard-list"></i> Peminjaman</a>
                <a href="../staff/riwayatsaya.php"><i class="ti ti-history"></i> Riwayat Saya</a>
            </nav>
        </div>
        <div class="logout"><a href="../index.php?logout=true">Logout</a></div>
    </div>

    <!-- MAIN -->
    <div class="main">
        <div class="topbar">
            <div>
                <small>Staff Menu</small>
                <h3>Peminjaman Barang</h3>
            </div>
            <span class="topbar-badge">Staff</span>
        </div>

        <div class="body">

            <!-- ALERT -->
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'berhasil'): ?>
                <div class="alert alert-success">
                    <i class="ti ti-circle-check"></i> Peminjaman berhasil diajukan. Menunggu persetujuan admin.
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="body-grid">

                <!-- KIRI: DAFTAR BARANG -->
                <div>
                    <div class="page-head">
                        <small>Pilih barang</small>
                        <h1>Barang Kondisi Baik</h1>
                    </div>

                    <!-- Search -->
                    <form method="GET" action="peminjaman.php">
                        <?php if ($pilih_id): ?>
                            <input type="hidden" name="pinjam" value="<?= $pilih_id ?>">
                        <?php endif; ?>
                        <div class="search-wrap">
                            <i class="ti ti-search"></i>
                            <input type="text" name="q" placeholder="Cari nama atau kategori..." value="<?= htmlspecialchars($keyword) ?>">
                        </div>
                    </form>

                    <?php if ($keyword): ?>
                        <p class="result-info"><?= count($barang_tersedia) ?> barang ditemukan untuk "<strong><?= htmlspecialchars($keyword) ?></strong>"</p>
                    <?php endif; ?>

                    <div class="barang-grid">
                        <?php if (count($barang_tersedia) > 0): ?>
                            <?php foreach ($barang_tersedia as $b): ?>
                                <?php $is_selected = ($pilih_id === (int)$b['id_barang']); ?>
                                <a href="peminjaman.php?pinjam=<?= $b['id_barang'] ?><?= $keyword ? '&q='.urlencode($keyword) : '' ?>"
                                   class="barang-card <?= $is_selected ? 'selected' : '' ?>">
                                    <div class="check-mark"><i class="ti ti-check"></i></div>
                                    <div class="barang-card-icon"><i class="ti ti-package"></i></div>
                                    <div class="barang-card-name"><?= htmlspecialchars($b['nama_barang']) ?></div>
                                    <div class="barang-card-kat"><i class="ti ti-folder" style="font-size:11px;margin-right:3px"></i><?= htmlspecialchars($b['kategori']) ?></div>
                                    <div class="barang-card-footer">
                                        <span class="stok-chip"><i class="ti ti-stack-2" style="font-size:11px"></i> <?= (int)$b['jumlah'] ?> unit</span>
                                        <span class="kondisi-chip"><?= htmlspecialchars($b['kondisi']) ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty">
                                <i class="ti ti-package-off"></i>
                                <p><?= $keyword ? 'Tidak ada barang cocok.' : 'Belum ada barang tersedia.' ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- KANAN: FORM PEMINJAMAN -->
                <div class="form-panel">
                    <div class="form-panel-head">
                        <h2><i class="ti ti-clipboard-plus" style="margin-right:6px;color:var(--green)"></i>Form Peminjaman</h2>
                        <p>Klik kartu barang lalu isi form</p>
                    </div>

                    <div class="form-panel-body">

                        <?php if ($barang_dipilih): ?>
                            <!-- Preview barang dipilih -->
                            <div class="selected-preview">
                                <div class="selected-preview-icon"><i class="ti ti-package"></i></div>
                                <div>
                                    <div class="selected-preview-name"><?= htmlspecialchars($barang_dipilih['nama_barang']) ?></div>
                                    <div class="selected-preview-sub"><?= htmlspecialchars($barang_dipilih['kategori']) ?> · Stok: <?= (int)$barang_dipilih['jumlah'] ?> unit</div>
                                </div>
                            </div>

                            <form method="POST" action="peminjaman.php<?= $keyword ? '?q='.urlencode($keyword) : '' ?>">
                                <input type="hidden" name="id_barang" value="<?= $barang_dipilih['id_barang'] ?>">

                                <div class="field">
                                    <label>Jumlah Pinjam <span class="req">*</span></label>
                                    <div class="input-wrap">
                                        <i class="ti ti-hash"></i>
                                        <input type="number" name="jumlah_pinjam" min="1" max="<?= (int)$barang_dipilih['jumlah'] ?>"
                                               value="<?= (int)($_POST['jumlah_pinjam'] ?? 1) ?>" required>
                                    </div>
                                    <div class="stok-info">Stok tersedia: <strong><?= (int)$barang_dipilih['jumlah'] ?> unit</strong></div>
                                </div>

                                <div class="field">
                                    <label>Tanggal Kembali <span class="req">*</span></label>
                                    <div class="input-wrap">
                                        <i class="ti ti-calendar-due"></i>
                                        <input type="date" name="tgl_kembali"
                                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                               value="<?= htmlspecialchars($_POST['tgl_kembali'] ?? '') ?>" required>
                                    </div>
                                </div>

                                <div class="field">
                                    <label>Keterangan <span style="color:var(--muted);font-weight:400">(opsional)</span></label>
                                    <div class="input-wrap">
                                        <i class="ti ti-notes" style="top:14px;transform:none"></i>
                                        <textarea name="keterangan" placeholder="Keperluan peminjaman..."><?= htmlspecialchars($_POST['keterangan'] ?? '') ?></textarea>
                                    </div>
                                </div>

                                <hr class="divider">

                                <button type="submit" class="btn-pinjam">
                                    <i class="ti ti-send"></i> Ajukan Peminjaman
                                </button>
                            </form>

                        <?php else: ?>
                            <div class="no-selection">
                                <i class="ti ti-hand-click"></i>
                                Pilih barang dari daftar di sebelah kiri untuk mulai mengisi form peminjaman.
                            </div>

                            <hr class="divider">

                            <button class="btn-pinjam" disabled>
                                <i class="ti ti-send"></i> Ajukan Peminjaman
                            </button>
                        <?php endif; ?>

                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

</body>
</html>