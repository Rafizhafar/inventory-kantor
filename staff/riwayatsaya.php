<?php
require_once '../auth.php';
requireLogin('staff');

require_once '../koneksi.php';
require_once '../model.php';

$id_user = (int) $_SESSION['user_id'];

$dashboard = new Dashboard($conn);
$riwayatModel = new Riwayat($conn);

$nama_singkat = $dashboard->namaSingkat();

// ── Parameter filter & pagination ────────────────────────────
$status_filter = $_GET['status'] ?? 'semua';
if ($status_filter === 'pending') {
    $status_filter = 'menunggu';
}
$search = trim($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$per_page = 8;
$offset   = ($page - 1) * $per_page;

// Validasi nilai status
$status_valid = ['semua', 'menunggu', 'disetujui', 'ditolak', 'dikembalikan'];
if (!in_array($status_filter, $status_valid)) $status_filter = 'semua';

// ── Data ──────────────────────────────────────────────────────
$riwayat     = $riwayatModel->riwayatUser($id_user, $status_filter, $search, $per_page, $offset);
$total_rows  = $riwayatModel->totalRiwayatUser($id_user, $status_filter, $search);
$ringkasan   = $riwayatModel->ringkasanStatusUser($id_user);

// ── Helper: URL untuk filter/halaman (mempertahankan param lain) ──
function buildUrl(array $params): string {
    global $status_filter, $search;
    $base   = ['status' => $status_filter, 'search' => $search, 'page' => 1];
    $script = basename($_SERVER['PHP_SELF']);
    return $script . '?' . http_build_query(array_merge($base, $params));
}

// ── Helper: format tanggal ────────────────────────────────────
function fmtTgl(?string $tgl): string {
    if (!$tgl || $tgl === '0000-00-00') return '—';
    return date('d M Y', strtotime($tgl));
}

// ── Helper: badge status (HTML) ───────────────────────────────
function badgeStatus(string $status): string {
    $map = [
        'pending'     => ['cls' => 'wait',   'ikon' => '⏳', 'label' => 'Menunggu'],
        'disetujui'    => ['cls' => 'ok',     'ikon' => '✓',  'label' => 'Disetujui'],
        'ditolak'      => ['cls' => 'reject', 'ikon' => '✕',  'label' => 'Ditolak'],
        'dikembalikan' => ['cls' => 'done',   'ikon' => '↩',  'label' => 'Dikembalikan'],
    ];
    $d = $map[$status] ?? ['cls' => 'wait', 'ikon' => '?', 'label' => ucfirst($status)];
    return "<span class=\"sbadge s-{$d['cls']}\">{$d['ikon']} {$d['label']}</span>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Peminjaman – Staff</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>
/* ── Reset & token ───────────────────────────────────────── */
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; font-family:'Plus Jakarta Sans',sans-serif; }
:root {
    --green:       #10b981;
    --green-lt:    #dcfce7;
    --green-dk:    #059669;
    --ink:         #0f172a;
    --muted:       #64748b;
    --border:      #e2e8f0;
    --bg:          #f8fafc;
    --r:           12px;
}
body { background:var(--bg); color:var(--ink); }

/* ── Layout ──────────────────────────────────────────────── */
.wrap  { display:flex; height:100vh; }
.main  { flex:1; display:flex; flex-direction:column; overflow:hidden; }
.body  { padding:24px 28px; overflow-y:auto; flex:1; }

/* ── Sidebar ─────────────────────────────────────────────── */
.side {
    width:230px; background:#fff;
    border-right:1px solid var(--border);
    display:flex; flex-direction:column;
    justify-content:space-between;
    padding:20px 16px; flex-shrink:0;
}
.logo { font-size:18px; font-weight:700; margin-bottom:24px; letter-spacing:-.5px; }
.logo span { color:var(--green); }
.nav { display:flex; flex-direction:column; gap:4px; }
.nav a {
    display:flex; align-items:center; gap:10px;
    padding:10px 12px; border-radius:10px;
    text-decoration:none; color:var(--muted);
    font-size:13.5px; font-weight:500; transition:.2s;
}
.nav a i { font-size:17px; }
.nav a:hover  { background:var(--green-lt); color:var(--green); }
.nav a.active { background:var(--green); color:#fff; }
.logout a {
    display:block; text-align:center; padding:11px; border-radius:10px;
    background:#fee2e2; color:#dc2626; text-decoration:none;
    font-size:13.5px; font-weight:600; transition:.2s;
}
.logout a:hover { background:#fecaca; }

/* ── Topbar ───────────────────────────────────────────────── */
.topbar {
    background:#fff; height:65px;
    display:flex; align-items:center; justify-content:space-between;
    padding:0 28px; border-bottom:1px solid var(--border);
}
.topbar small { font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:1px; }
.topbar h3    { font-size:16px; font-weight:600; }
.top-badge {
    background:var(--green-lt); color:var(--green-dk);
    padding:6px 14px; border-radius:20px;
    font-size:12.5px; font-weight:600;
}

/* ── Page header ──────────────────────────────────────────── */
.page-head { margin-bottom:20px; }
.page-head small { font-size:11px; letter-spacing:1px; text-transform:uppercase; color:var(--muted); }
.page-head h1 { font-size:26px; font-weight:700; margin-top:4px; letter-spacing:-.5px; }

/* ── Summary cards ────────────────────────────────────────── */
.summary { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:22px; }
.sum-card {
    background:#fff; border:1px solid var(--border); border-radius:var(--r);
    padding:16px 18px; display:flex; align-items:center; gap:14px;
}
.sum-icon {
    width:40px; height:40px; border-radius:10px;
    display:flex; align-items:center; justify-content:center;
    font-size:18px; flex-shrink:0;
}
.ic-wait  { background:#fef9c3; color:#ca8a04; }
.ic-ok    { background:#dcfce7; color:#16a34a; }
.ic-rej   { background:#fee2e2; color:#dc2626; }
.ic-done  { background:#e0f2fe; color:#0284c7; }
.sum-label { font-size:11.5px; color:var(--muted); font-weight:500; }
.sum-num   { font-size:24px; font-weight:700; letter-spacing:-1px; margin-top:1px; }

/* ── Toolbar ──────────────────────────────────────────────── */
.toolbar {
    background:#fff; border:1px solid var(--border); border-radius:var(--r);
    padding:14px 18px;
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; margin-bottom:18px; flex-wrap:wrap;
}
.filter-tabs { display:flex; gap:6px; flex-wrap:wrap; }
.filter-tabs a {
    padding:7px 14px; border-radius:8px; text-decoration:none;
    font-size:12.5px; font-weight:600; border:1px solid var(--border);
    color:var(--muted); transition:.2s; white-space:nowrap;
}
.filter-tabs a:hover  { border-color:var(--green); color:var(--green); }
.filter-tabs a.active { background:var(--green); border-color:var(--green); color:#fff; }

.search-form { display:flex; gap:8px; align-items:center; }
.search-box {
    display:flex; align-items:center; gap:8px;
    background:var(--bg); border:1px solid var(--border);
    border-radius:9px; padding:0 12px; min-width:220px;
}
.search-box i { color:var(--muted); font-size:16px; }
.search-box input {
    background:none; border:none; outline:none;
    font-size:13px; color:var(--ink); padding:9px 0; width:100%;
}
.btn-aksi {
    display:inline-flex; align-items:center; gap:5px;
    padding:8px 14px; border-radius:9px;
    background:var(--green-lt); color:var(--green-dk);
    font-size:13px; font-weight:600; border:none; cursor:pointer;
    text-decoration:none; transition:.2s;
}
.btn-aksi:hover { background:var(--green); color:#fff; }
.btn-aksi.red   { background:#fee2e2; color:#dc2626; }
.btn-aksi.red:hover { background:#fecaca; }

/* ── Table ────────────────────────────────────────────────── */
.table-wrap {
    background:#fff; border:1px solid var(--border);
    border-radius:var(--r); overflow:hidden;
}
table { width:100%; border-collapse:collapse; }
thead tr { background:var(--bg); border-bottom:1px solid var(--border); }
thead th {
    padding:12px 16px; text-align:left;
    font-size:11.5px; font-weight:600; color:var(--muted);
    text-transform:uppercase; letter-spacing:.6px;
}
tbody tr { border-bottom:1px solid var(--border); }
tbody tr:last-child { border-bottom:none; }
tbody td { padding:14px 16px; font-size:13.5px; vertical-align:middle; }
tbody tr.row-open { background:#f0fdf4; }

.item-name { font-weight:600; }
.cat-chip {
    display:inline-block; padding:3px 10px; border-radius:20px;
    background:#f1f5f9; color:var(--muted);
    font-size:11.5px; font-weight:600;
}

/* Status badge */
.sbadge { display:inline-block; padding:5px 11px; border-radius:20px; font-size:12px; font-weight:700; }
.s-wait   { background:#fef9c3; color:#854d0e; }
.s-ok     { background:#dcfce7; color:#14532d; }
.s-reject { background:#fee2e2; color:#991b1b; }
.s-done   { background:#e0f2fe; color:#0c4a6e; }

.overdue { color:#dc2626; font-weight:600; font-size:12.5px; }

/* ── Inline detail panel ──────────────────────────────────── */
.detail-row td { padding:0 16px 16px; }
.detail-panel {
    background:#fff; border:1px solid var(--border); border-radius:var(--r);
    padding:22px 24px;
}
.detail-panel-head {
    display:flex; align-items:center; justify-content:space-between;
    margin-bottom:16px;
}
.detail-panel-head h4 { font-size:15px; font-weight:700; }

.dg   { display:grid; grid-template-columns:1fr 1fr; gap:14px 24px; }
.di label { font-size:11px; text-transform:uppercase; letter-spacing:.6px; color:var(--muted); font-weight:600; display:block; margin-bottom:3px; }
.di p     { font-size:13.5px; font-weight:600; }
.di.full  { grid-column:1/-1; }
.dsep     { grid-column:1/-1; border:none; border-top:1px solid var(--border); }
.ket-box  {
    background:var(--bg); border-radius:10px;
    padding:12px 14px; font-size:13px; color:var(--muted); line-height:1.6; font-weight:400;
}

/* ── Empty state ──────────────────────────────────────────── */
.empty { padding:60px 20px; text-align:center; color:var(--muted); }
.empty i { font-size:48px; margin-bottom:12px; display:block; opacity:.4; }

/* ── Pagination ───────────────────────────────────────────── */
.pagination {
    display:flex; align-items:center; justify-content:space-between;
    margin-top:16px; flex-wrap:wrap; gap:10px;
}
.pagination small { font-size:13px; color:var(--muted); }
.pages { display:flex; gap:5px; }
.pages a, .pages span {
    display:inline-flex; align-items:center; justify-content:center;
    width:34px; height:34px; border-radius:8px;
    text-decoration:none; font-size:13px; font-weight:600;
    border:1px solid var(--border); color:var(--muted); transition:.2s;
}
.pages a:hover  { border-color:var(--green); color:var(--green); }
.pages .cur     { background:var(--green); color:#fff; border-color:var(--green); }
.pages .dots    { border:none; }

@media(max-width:900px) {
    .summary { grid-template-columns:repeat(2,1fr); }
    .side    { display:none; }
    .body    { padding:16px; }
}
</style>
</head>
<body>
<div class="wrap">

    <!-- Sidebar -->
    <div class="side">
        <div>
            <div class="logo">Office <span>Inventory</span></div>
            <nav class="nav">
                <a href="dashboard_staff.php"><i class="ti ti-layout-dashboard"></i> Dashboard</a>
                <a href="peminjaman.php"><i class="ti ti-clipboard-list"></i> Peminjaman</a>
                <a href="riwayatsaya.php" class="active"><i class="ti ti-history"></i> Riwayat Saya</a>
            </nav>
        </div>
        <div class="logout">
            <a href="../index.php?logout=true">Logout</a>
        </div>
    </div>

    <!-- Main -->
    <div class="main">

        <!-- Topbar -->
        <div class="topbar">
            <div>
                <small>Riwayat Peminjaman</small>
                <h3>Halo, <?= htmlspecialchars($nama_singkat) ?> 👋</h3>
            </div>
            <span class="top-badge">Staff</span>
        </div>

        <!-- Body -->
        <div class="body">

            <div class="page-head">
                <small>Pantau Status</small>
                <h1>Riwayat Peminjaman Saya</h1>
            </div>

            <!-- Summary cards -->
            <div class="summary">
                <div class="sum-card">
                    <div class="sum-icon ic-wait"><i class="ti ti-clock"></i></div>
                    <div>
                        <div class="sum-label">Menunggu</div>
                        <div class="sum-num"><?= $ringkasan['menunggu'] ?></div>
                    </div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon ic-ok"><i class="ti ti-circle-check"></i></div>
                    <div>
                        <div class="sum-label">Disetujui</div>
                        <div class="sum-num"><?= $ringkasan['disetujui'] ?></div>
                    </div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon ic-rej"><i class="ti ti-circle-x"></i></div>
                    <div>
                        <div class="sum-label">Ditolak</div>
                        <div class="sum-num"><?= $ringkasan['ditolak'] ?></div>
                    </div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon ic-done"><i class="ti ti-package-import"></i></div>
                    <div>
                        <div class="sum-label">Dikembalikan</div>
                        <div class="sum-num"><?= $ringkasan['dikembalikan'] ?></div>
                    </div>
                </div>
            </div>

            <!-- Toolbar: filter tab + search form -->
            <div class="toolbar">
                <div class="filter-tabs">
                    <?php
                    $label_map = [
                        'semua'        => 'Semua',
                        'menunggu'     => 'Menunggu',
                        'disetujui'    => 'Disetujui',
                        'ditolak'      => 'Ditolak',
                        'dikembalikan' => 'Dikembalikan',
                    ];
                    foreach ($status_valid as $s): ?>
                    <a href="<?= buildUrl(['status' => $s, 'page' => 1]) ?>"
                       class="<?= $status_filter === $s ? 'active' : '' ?>">
                        <?= $label_map[$s] ?>
                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- Form GET murni, 0% JavaScript -->
                <form method="GET" action="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>" class="search-form">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                    <input type="hidden" name="page"   value="1">
                    <div class="search-box">
                        <i class="ti ti-search"></i>
                        <input type="text" name="search"
                               placeholder="Cari nama barang…"
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <button type="submit" class="btn-aksi">
                        <i class="ti ti-search"></i> Cari
                    </button>
                    <?php if ($search !== ''): ?>
                    <a href="<?= buildUrl(['search' => '', 'page' => 1]) ?>" class="btn-aksi red">
                        <i class="ti ti-x"></i> Reset
                    </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Tabel riwayat -->
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Jumlah</th>
                            <th>Tgl Pinjam</th>
                            <th>Tgl Kembali</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($riwayat)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty">
                                    <i class="ti ti-clipboard-off"></i>
                                    <p>Tidak ada data peminjaman
                                    <?php if ($search !== ''): ?>
                                        yang cocok dengan pencarian
                                        "<strong><?= htmlspecialchars($search) ?></strong>".
                                    <?php endif; ?>
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        // ID yang sedang dibuka detailnya (dari query string ?detail=X)
                        $detail_id = isset($_GET['detail']) ? (int)$_GET['detail'] : 0;

                        foreach ($riwayat as $i => $row):
                            $nomor  = $offset + $i + 1;
                            $id_pjm = (int) $row['id_peminjaman'];
                            $is_open = ($detail_id === $id_pjm);

                            // Overdue: status disetujui, sudah lewat tanggal kembali, belum dikembalikan
                            $overdue = (
                                $row['status_peminjaman'] === 'disetujui'
                                && !empty($row['tanggal_kembali'])
                                && strtotime($row['tanggal_kembali']) < mktime(0, 0, 0)
                            );

                            // URL toggle: klik Detail → buka; klik lagi / Tutup → tutup
                            $url_buka  = buildUrl(['detail' => $id_pjm, 'page' => $page]);
                            $url_tutup = buildUrl(['detail' => 0,       'page' => $page]);
                        ?>
                        <tr class="<?= $is_open ? 'row-open' : '' ?>">
                            <td><?= $nomor ?></td>
                            <td><span class="item-name"><?= htmlspecialchars($row['nama_barang']) ?></span></td>
                            <td><span class="cat-chip"><?= htmlspecialchars($row['kategori'] ?? '—') ?></span></td>
                            <td><?= (int)$row['jumlah_pinjam'] ?> unit</td>
                            <td><?= fmtTgl($row['tanggal_pinjam']) ?></td>
                            <td>
                                <?php if ($overdue): ?>
                                    <span class="overdue">
                                        <i class="ti ti-alert-triangle"></i>
                                        <?= fmtTgl($row['tanggal_kembali']) ?>
                                    </span>
                                <?php else: ?>
                                    <?= fmtTgl($row['tanggal_kembali']) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= badgeStatus($row['status_peminjaman']) ?></td>
                            <td>
                                <?php if ($is_open): ?>
                                    <a href="<?= $url_tutup ?>" class="btn-aksi red">
                                        <i class="ti ti-chevron-up"></i> Tutup
                                    </a>
                                <?php else: ?>
                                    <a href="<?= $url_buka ?>#detail-<?= $id_pjm ?>" class="btn-aksi">
                                        <i class="ti ti-eye"></i> Detail
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if ($is_open): ?>
                        <!-- Baris detail muncul tepat di bawah baris yang diklik -->
                        <tr class="detail-row" id="detail-<?= $id_pjm ?>">
                            <td colspan="8">
                                <div class="detail-panel">
                                    <div class="detail-panel-head">
                                        <h4><i class="ti ti-file-description"></i> Detail Peminjaman</h4>
                                        <a href="<?= $url_tutup ?>" class="btn-aksi red">
                                            <i class="ti ti-x"></i> Tutup
                                        </a>
                                    </div>
                                    <div class="dg">
                                        <div class="di full">
                                            <label>Nama Barang</label>
                                            <p><?= htmlspecialchars($row['nama_barang']) ?></p>
                                        </div>
                                        <div class="di">
                                            <label>Kategori</label>
                                            <p><?= htmlspecialchars($row['kategori'] ?? '—') ?></p>
                                        </div>
                                        <div class="di">
                                            <label>Jumlah Pinjam</label>
                                            <p><?= (int)$row['jumlah_pinjam'] ?> unit</p>
                                        </div>
                                        <div class="di">
                                            <label>Status</label>
                                            <p><?= badgeStatus($row['status_peminjaman']) ?></p>
                                        </div>
                                        <?php if ($overdue): ?>
                                        <div class="di">
                                            <label>Peringatan</label>
                                            <p class="overdue">
                                                <i class="ti ti-alert-triangle"></i>
                                                Melewati batas waktu pengembalian!
                                            </p>
                                        </div>
                                        <?php endif; ?>
                                        <hr class="dsep">
                                        <div class="di">
                                            <label>Tanggal Pinjam</label>
                                            <p><?= fmtTgl($row['tanggal_pinjam']) ?></p>
                                        </div>
                                        <div class="di">
                                            <label>Rencana Tanggal Kembali</label>
                                            <p><?= fmtTgl($row['tanggal_kembali']) ?></p>
                                        </div>
                                        <hr class="dsep">
                                        <div class="di full">
                                            <label>Keterangan / Catatan</label>
                                            <div class="ket-box">
                                                <?= $row['keterangan'] !== '' && $row['keterangan'] !== null
                                                    ? htmlspecialchars($row['keterangan'])
                                                    : 'Tidak ada catatan.' ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>

                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div><!-- /.body -->
    </div><!-- /.main -->
</div><!-- /.wrap -->
</body>
</html>