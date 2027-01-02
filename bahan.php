<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/koneksi.php';

$pesan = "";
$jenisPesan = "success";

// Mengambil collection bahan baku
$bahanCollection = $conn->selectCollection('ingredients');

// Fungsi format angka
function angkaBahan($nilai) {
    return number_format((float)$nilai, 2, ",", ".");
}

//Helper konversi ObjectId secara aman
function parseObjectId($id) {
    if(!is_string($id) || trim($id) === "") {
        return null;
    }
    try{
        return new MongoDB\BSON\ObjectId($id);
    } catch (throwable $e) {
        return null;
    }
}

$activeFilter = [
    '$or' => [
        ['deleted_at'=> null],
        ['deleted_at'=>['$exists'=> false]]
    ],
];

// Proses tambah bahan baku
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    if ($aksi === "tambah_bahan") {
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
            // Mengecek apakah nama bahan sudah terdaftar
            $bahanDuplikat = $bahanCollection->findOne([
                'nama_bahan' => new MongoDB\BSON\Regex(
                    '^' . preg_quote($nama, '/') . '$',
                    'i'
                ),
                '$or' => [
                    ['deleted_at' => null],
                    ['deleted_at' => ['$exists' => false]]
                ]
            ]);

            if ($bahanDuplikat) {
                $pesan = "Bahan dengan nama tersebut sudah terdaftar.";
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

    } elseif ($aksi === "edit_bahan") {
        $oid = parseObjectId($_POST["id"] ?? "");
        $nama = trim($_POST["nama_bahan"] ?? "");
        $stok = $_POST["stok"] ?? "";
        $satuan = trim($_POST["satuan"] ?? "");

        if (
            !$oid ||
            $nama === "" ||
            !is_numeric($stok) ||
            (float)$stok < 0 ||
            $satuan === ""
        ) {
            $pesan = "Data edit tidak valid. Periksa nama bahan, stok, dan satuan.";
            $jenisPesan = "error";
        } else {
            try {
                $bahanCollection->updateOne(
                    ['_id' => $oid],
                    ['$set' => [
                        'nama_bahan' => $nama,
                        'stok' => (float)$stok,
                        'satuan' => $satuan,
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]]
                );

                header("Location: bahan.php?status=edit");
                exit;
            } catch (Throwable $e) {
                $pesan = "Bahan belum berhasil diperbarui.";
                $jenisPesan = "error";
            }
        }
    } elseif ($aksi === "hapus_bahan") {
        $oid = parseObjectId($_POST["id"] ?? "");

        if (!$oid) {
            $pesan = "ID bahan baku tidak valid untuk dihapus.";
            $jenisPesan = "error";
        } else {
            try {
                // Soft delete: isi deleted_at, dokumen tetap ada di MongoDB
                $bahanCollection->updateOne(
                    ['_id' => $oid],
                    ['$set' => [
                        'deleted_at' => new MongoDB\BSON\UTCDateTime()
                    ]]
                );

                header("Location: bahan.php?status=hapus");
                exit;
            } catch (Throwable $e) {
                $pesan = "Bahan belum berhasil dihapus.";
                $jenisPesan = "error";
            }
        }
    }
} 

// Pesan notofikasi setelah redirect
$status = $_GET["status"] ?? "";
if ($status === "tambah") {
    $pesan = "Bahan berhasil ditambahkan.";
} elseif ($status === "edit") {
    $pesan = "Bahan berhasil diperbarui.";
} elseif ($status === "hapus") {
    $pesan = "Bahan berhasil dihapus.";
}

//Data bahan yang sedang diedit
$Bahanedit = null;
$editOid = parseObjectId($_GET["edit"] ?? "");
if ($editOid) {
    $Bahanedit = $bahanCollection->findOne([
        '_id' => $editOid,
        'deleted_at' => null
    ]);
}

$nilaiNamaForm = $Bahanedit['nama_bahan'] ?? ($_POST['nama_bahan']) ?? '';
$nilaiStokForm = isset($Bahanedit['stok']) ? (string)$Bahanedit['stok'] : ($_POST['stok'] ?? '');
$nilaiSatuanForm = $Bahanedit['satuan'] ?? ($_POST['satuan'] ?? '');
$daftarSatuan = ['Kg', 'Gram', 'Liter', 'Butir', 'Buah', 'Pcs'];

// Fitur pencarian bahan
$cari = trim($_GET["cari"] ?? "");

$filterBahan = $activeFilter;

if ($cari !== "") {
    $filterBahan = [
        '$and' => [
            $activeFilter,
            ['nama_bahan' => new MongoDB\BSON\Regex(preg_quote($cari),'i')]
        ],
    ];
}

// Mengambil daftar bahan
$daftarBahan = $bahanCollection->find(
    $filterBahan,
    [
        'sort' => ['nama_bahan' => 1]
    ]
)->toArray();

// Menghitung total bahan
$totalBahan = $bahanCollection->countDocuments($activeFilter);

// Menghitung stok rendah
$stokRendah = $bahanCollection->countDocuments([
    '$and' => [
        $activeFilter,
        ['stok' => ['$lte' => 5]]
    ]
]);

// Menghitung stok aman
$aman = $totalBahan - $stokRendah;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bahan Baku | MBG</title>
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
        <a href="index.php" class="">Dashboard</a>
        <a href="menu.php" class="">Menu</a>
        <a href="inspirasi_menu.php" class="">Inspirasi Menu</a>
        <a href="bahan.php" class="active">Bahan Baku</a>
        <a href="transaksi_stok.php" class="">Transaksi Stok</a>
    </nav>

    <div class="nav-profile">
        <div class="profile-avatar">
            <?= strtoupper(substr($_SESSION["nama"] ?? "U", 0, 1)) ?>
        </div>

        <div class="profile-actions">
            <a href="sampah.php" class="profile-action trash-button" title="Tempat Sampah">
                <svg viewBox="0 0 24 24" width="19" height="19"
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

<main class="container pantry-page">
    <section class="pantry-hero">
        <div><p class="eyebrow">DAPUR / PERSEDIAAN</p><h1>Kelola bahan baku,<br><span>lebih mudah.</span></h1><p class="pantry-description">Data bahan di bawah diambil langsung dari database MBG. Tambahkan, ubah, hapus, atau cari bahan yang sudah tercatat.</p></div>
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
                <thead><tr><th>Nama Bahan</th><th>Stok Tersedia</th><th>Satuan</th><th>Status</th><th>Aksi</th></tr></thead>

                <tbody>
                    <?php if (!empty($daftarBahan)): ?>
                        <?php foreach ($daftarBahan as $b): ?>

                            <?php
                            $idStr = (string)$b['_id'];

                            // Mengubah nama bahan menjadi huruf kecil
                            $namaBahan = strtolower(trim($b['nama_bahan'] ?? ''));

                            // Daftar ikon berdasarkan nama bahan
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

                                <td>
                                    <div style="display:flex; align-items:center; gap:10px;">

                                        <!-- TOMBOL EDIT -->
                                        <a href="bahan.php?edit=<?= urlencode($idStr) ?>#formBahan"
                                        style="
                                            display:inline-block;
                                            padding:9px 16px;
                                            background:#242624;
                                            color:#ff9a50;
                                            border:1px solid #ff6b1a;
                                            border-radius:7px;
                                            text-decoration:none;
                                            font-size:12px;
                                            font-weight:bold;
                                            cursor:pointer;
                                        ">
                                            Edit
                                        </a>

                                        <!-- TOMBOL HAPUS -->
                                        <form method="post"
                                            action="bahan.php"
                                            style="display:inline;"
                                            onsubmit="return confirm('Hapus bahan ini?');">

                                            <input type="hidden" name="aksi" value="hapus_bahan">

                                            <input type="hidden" name="id"
                                                value="<?= htmlspecialchars($idStr) ?>">

                                            <button type="submit"
                                                    style="
                                                        display:inline-block;
                                                        padding:9px 16px;
                                                        background:#3a211f;
                                                        color:#ff7770;
                                                        border:1px solid #e74c3c;
                                                        border-radius:7px;
                                                        font-size:12px;
                                                        font-weight:bold;
                                                        cursor:pointer;
                                                        appearance:none;
                                                        -webkit-appearance:none;
                                                    ">
                                                Hapus
                                            </button>

                                        </form>

                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                Bahan tidak ditemukan. Kamu bisa menambahkannya melalui form di bawah.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>
        <div class="table-footer"><p>Menampilkan data bahan dari database</p><p><?= $totalBahan ?> jenis bahan tercatat</p></div>
    </section>

    <!-- FORM TAMBAH BAHAN --> 
    <section class="add-ingredient-panel" id="formBahan" style="display:block;">
        <div class="pantry-toolbar"><div><p class="eyebrow">FORM DATA</p><h2><?= $Bahanedit ? 'Edit Bahan Baku' : 'Tambah Bahan Baku' ?></h2></div></div>
        <form method="post" action="bahan.php<?= $Bahanedit ? '?edit=' . urlencode((string)$Bahanedit['_id']) : '' ?>">
            <input type="hidden" name="aksi" value="<?= $Bahanedit ? 'edit_bahan' : 'tambah_bahan' ?>">
            <?php if ($Bahanedit): ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$Bahanedit['_id']) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group"><label for="nama_bahan">Nama Bahan</label><input type="text" id="nama_bahan" name="nama_bahan" placeholder="Contoh: Cabai Merah" maxlength="100" value="<?= htmlspecialchars($nilaiNamaForm) ?>" required></div>
                <div class="form-group"><label for="stok">Stok <?= $Bahanedit ? 'Tersedia' : 'Awal' ?></label><input type="number" id="stok" name="stok" min="0" step="0.01" placeholder="Contoh: 10" value="<?= htmlspecialchars($nilaiStokForm) ?>" required></div>
                <div class="form-group">
                    <label for="satuan">Satuan</label>
                    <select id="satuan" name="satuan" required>
                        <option value="">Pilih satuan</option>
                        <?php foreach ($daftarSatuan as $opsiSatuan): ?>
                            <option value="<?= htmlspecialchars($opsiSatuan) ?>" <?= $nilaiSatuanForm === $opsiSatuan ? 'selected' : '' ?>><?= htmlspecialchars($opsiSatuan) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="primary-button"><?= $Bahanedit ? 'Simpan Perubahan' : 'Simpan Bahan' ?></button>
            <?php if ($Bahanedit): ?>
                
            <a href="bahan.php"
            style="
                display:inline-flex;
                align-items:center;
                justify-content:center;
                padding:13px 20px;
                margin-left:10px;
                background:#242624;
                color:#b8b8b8;
                border:1px solid #555b55;
                border-radius:8px;
                text-decoration:none;
                font-size:12px;
                font-weight:bold;
                cursor:pointer;
                transition:0.2s ease;
            ">
                Batal
            </a>

            <?php endif; ?>
        </form>
    </section>
    <footer class="footer"><p>© 2026 Makan.Beres.Gas</p><p>Persediaan dapur tercatat rapi ✦</p></footer>
</main>
</body>
</html>