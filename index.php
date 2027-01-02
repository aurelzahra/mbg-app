<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    require_once __DIR__ . "/koneksi.php";

    $usersCollection = $conn->selectCollection("users");
    $jumlahAkun = $usersCollection->countDocuments();

    if ($jumlahAkun === 0) {
        header("Location: register.php");
    } else {
        header("Location: login.php");
    }

    exit;
}

require_once __DIR__ . "/koneksi.php";

function angka($nilai) {
    return number_format((float)$nilai, 2, ',', '.');
}

// Mengambil collection dari MongoDB
$bahanCollection = $conn->selectCollection('ingredients');
$menuCollection = $conn->selectCollection('menus');
$transaksiCollection = $conn->selectCollection('stock_transactions');

// Menghitung jumlah bahan, menu, dan stok rendah
$totalBahan = $bahanCollection->countDocuments([
    'deleted_at' => null
]);

$totalMenu = $menuCollection->countDocuments([
    'deleted_at' => null
]);

$totalLow = $bahanCollection->countDocuments([
    'deleted_at' => null,
    'stok' => ['$lte' => 5]
]);

// Menghitung transaksi hari ini
$awalHari = new DateTimeImmutable(
    'today',
    new DateTimeZone('Asia/Jakarta')
);

$akhirHari = $awalHari->modify('+1 day');

$filterTanggal = [
    '$gte' => new MongoDB\BSON\UTCDateTime(
        $awalHari->getTimestamp() * 1000
    ),
    '$lt' => new MongoDB\BSON\UTCDateTime(
        $akhirHari->getTimestamp() * 1000
    )
];

$totalTrans = $transaksiCollection->countDocuments([
    'tanggal_transaksi' => $filterTanggal
]);

// Mengambil 5 bahan terbaru berdasarkan waktu ditambahkan
$bahanTerbaru = $bahanCollection->find(
    ['deleted_at' => null],
    [
        'sort' => ['created_at' => -1],
        'limit' => 5
    ]
)->toArray();

// Mengambil 6 transaksi terbaru
$transaksiTerbaru = $transaksiCollection->find(
    [],
    [
        'sort' => ['tanggal_transaksi' => -1],
        'limit' => 6
    ]
)->toArray();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | MBG</title>
    <link rel="icon" type="image/png" href="assets/mbg-favicon.png">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a href="index.php" class="brand">
        <img src="assets/mbg-logo-utama.png" alt="Logo MBG" class="brand-logo">
        <div class="brand-name">
            <h2>Makan<span>.Beres.</span>Gas</h2>
            <small>DAPUR LEBIH TERATUR</small>
        </div>
    </a>
    <nav class="navigation">
        <a href="index.php" class="active">Dashboard</a>
        <a href="menu.php" class="">Menu</a>
        <a href="inspirasi_menu.php" class="">Inspirasi Menu</a>
        <a href="bahan.php" class="">Bahan Baku</a>
        <a href="transaksi_stok.php" class="">Transaksi Stok</a>
    </nav>
    <div class="nav-profile">
        <div class="profile-avatar">
            <?= strtoupper(substr($_SESSION["nama"] ?? "U", 0, 1)) ?>
        </div>
        <div class="profile-actions">
            <a href="sampah.php" class="profile-action trash-button" title="Tempat Sampah">
                <svg viewBox=" 0 0 24 24" width="19" height="19"
                    fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h18"/>
                    <path d="M8 6V4h8v2"/>
                    <path d="M19 6l-1 14H6L5 6"/>
                    <path d="M10 11v5M14 11v5"/>
                </svg>
            </a>
            <form action="logout.php" method="post" style="margin:0;">
                <button type="submit" 
                    class="profile-action logout-button"
                    title="Logout"
                    onclick="return confirm('Apakah anda yakin ingin keluar?');">

                    <svg viewBox="0 0 24 24" width="19" height="19"
                        fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 17l5-5-5-5"/>
                        <path d="M15 12H3"/>
                        <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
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
                    <?php if (!empty($bahanTerbaru)): ?>
                        <?php foreach ($bahanTerbaru as $b): ?>
                            <?php
                            $namaBahan = strtolower($b['nama_bahan'] ?? '');

                            $ikonBahan = [
                                 //Bahan makanan pokok
                                'beras' => '🍚',
                                'tepung' => '🌾',
                                'roti' => '🍞',
                                'mie' => '🍜',
                                'pasta' => '🍝',
                                'kentang' => '🥔',

                                //Protein & Daging
                                'ikan' => '🐟',
                                'udang' => '🦐',
                                'telur' => '🥚',
                                'daging sapi' => '🥩',
                                'daging ayam' => '🍗',
                                'kepiting' => '🦀',
                                'cumi' => '🦑',
                                'gurita' => '🐙',

                                //rempah & bumbu
                                'cabai merah' => '🌶️',
                                'bawang merah' => '🧅',
                                'bawang putih' => '🧄',
                                'bawang bombay' => '🧅',
                                'garam' => '🧂',
                                'gula' => '🫙',
                                'jahe' => '🫚',
                                'kecap asin' => '🥫',
                                'kecap manis' => '🥫',
                                'saus tomat' => '🫙',
                                'minyak goreng' => '🛢️',
                                'minyak zaitun' => '🫒',

                                //Sayuran & Buah
                                'selada' => '🥬',
                                'wortel' => '🥕',
                                'mentimun' => '🥒',
                                'paprika' => '🫑',
                                'terong' => '🍆',
                                'jagung' => '🌽',
                                'brokoli' => '🥦',
                                'kangkung' => '🥬',
                                'lemon' => '🍋',
                                'alpukat' => '🥑',
                                'pisang' => '🍌',
                                'jeruk' => '🍊',
                                'kelapa' => '🥥',
                                'tomat' => '🍅',
                            ];

                            $ikon = $ikonBahan[$namaBahan] ?? '📦';
                            $stok = $b['stok'] ?? 0;
                            $satuan = $b['satuan'] ?? '';
                            ?>

                            <div class="ingredient-item">
                                <div class="ingredient-info">
                                    <div class="ingredient-symbol">
                                        <?= $ikon ?>
                                    </div>
                                    <div>
                                        <h3><?= htmlspecialchars($b['nama_bahan'] ?? 'Tanpa nama') ?></h3>
                                        <p>Persediaan Dapur</p>
                                    </div>
                                </div>

                                <div class="stock-info">
                                    <strong>
                                        <?= angka($stok) ?>
                                        <?= htmlspecialchars($satuan) ?>
                                    </strong>
                                    <span class="status <?= ((float)$stok <= 5) ? 'low' : 'healthy' ?>">
                                        <?= ((float)$stok <= 5) ? 'Perlu dicek' : 'Stok Cukup' ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="empty-state">Belum ada data bahan baku.</p>
                    <?php endif; ?>
                </div>
             
        </div>
        <div class="panel activity-panel">
            <div class="panel-heading"><div><p class="eyebrow">AKTIVITAS TERBARU</p><h2>Riwayat Transaksi</h2></div><a href="transaksi_stok.php" class="text-link">Buka transaksi ↗</a></div>
            <div class="activity-list">
                <?php if (!empty($transaksiTerbaru)): ?>
                    <?php foreach ($transaksiTerbaru as $t): ?>
                        <?php
                        $jenis = $t['jenis_transaksi'] ?? '';
                        $nama = $t['nama_bahan'] ?? 'Bahan tidak diketahui';
                        $jumlah = $t['jumlah'] ?? 0;
                        $satuan = $t['satuan'] ?? '';
                        $keterangan = $t['keterangan'] ?? '';
                        $namaUser = $t['nama'] ?? 'Pengguna';

                        $tanggal = $t['tanggal_transaksi'] ?? null;

                        if ($tanggal instanceof MongoDB\BSON\UTCDateTime) {
                            $tanggal = $tanggal->toDateTime();
                        }

                        $tanggalTampil = $tanggal instanceof DateTimeInterface
                            ? $tanggal->format('d/m/Y H:i')
                            : '-';
                        ?>

                        <div class="activity-item">
                            <div class="activity-dot <?= $jenis === 'masuk' ? 'incoming' : 'outgoing' ?>"></div>

                            <div class="activity-content">
                                <h3>Stok <?= htmlspecialchars($jenis) ?></h3>

                                <p>
                                    <?= htmlspecialchars($nama) ?>
                                    · <?= angka($jumlah) ?>
                                    <?= htmlspecialchars($satuan) ?>
                                    <?= $keterangan ? ' — ' . htmlspecialchars($keterangan) : '' ?>
                                </p>

                                <small>
                                    <?= htmlspecialchars($namaUser) ?>
                                    · <?= htmlspecialchars($tanggalTampil) ?>
                                </small>
                            </div>

                            <span class="activity-value <?= $jenis === 'masuk' ? 'plus' : 'minus' ?>">
                                <?= $jenis === 'masuk' ? '+' : '−' ?><?= angka($jumlah) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty-state">Belum ada transaksi stok.</p>
                <?php endif; ?>
            </div>

        </div>
    </section>
    <footer class="footer"><p>© 2026 Makan.Beres.Gas</p><p>Pengelolaan dapur jadi lebih teratur ✦</p></footer>
</main>
</body>
</html>