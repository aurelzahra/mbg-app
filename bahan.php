<?php
require_once __DIR__ . '/koneksi.php';

$pesan = "";
$jenisPesan = "success";

// Mengambil collection bahan baku
$bahanCollection = $db->selectCollection('ingredients');

// Fungsi format angka
function angkaBahan($nilai) {
    return number_format((float)$nilai, 2, ",", ".");
}

// Proses tambah bahan baku
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") === "tambah_bahan"
) {
    $nama = trim($_POST["nama_bahan"] ?? "");
    $stok = $_POST["stok"] ?? "";
    $satuan = trim($_POST["satuan"] ?? "");

    if (
        $nama === "" ||
        !is_numeric($stok) ||
        (float)$stok < 0 ||
        $satuan === ""
    ) {
        $pesan = "Mohon isi nama bahan, stok yang valid, dan satuan.";
        $jenisPesan = "error";
    } else {
        try {
            $bahanCollection->insertOne([
                'nama_bahan' => $nama,
                'stok' => (float)$stok,
                'satuan' => $satuan,
                'deleted_at' => null,
                'created_at' => new MongoDB\BSON\UTCDateTime()
            ]);

            header("Location: bahan.php?status=tambah");
            exit;

        } catch (Throwable $e) {
            $pesan = "Bahan belum berhasil ditambahkan.";
            $jenisPesan = "error";
        }
    }
}

// Pesan setelah berhasil menambahkan bahan
if (($_GET["status"] ?? "") === "tambah") {
    $pesan = "Bahan baku berhasil ditambahkan.";
}

// Fitur pencarian bahan
$cari = trim($_GET["cari"] ?? "");

$filterBahan = [
    'deleted_at' => null
];

if ($cari !== "") {
    $filterBahan['nama_bahan'] = new MongoDB\BSON\Regex(
        preg_quote($cari),
        'i'
    );
}

// Mengambil daftar bahan
$daftarBahan = $bahanCollection->find(
    $filterBahan,
    [
        'sort' => ['nama_bahan' => 1]
    ]
)->toArray();

// Menghitung total bahan
$totalBahan = $bahanCollection->countDocuments([
    'deleted_at' => null
]);

// Menghitung stok rendah
$stokRendah = $bahanCollection->countDocuments([
    'deleted_at' => null,
    'stok' => ['$lte' => 5]
]);

// Menghitung stok aman
$aman = $totalBahan - $stokRendah;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bahan Baku | Makan.Beres.Gas</title>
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
        <a href="index.php" class="">Dashboard</a>
        <a href="menu.php" class="">Menu</a>
        <a href="bahan.php" class="active">Bahan Baku</a>
        <a href="transaksi_stok.php" class="">Transaksi Stok</a>
    </nav>
    <div class="nav-profile"><div class="profile-avatar">M</div></div>
</header>
<main class="container pantry-page">
    <section class="pantry-hero">
        <div><p class="eyebrow">DAPUR / PERSEDIAAN</p><h1>Kelola bahan baku,<br><span>lebih mudah.</span></h1><p class="pantry-description">Data bahan di bawah diambil langsung dari database MBG. Tambahkan bahan baru atau cari bahan yang sudah tercatat.</p></div>
        <a class="primary-button" href="#formBahan">+ Tambah Bahan Baku</a>
    </section>

    <?php if ($pesan): ?><div class="notice <?= $jenisPesan === 'error' ? 'notice-error' : 'notice-success' ?>"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>

    <section class="pantry-summary">
        <div class="summary-card"><p>Total Jenis Bahan</p><h2><?= $totalBahan ?> <span>jenis</span></h2><small>Data bahan di database</small></div>
        <div class="summary-card"><p>Stok Perlu Dicek</p><h2 class="orange-text"><?= $stokRendah ?> <span>bahan</span></h2><small>Stok 5 atau kurang</small></div>
        <div class="summary-card"><p>Stok Aman</p><h2 class="green-text"><?= $aman ?> <span>bahan</span></h2><small>Stok di atas 5</small></div>
    </section>

    <section class="pantry-panel">
        <div class="pantry-toolbar">
            <div><p class="eyebrow">DATA DATABASE</p><h2>Daftar Bahan Baku</h2></div>
            <form class="search-box" method="get" action="bahan.php"><span>⌕</span><input type="search" name="cari" placeholder="Cari nama bahan..." value="<?= htmlspecialchars($cari) ?>"><button type="submit" class="search-submit">Cari</button></form>
        </div>
        <div class="table-wrapper">
            <table class="pantry-table">
                <thead><tr><th>Nama Bahan</th><th>Stok Tersedia</th><th>Satuan</th><th>Status</th></tr></thead>
                
                
                <tbody>
                    <?php if (!empty($daftarBahan)): ?>
                        <?php foreach ($daftarBahan as $b): ?>

                            <?php
                            // Mengubah nama bahan menjadi huruf kecil
                            $namaBahan = strtolower(trim($b['nama_bahan'] ?? ''));

                            // Daftar ikon berdasarkan nama bahan
                            $ikonBahan = [
                                'beras' => '🍚',
                                'minyak goreng' => '🛢️',
                                'telur' => '🥚',
                                'daging sapi' => '🥩',
                                'daging ayam' => '🍗',
                                'cabai merah' => '🌶️',
                                'bawang merah' => '🧅',
                                'bawang putih' => '🧄',
                                'wortel' => '🥕',
                                'kentang' => '🥔',
                                'ikan' => '🐟',
                                'udang' => '🦐',
                                'tomat' => '🍅',
                                'garam' => '🧂',
                                'gula' => '🍬'
                            ];

                            $ikon = $ikonBahan[$namaBahan] ?? '📦';

                            $stok = $b['stok'] ?? 0;
                            $satuan = $b['satuan'] ?? '';
                            ?>

                            <tr>
                                <td>
                                    <div class="ingredient-info">
                                        <div class="ingredient-symbol">
                                            <?= $ikon ?>
                                        </div>

                                        <div>
                                            <h3>
                                                <?= htmlspecialchars($b['nama_bahan'] ?? 'Tanpa nama') ?>
                                            </h3>
                                            <p>Persediaan Dapur</p>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <?= angkaBahan($stok) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($satuan) ?>
                                </td>

                                <td>
                                    <span class="status <?= ((float)$stok <= 5) ? 'low' : 'healthy' ?>">
                                        <?= ((float)$stok <= 5) ? 'Perlu dicek' : 'Stok Cukup' ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-state">
                                Bahan tidak ditemukan. Kamu bisa menambahkannya melalui form di bawah.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>


            </table>
        </div>
        <div class="table-footer"><p>Menampilkan data bahan dari database</p><p><?= $totalBahan ?> jenis bahan tercatat</p></div>
    </section>

    <section class="add-ingredient-panel" id="formBahan" style="display:block;">
        <div class="pantry-toolbar"><div><p class="eyebrow">FORM DATA</p><h2>Tambah Bahan Baku</h2></div></div>
        <form method="post" action="bahan.php">
            <input type="hidden" name="aksi" value="tambah_bahan">
            <div class="form-grid">
                <div class="form-group"><label for="nama_bahan">Nama Bahan</label><input type="text" id="nama_bahan" name="nama_bahan" placeholder="Contoh: Cabai Merah" maxlength="100" required></div>
                <div class="form-group"><label for="stok">Stok Awal</label><input type="number" id="stok" name="stok" min="0" step="0.01" placeholder="Contoh: 10" required></div>
                <div class="form-group"><label for="satuan">Satuan</label><select id="satuan" name="satuan" required><option value="">Pilih satuan</option><option>Kg</option><option>Gram</option><option>Liter</option><option>Butir</option><option>Buah</option><option>Pcs</option></select></div>
            </div>
            <button type="submit" class="primary-button">Simpan Bahan</button>
        </form>
    </section>
    <footer class="footer"><p>© 2026 Makan.Beres.Gas</p><p>Persediaan dapur tercatat rapi ✦</p></footer>
</main>
</body>
</html>
