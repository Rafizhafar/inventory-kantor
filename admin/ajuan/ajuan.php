<?php

require_once '../../auth.php';
require_once '../../koneksi.php';
require_once '../../model.php';

requireLogin('admin');

$dashboard    = new Dashboard($conn);
$nama_singkat = $dashboard->namaSingkat();

$ajuan = new AjuanAdmin($conn);

// Filter & search dari GET
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'semua';
$search        = isset($_GET['cari'])   ? trim($_GET['cari']) : '';

// Ambil data peminjaman
$peminjaman = $ajuan->getPeminjaman($filter_status, $search);

// Handle aksi update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'], $_POST['id'])) {
    $aksi = $_POST['aksi'];
    $id   = (int) $_POST['id'];
    if ($ajuan->updateStatus($id, $aksi)) {
        header('Location: ajuan.php');
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ajuan Peminjaman – Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }

:root {
    --sky: #0ea5e9;
    --sky-light: #e0f2fe;
    --ink: #0f172a;
    --muted: #64748b;
    --border: #e2e8f0;
    --bg: #f8fafc;
}

body { background: var(--bg); color: var(--ink); }

/* LAYOUT */
.wrap { display: flex; height: 100vh; }

/* SIDEBAR */
.side {
    width: 230px;
    background: #fff;
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 20px 16px;
    flex-shrink: 0;
}

.logo { font-size: 18px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px; }
.logo span { color: var(--sky); }

.nav { display: flex; flex-direction: column; gap: 4px; }
.nav a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 10px;
    text-decoration: none;
    color: var(--muted);
    font-size: 13.5px;
    font-weight: 500;
    transition: .2s;
}
.nav a i { font-size: 17px; }
.nav a:hover { background: var(--sky-light); color: var(--sky); }
.nav a.active { background: var(--sky); color: #fff; }

.logout a {
    display: block;
    text-align: center;
    padding: 11px;
    border-radius: 10px;
    background: #fee2e2;
    color: #dc2626;
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 600;
    transition: .2s;
}
.logout a:hover { background: #fecaca; }

/* MAIN */
.main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }

/* TOPBAR */
.topbar {
    background: #fff;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 28px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
}
.topbar small { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
.topbar h3 { font-size: 16px; font-weight: 600; }
.badge {
    background: var(--sky-light);
    color: var(--sky);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
}

/* BODY */
.body { padding: 24px 28px; overflow-y: auto; flex: 1; }

.page-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 20px;
}
.page-header small { font-size: 11px; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); }
.page-header h1 { font-size: 26px; font-weight: 700; margin-top: 4px; letter-spacing: -0.5px; }

/* FILTER TABS */
.filter-row {
    display: flex;
    gap: 8px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.filter-btn {
    padding: 7px 16px;
    border-radius: 8px;
    border: 1px solid var(--border);
    background: #fff;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--muted);
    cursor: pointer;
    text-decoration: none;
    transition: .2s;
    display: inline-block;
}
.filter-btn:hover, .filter-btn.active { background: var(--sky); border-color: var(--sky); color: #fff; }

/* SEARCH */
.search-wrap {
    position: relative;
    width: 240px;
    display: block;
}
.search-wrap i {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--muted);
    font-size: 16px;
    pointer-events: none;
}
.search-wrap input {
    width: 100%;
    padding: 8px 10px 8px 34px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 13px;
    background: #fff;
    outline: none;
    transition: .2s;
}
.search-wrap input:focus { border-color: var(--sky); }

/* TABLE CARD */
.table-card {
    background: #fff;
    border-radius: 14px;
    border: 1px solid var(--border);
    overflow: hidden;
}

table { width: 100%; border-collapse: collapse; }
thead tr { background: #f8fafc; }
thead th {
    text-align: left;
    padding: 13px 16px;
    font-size: 11.5px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .5px;
    border-bottom: 1px solid var(--border);
    white-space: nowrap;
}
tbody tr { transition: background .15s; }
tbody tr:hover { background: #f8fafc; }
tbody td {
    padding: 13px 16px;
    font-size: 13.5px;
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}
tbody tr:last-child td { border-bottom: none; }

/* USER CHIP */
.user-chip {
    display: flex;
    align-items: center;
    gap: 8px;
}
.avatar {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    background: var(--sky-light);
    color: var(--sky);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    flex-shrink: 0;
}
.user-chip span { font-weight: 600; font-size: 13px; }

/* BADGE STATUS */
.badge-status {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

/* ACTION BUTTONS */
.action-group { display: flex; gap: 6px; flex-wrap: wrap; }

.btn {
    padding: 6px 12px;
    border-radius: 7px;
    border: none;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: .2s;
    text-decoration: none;
}
.btn-approve { background: #dcfce7; color: #16a34a; }
.btn-approve:hover { background: #bbf7d0; }
.btn-reject  { background: #fee2e2; color: #dc2626; }
.btn-reject:hover  { background: #fecaca; }
.btn-return  { background: var(--sky-light); color: #0284c7; }
.btn-return:hover  { background: #bae6fd; }

/* EMPTY */
.empty {
    text-align: center;
    padding: 56px 20px;
    color: var(--muted);
}
.empty i { font-size: 48px; opacity: .25; display: block; margin-bottom: 10px; }
.empty p { font-size: 14px; }

/* DETAIL TOOLTIP */
.keterangan-cell {
    max-width: 160px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: var(--muted);
    font-size: 13px;
}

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
                <a href="../barang/barang.php"><i class="ti ti-package"></i> Data Barang</a>
                <a href="ajuan.php" class="active"><i class="ti ti-file-analytics"></i> Ajuan</a>
            </nav>
        </div>
        <div class="logout"><a href="../../index.php?logout=true">Logout</a></div>
    </div>

    <!-- MAIN -->
    <div class="main">

        <!-- TOPBAR -->
        <div class="topbar">
            <div>
                <small>Manajemen Ajuan</small>
                <h3>Halo, <?= htmlspecialchars($nama_singkat) ?> 👋</h3>
            </div>
            <span class="badge">Admin</span>
        </div>

        <!-- BODY -->
        <div class="body">

            <div class="page-header">
                <div>
                    <small>Overview</small>
                    <h1>Ajuan Peminjaman</h1>
                </div>
                <!-- SEARCH via GET form -->
                <form method="GET" action="ajuan.php" class="search-wrap">
                    <?php if ($filter_status !== 'semua'): ?>
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
                    <?php endif; ?>
                    <i class="ti ti-search"></i>
                    <input type="text" name="cari" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama / barang…">
                </form>
            </div>

            <!-- FILTER TABS via GET links -->
            <?php
            $tabs = [
                'semua'        => 'Semua',
                'menunggu'     => 'Menunggu',
                'disetujui'    => 'Disetujui',
                'ditolak'      => 'Ditolak',
                'dikembalikan' => 'Dikembalikan',
            ];
            ?>
            <div class="filter-row">
                <?php foreach ($tabs as $val => $label): ?>
                <?php
                    $is_active = ($filter_status === $val);
                    $qs = http_build_query(array_filter([
                        'status' => $val !== 'semua' ? $val : '',
                        'cari'   => $search,
                    ]));
                ?>
                <a href="ajuan.php<?= $qs ? '?' . $qs : '' ?>"
                   class="filter-btn<?= $is_active ? ' active' : '' ?>">
                    <?= $label ?>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- TABLE -->
            <div class="table-card">
                <table id="tabelAjuan">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Staff</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Tgl Pinjam</th>
                            <th>Tgl Kembali</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($peminjaman)): ?>
                        <tr>
                            <td colspan="9">
                                <div class="empty">
                                    <i class="ti ti-inbox"></i>
                                    <p>Belum ada ajuan peminjaman.</p>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php $no = 1; foreach ($peminjaman as $row): ?>
                        <tr data-status="<?= strtolower($row['status_peminjaman']) ?>">
                            <td><?= $no++ ?></td>
                            <td>
                                <div class="user-chip">
                                    <div class="avatar"><?= strtoupper(substr($row['nama_user'], 0, 1)) ?></div>
                                    <span><?= htmlspecialchars($row['nama_user']) ?></span>
                                </div>
                            </td>
                            <td><strong><?= htmlspecialchars($row['nama_barang']) ?></strong></td>
                            <td><?= $row['jumlah_pinjam'] ?> pcs</td>
                            <td><?= date('d M Y', strtotime($row['tanggal_pinjam'])) ?></td>
                            <td><?= date('d M Y', strtotime($row['tanggal_kembali'])) ?></td>
                            <td>
                                <div class="keterangan-cell" title="<?= htmlspecialchars($row['keterangan']) ?>">
                                    <?= htmlspecialchars($row['keterangan']) ?: '—' ?>
                                </div>
                            </td>
                            <td><?= $ajuan->statusBadge($row['status_peminjaman']) ?></td>
                            <td>
                                <div class="action-group">
                                    <?php $s = strtolower($row['status_peminjaman']); ?>
                                    <?php if ($s === 'pending'): ?>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="id" value="<?= $row['id_peminjaman'] ?>">
                                            <input type="hidden" name="aksi" value="approve">
                                            <button type="submit" class="btn btn-approve">
                                                <i class="ti ti-check"></i> Setujui
                                            </button>
                                        </form>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="id" value="<?= $row['id_peminjaman'] ?>">
                                            <input type="hidden" name="aksi" value="reject">
                                            <button type="submit" class="btn btn-reject">
                                                <i class="ti ti-x"></i> Tolak
                                            </button>
                                        </form>
                                    <?php elseif ($s === 'disetujui'): ?>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="id" value="<?= $row['id_peminjaman'] ?>">
                                            <input type="hidden" name="aksi" value="return">
                                            <button type="submit" class="btn btn-return">
                                                <i class="ti ti-arrow-back-up"></i> Kembalikan
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:var(--muted);font-size:12px;">—</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div><!-- /body -->
    </div><!-- /main -->
</div><!-- /wrap -->



</body>
</html>