<?php
require_once "koneksi.php";

function angka($nilai) {
    return number_format((float)$nilai, 2, ',', '.');
}

$qBahan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM ingredients");
$totalBahan = (int)(mysqli_fetch_assoc($qBahan)['total'] ?? 0);

$qMenu = mysqli_query($conn, "SELECT COUNT(*) AS total FROM menu");
$totalMenu = (int)(mysqli_fetch_assoc($qMenu)['total'] ?? 0);

$qLow = mysqli_query($conn, "SELECT COUNT(*) AS total FROM ingredients WHERE stok <= 5");
$totalLow = (int)(mysqli_fetch_assoc($qLow)['total'] ?? 0);

$qTrans = mysqli_query($conn, "SELECT COUNT(*) AS total FROM stock_transaction WHERE DATE(tanggal_transaksi) = CURDATE()");
$totalTrans = (int)(mysqli_fetch_assoc($qTrans)['total'] ?? 0);

$bahanTerbaru = mysqli_query($conn, "SELECT nama_bahan, stok, satuan FROM ingredients ORDER BY nama_bahan LIMIT 5");
$transaksiTerbaru = mysqli_query($conn, "
    SELECT st.jenis_transaksi, st.jumlah, st.tanggal_transaksi, st.keterangan,
           i.nama_bahan, i.satuan, u.nama
    FROM stock_transaction st
    JOIN ingredients i ON st.id_ingredient = i.id_ingredient
    JOIN users u ON st.id_user = u.id_user
    ORDER BY st.tanggal_transaksi DESC, st.id_transaction DESC
    LIMIT 6
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Makan.Beres.Gas</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a href="index.php" class="brand">
        <div class="brand-icon">✦</div>
        <div class="brand-name">
            <h2>Makan<span>.Beres.</span>Gas</h2>
            <small>DAPUR LEBIH TERATUR</small>
        </div>
    </a>
    <nav class="navigation">
        <a href="index.php" class="active">Dashboard</a>
        <a href="menu.php" class="">Menu</a>
        <a href="bahan.php" class="">Bahan Baku</a>
        <a href="transaksi_stok.php" class="">Transaksi Stok</a>
    </nav>
    <div class="nav-profile"><div class="profile-avatar">M</div></div>
</header>
<main class="container">
    <section class="hero">
        <div class="hero-content">
            <p class="eyebrow">RINGKASAN / DAPUR</p>
            <h1>Your Kitchen,<br><span>under control.</span></h1>
            <p class="hero-description">Monitor your ingredients, manage your catering orders, and keep everything running smoothly.</p>
            <div class="hero-actions">
                <a href="transaksi_stok.php" class="primary-button">+ Catat Transaksi Stok</a>
                <a href="bahan.php" class="text-link">Lihat Bahan Baku ↗</a>
            </div>
        </div>
        <div class="hero-decoration"><div class="decoration-circle"><span>MBG</span><small>MAKAN ENAK<br>DATA TERTATA</small></div></div>
    </section>

    <section class="stats-grid">
        <div class="stat-card"><div class="stat-top"><span>Total Jenis Bahan</span><span class="stat-icon">◈</span></div><h2><?= $totalBahan ?></h2><p>Bahan yang tercatat di database</p></div>
        <div class="stat-card"><div class="stat-top"><span>Total Menu</span><span class="stat-icon">▤</span></div><h2><?= $totalMenu ?></h2><p>Menu yang tersedia</p></div>
        <div class="stat-card warning-card"><div class="stat-top"><span>Stok Perlu Dicek</span><span class="stat-icon">!</span></div><h2><?= $totalLow ?></h2><p>Bahan dengan stok 5 atau kurang</p></div>
        <div class="stat-card"><div class="stat-top"><span>Transaksi Hari Ini</span><span class="stat-icon">↕</span></div><h2><?= $totalTrans ?></h2><p>Transaksi stok tercatat hari ini</p></div>
    </section>

    <section class="dashboard-grid">
        <div class="panel pantry-panel">
            <div class="panel-heading"><div><p class="eyebrow">PERSEDIAAN</p><h2>Ringkasan Bahan</h2></div><a href="bahan.php" class="text-link">Lihat semua ↗</a></div>
            <div class="ingredient-list">
                <?php if ($bahanTerbaru && mysqli_num_rows($bahanTerbaru) > 0): ?>
                    <?php while ($b = mysqli_fetch_assoc($bahanTerbaru)): ?>
                        <?php
                        $namaBahan = strtolower($b['nama_bahan']);
                        $ikonBahan = [
                            'beras' => '🍚',
                            'minyak goreng' => '🛢️',
                            'telur' => '🥚',
                            'daging sapi' => '🥩',
                            'daging ayam' => '🍗'
                        ];
                        $ikon = $ikonBahan[$namaBahan] ?? '📦';
                        ?>
                        <div class="ingredient-item">
                            <div class="ingredient-info">
                                <div class="ingredient-symbol">
                                    <?= $ikon ?>
                                </div>
                                <div>
                                    <h3><?= htmlspecialchars($b['nama_bahan']) ?></h3>
                                    <p>Persediaan Dapur</p>
                                </div>
                            </div>

                            <div class="stock-info">
                                <strong>
                                    <?= angka($b['stok']) ?>
                                    <?= htmlspecialchars($b['satuan']) ?>
                                </strong>
                                <span class="status <?= ((float)$b['stok'] <= 5) ? 'low' : 'healthy' ?>">
                                    <?= ((float)$b['stok'] <= 5) ? 'Perlu dicek' : 'Stok Cukup' ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="empty-state">Belum ada data bahan baku.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="panel activity-panel">
            <div class="panel-heading"><div><p class="eyebrow">AKTIVITAS TERBARU</p><h2>Riwayat Transaksi</h2></div><a href="transaksi_stok.php" class="text-link">Buka transaksi ↗</a></div>
            <div class="activity-list">
                <?php if ($transaksiTerbaru && mysqli_num_rows($transaksiTerbaru) > 0): ?>
                    <?php while ($t = mysqli_fetch_assoc($transaksiTerbaru)): ?>
                        <div class="activity-item">
                            <div class="activity-dot <?= $t['jenis_transaksi'] === 'masuk' ? 'incoming' : 'outgoing' ?>"></div>
                            <div class="activity-content">
                                <h3>Stok <?= htmlspecialchars($t['jenis_transaksi']) ?></h3>
                                <p><?= htmlspecialchars($t['nama_bahan']) ?> · <?= angka($t['jumlah']) ?> <?= htmlspecialchars($t['satuan']) ?><?= $t['keterangan'] ? ' — ' . htmlspecialchars($t['keterangan']) : '' ?></p>
                                <small><?= htmlspecialchars($t['nama']) ?> · <?= date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])) ?></small>
                            </div>
                            <span class="activity-value <?= $t['jenis_transaksi'] === 'masuk' ? 'plus' : 'minus' ?>"><?= $t['jenis_transaksi'] === 'masuk' ? '+' : '−' ?><?= angka($t['jumlah']) ?></span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?><p class="empty-state">Belum ada transaksi stok.</p><?php endif; ?>
            </div>
        </div>
    </section>
    <footer class="footer"><p>© 2026 Makan.Beres.Gas</p><p>Pengelolaan dapur jadi lebih teratur ✦</p></footer>
</main>
</body>
</html>