<?php

require_once '../auth.php';
requireLogin('staff');

require_once '../koneksi.php';
require_once '../model.php';
$dashboard = new Dashboard($conn);
$peminjaman = new Peminjaman($conn);
$total_barang = $dashboard->totalBarang();
$nama_singkat = $dashboard->namaSingkat();
$my_peminjaman = $peminjaman->milikUser($_SESSION['user_id']);
$total_minjam = count($my_peminjaman);

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Staff</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }

:root {
    --green: #10b981;
    --green-light: #dcfce7;
    --ink: #0f172a;
    --muted: #64748b;
    --border: #e2e8f0;
    --bg: #f8fafc;
}

body { background: var(--bg); color: var(--ink); }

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
.logo span { color: var(--green); }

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
.nav a:hover { background: var(--green-light); color: var(--green); }
.nav a.active { background: var(--green); color: #fff; }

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
}
.topbar small { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
.topbar h3 { font-size: 16px; font-weight: 600; }
.badge {
    background: var(--green-light);
    color: #059669;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
}

/* BODY */
.body { padding: 24px 28px; overflow-y: auto; flex: 1; }
.greeting small { font-size: 11px; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); }
.greeting h1 { font-size: 26px; font-weight: 700; margin-top: 4px; letter-spacing: -0.5px; }

/* NOTICE */
.notice {
    display: flex;
    align-items: center;
    gap: 12px;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    padding: 14px 18px;
    border-radius: 12px;
    margin-top: 20px;
    color: #065f46;
    font-size: 13.5px;
}
.notice i { font-size: 20px; color: var(--green); flex-shrink: 0; }

/* STATS */
.stats { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-top: 20px; }

.card {
    background: #fff;
    border-radius: 14px;
    border: 1px solid var(--border);
    padding: 20px;
    position: relative;
    overflow: hidden;
    transition: .2s;
}
.card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.06); }

.card-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
    font-size: 18px;
}
.c1 .card-icon { background: #dcfce7; color: #16a34a; }
.c2 .card-icon { background: #e0f2fe; color: #0284c7; }

.card h3 { font-size: 12px; color: var(--muted); font-weight: 500; }
.num { font-size: 32px; font-weight: 700; margin-top: 2px; letter-spacing: -1px; }

.card-bg {
    position: absolute;
    right: -10px;
    bottom: -10px;
    font-size: 60px;
    opacity: .05;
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
                <a href="dashboard_staff.php" class="active"><i class="ti ti-layout-dashboard"></i> Dashboard</a>
                <a href="peminjaman.php"><i class="ti ti-clipboard-list"></i> Peminjaman</a>
                <a href="riwayatsaya.php"><i class="ti ti-history"></i> Riwayat Saya</a>
            </nav>
        </div>
        <div class="logout">
            <a href="../index.php?logout=true">Logout</a>
        </div>
    </div>

    <!-- MAIN -->
    <div class="main">

        <!-- TOPBAR -->
        <div class="topbar">
            <div>
                <small>Dashboard Staff</small>
                <h3>Halo, <?= htmlspecialchars($nama_singkat) ?> 👋</h3>
            </div>
            <span class="badge">Staff</span>
        </div>

        <!-- BODY -->
        <div class="body">

            <div class="greeting">
                <small>Overview</small>
                <h1>Dashboard</h1>
            </div>

            <div class="notice">
                <i class="ti ti-info-circle"></i>
                Kamu login sebagai staff. Gunakan sistem ini untuk memimnjam barang inventaris dan melihat inventaris.
            </div>

            <!-- STATS -->
            <div class="stats">

                <div class="card c1">
                    <div class="card-icon"><i class="ti ti-box"></i></div>
                    <h3>Total Barang</h3>
                    <div class="num"><?= $total_barang ?></div>
                    <div class="card-bg"><i class="ti ti-box"></i></div>
                </div>

                <div class="card c2">
                    <div class="card-icon"><i class="ti ti-clipboard-list"></i></div>
                    <h3>Peminjaman Saya</h3>
                    <div class="num"><?= $total_minjam ?></div>
                    <div class="card-bg"><i class="ti ti-clipboard-list"></i></div>
                </div>

            </div>
        </div>
    </div>

</div>

</body>
</html>