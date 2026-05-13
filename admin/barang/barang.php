<?php
require_once '../../auth.php';
require_once '../../koneksi.php';
requireLogin('admin');
require_once '../../model.php';

// HAPUS BARANG
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $barangobj = new Barang($conn);
    $barangobj->hapus($id);
    header("Location: barang.php?msg=hapus");
    exit;
}

// AMBIL DATA
$barangobj   = new Barang($conn);
$keyword     = isset($_GET['q']) ? trim($_GET['q']) : '';
$filterKondisi = isset($_GET['kondisi']) ? trim($_GET['kondisi']) : '';

if ($keyword !== '') {
    $barangs = $barangobj->cari($keyword);
} elseif ($filterKondisi !== '') {
    $barangs = $barangobj->filterKondisi($filterKondisi);
} else {
    $barangs = $barangobj->semua();
}

$totalBarang    = $barangobj->total();
$totalStok      = $barangobj->totalStok();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Barang | Office Inventory</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
:root {
    --sky: #0ea5e9; --sky-light: #e0f2fe; --sky-dark: #0284c7;
    --ink: #0f172a; --muted: #64748b; --border: #e2e8f0; --bg: #f8fafc;
    --green: #16a34a; --green-light: #dcfce7;
    --amber: #d97706; --amber-light: #fef3c7;
    --red: #dc2626; --red-light: #fee2e2;
    --violet: #7c3aed; --violet-light: #ede9fe;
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

/* ALERT */
.alert { display: flex; align-items: center; gap: 8px; padding: 12px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 18px; }
.alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.alert-success i { color: #16a34a; }

/* PAGE HEAD */
.page-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
.page-head h1 { font-size: 22px; font-weight: 700; letter-spacing: -0.5px; }
.page-head small { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; display: block; }

/* STAT CARDS */
.stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 22px; }
.stat-card { background: #fff; border: 1px solid var(--border); border-radius: 14px; padding: 16px 18px; display: flex; align-items: center; gap: 14px; }
.stat-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.stat-icon.blue   { background: var(--sky-light);    color: var(--sky); }
.stat-icon.green  { background: var(--green-light);  color: var(--green); }
.stat-icon.amber  { background: var(--amber-light);  color: var(--amber); }
.stat-icon.violet { background: var(--violet-light); color: var(--violet); }
.stat-val { font-size: 22px; font-weight: 700; line-height: 1; }
.stat-label { font-size: 12px; color: var(--muted); margin-top: 3px; }

/* TOOLBAR */
.toolbar { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
.search-wrap { position: relative; flex: 1; min-width: 200px; max-width: 320px; }
.search-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 16px; pointer-events: none; }
.search-wrap input { width: 100%; padding: 9px 12px 9px 36px; border: 1px solid var(--border); border-radius: 10px; font-size: 13.5px; outline: none; background: #fff; transition: .2s; }
.search-wrap input:focus { border-color: var(--sky); box-shadow: 0 0 0 3px rgba(14,165,233,.12); }
.filter-select { padding: 9px 14px; border: 1px solid var(--border); border-radius: 10px; font-size: 13.5px; outline: none; background: #fff; color: var(--ink); cursor: pointer; }
.filter-select:focus { border-color: var(--sky); }
.btn-add { display: flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--sky); color: #fff; border-radius: 10px; text-decoration: none; font-size: 13.5px; font-weight: 600; transition: .2s; white-space: nowrap; }
.btn-add:hover { background: var(--sky-dark); }
.btn-reset { display: flex; align-items: center; gap: 6px; padding: 9px 14px; background: #fff; color: var(--muted); border: 1px solid var(--border); border-radius: 10px; text-decoration: none; font-size: 13px; font-weight: 500; transition: .2s; }
.btn-reset:hover { border-color: var(--sky); color: var(--sky); }

/* TABLE CARD */
.table-card { background: #fff; border-radius: 14px; border: 1px solid var(--border); overflow: hidden; }
table { width: 100%; border-collapse: collapse; }
thead { background: var(--bg); }
thead th { padding: 13px 18px; text-align: left; font-size: 11.5px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid var(--border); }
tbody tr { border-bottom: 1px solid var(--border); transition: .15s; }
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: var(--bg); }
tbody td { padding: 13px 18px; font-size: 13.5px; vertical-align: middle; }

/* ITEM ICON */
.item-icon { width: 36px; height: 36px; border-radius: 10px; background: var(--sky-light); color: var(--sky); display: flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }

/* BADGES */
.badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.badge-kondisi-baik     { background: #dcfce7; color: #15803d; }
.badge-kondisi-rusak    { background: #fee2e2; color: #dc2626; }
.badge-kondisi-sedang   { background: #fef3c7; color: #b45309; }
.badge-status-tersedia  { background: #dcfce7; color: #16a34a; }
.badge-status-dipinjam  { background: #ede9fe; color: #7c3aed; }
.badge-status-rusak     { background: #fee2e2; color: #dc2626; }

/* JUMLAH */
.jumlah-chip { display: inline-flex; align-items: center; gap: 4px; font-weight: 700; font-size: 14px; color: var(--ink); }
.jumlah-chip span { font-size: 11px; font-weight: 500; color: var(--muted); }

/* ACTIONS */
.actions { display: flex; gap: 8px; }
.btn-edit { display: flex; align-items: center; gap: 5px; padding: 7px 13px; border-radius: 8px; background: var(--sky-light); color: var(--sky); text-decoration: none; font-size: 12.5px; font-weight: 600; transition: .2s; }
.btn-edit:hover { background: var(--sky); color: #fff; }
.btn-del { display: flex; align-items: center; gap: 5px; padding: 7px 13px; border-radius: 8px; background: #fee2e2; color: var(--red); text-decoration: none; font-size: 12.5px; font-weight: 600; transition: .2s; }
.btn-del:hover { background: var(--red); color: #fff; }

/* EMPTY */
.empty { text-align: center; padding: 48px; color: var(--muted); }
.empty i { font-size: 40px; display: block; margin-bottom: 10px; }

/* RESULT INFO */
.result-info { font-size: 12.5px; color: var(--muted); padding: 10px 18px 0; }
</style>
</head>
<body>

<div class="wrap">
    <!-- SIDEBAR -->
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

    <!-- MAIN -->
    <div class="main">
        <div class="topbar">
            <div>
                <small>Manajemen</small>
                <h3>Data Barang</h3>
            </div>
        </div>

        <div class="body">

            <!-- ALERT -->
            <?php if (isset($_GET['msg'])): ?>
                <?php $msgs = ['tambah'=>'Barang berhasil ditambahkan.','edit'=>'Barang berhasil diperbarui.','hapus'=>'Barang berhasil dihapus.']; ?>
                <div class="alert alert-success">
                    <i class="ti ti-circle-check"></i>
                    <?= $msgs[$_GET['msg']] ?? '' ?>
                </div>
            <?php endif; ?>

            <!-- STAT CARDS -->
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="ti ti-package"></i></div>
                    <div>
                        <div class="stat-val"><?= $totalBarang ?></div>
                        <div class="stat-label">Total Jenis Barang</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon violet"><i class="ti ti-stack-2"></i></div>
                    <div>
                        <div class="stat-val"><?= $totalStok ?></div>
                        <div class="stat-label">Total Stok Keseluruhan</div>
                    </div>
                </div>
            </div>

            <!-- PAGE HEAD + TOOLBAR -->
            <div class="page-head">
                <div>
                    <small>Overview</small>
                    <h1>Daftar Barang</h1>
                </div>
                <a href="tambah_barang.php" class="btn-add"><i class="ti ti-plus"></i> Tambah Barang</a>
            </div>

            <form method="GET" action="barang.php">
                <div class="toolbar">
                    <div class="search-wrap">
                        <i class="ti ti-search"></i>
                        <input type="text" name="q" placeholder="Cari nama atau kategori..." value="<?= htmlspecialchars($keyword) ?>">
                    </div>
                    <select name="kondisi" class="filter-select" onchange="this.form.submit()">
                        <option value="">Semua Kondisi</option>
                        <option value="Baik"  <?= $filterKondisi === 'Baik'  ? 'selected' : '' ?>>Baik</option>
                        <option value="Rusak" <?= $filterKondisi === 'Rusak' ? 'selected' : '' ?>>Rusak</option>
                    </select>
                    <?php if ($keyword || $filterKondisi): ?>
                        <a href="barang.php" class="btn-reset"><i class="ti ti-x"></i> Reset</a>
                    <?php endif; ?>
                    <button type="submit" style="display:none"></button>
                </div>
            </form>

            <!-- TABLE -->
            <div class="table-card">
                <?php if ($keyword || $filterKondisi): ?>
                    <div class="result-info">Menampilkan <?= count($barangs) ?> hasil</div>
                <?php endif; ?>
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Jumlah</th>
                            <th>Kondisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($barangs) > 0): ?>
                        <?php $no = 1; foreach ($barangs as $b): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px">
                                    <div class="item-icon"><i class="ti ti-package"></i></div>
                                    <span style="font-weight:600"><?= htmlspecialchars($b['nama_barang']) ?></span>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($b['kategori']) ?></td>
                            <td>
                                <div class="jumlah-chip">
                                    <?= (int)$b['jumlah'] ?> <span>unit</span>
                                </div>
                            </td>
                            <td>
                                <?php
                                    $kondisiKey = strtolower($b['kondisi']);
                                    $kondisiClass = match(true) {
                                        str_contains($kondisiKey, 'baik')   => 'badge-kondisi-baik',
                                        str_contains($kondisiKey, 'rusak')  => 'badge-kondisi-rusak'
                                    };
                                ?>
                                <span class="badge <?= $kondisiClass ?>"><?= htmlspecialchars($b['kondisi']) ?></span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit_barang.php?id=<?= $b['id_barang'] ?>" class="btn-edit">
                                        <i class="ti ti-pencil"></i> Edit
                                    </a>
                                    <a href="barang.php?hapus=<?= $b['id_barang'] ?>" class="btn-del"
                                       onclick="return confirm('Hapus barang \'<?= htmlspecialchars(addslashes($b['nama_barang'])) ?>\'?')">
                                        <i class="ti ti-trash"></i> Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty">
                                    <i class="ti ti-package-off"></i>
                                    <?= $keyword || $filterKondisi ? 'Tidak ada barang yang cocok dengan filter.' : 'Belum ada data barang.' ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

</body>
</html>