<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/koneksi.php";

$pesan = "";
$jenisPesan = "success";

$menuCollection = $conn->selectCollection('menus');
// Proses hapus menu (Soft Delete)
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") === "hapus_menu"
) {
    $idMenu = $_POST["id_menu"] ?? "";

    try {
        $objectId = new MongoDB\BSON\ObjectId($idMenu);

        $hasilHapus = $menuCollection->updateOne(
            ['_id' => $objectId],
            [
                '$set' => [
                    'deleted_at' => new MongoDB\BSON\UTCDateTime()
                ]
            ]
        );

        if ($hasilHapus->getModifiedCount() === 0) {
            throw new Exception("Menu tidak ditemukan.");
        }

        header("Location: menu.php?status=hapus");
        exit;

    } catch (Throwable $e) {
        $pesan = "Menu gagal dihapus.";
        $jenisPesan = "error";
    }
}

// Proses tambah menu dan upload foto
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") !== "hapus_menu"
) {

    $nama = trim($_POST["nama_menu"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");

    $foto = $_FILES["foto"] ?? null;

    if ($nama === "") {
        $pesan = "Nama menu wajib diisi.";
        $jenisPesan = "error";
    } elseif (!$foto || $foto["error"] !== UPLOAD_ERR_OK) {
        $pesan = "Foto menu wajib dipilih.";
        $jenisPesan = "error";
    } elseif ($foto["size"] > 2 * 1024 * 1024) {
        $pesan = "Ukuran foto maksimal 2 MB.";
        $jenisPesan = "error";
    } else {

        try {
            // Memeriksa jenis file sebenarnya
            $mime = (new finfo(FILEINFO_MIME_TYPE))
                ->file($foto["tmp_name"]);

            $formatFoto = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatFoto[$mime])) {
                throw new Exception("Format foto harus JPG, PNG, atau WEBP.");
            }

            // Membuat nama file unik
            $namaFile = bin2hex(random_bytes(16))
                . "." . $formatFoto[$mime];

            $folderFoto = __DIR__ . "/image/menu/";

            if (!is_dir($folderFoto)) {
                mkdir($folderFoto, 0755, true);
            }

            $lokasiFoto = $folderFoto . $namaFile;
            $pathFoto = "image/menu/" . $namaFile;

            // Memindahkan foto ke folder project
            if (!move_uploaded_file($foto["tmp_name"], $lokasiFoto)) {
                throw new Exception("Foto gagal disimpan.");
            }

            // Menyimpan informasi menu ke MongoDB
            $menuCollection->insertOne([
                'nama_menu' => $nama,
                'deskripsi' => $deskripsi,
                'foto' => $pathFoto,
                'deleted_at' => null,
                'created_at' => new MongoDB\BSON\UTCDateTime()
            ]);

            header("Location: menu.php?status=tambah");
            exit;
        } catch (Throwable $e) {
            if (isset($lokasiFoto) && file_exists($lokasiFoto)) {
                unlink($lokasiFoto);
            }

            $pesan = $e->getMessage();
            $jenisPesan = "error";
        }
    }
}


// Pesan setelah berhasil menambahkan menu
if (($_GET["status"] ?? "") === "tambah") {
    $pesan = "Menu berhasil ditambahkan.";
}

// Proses pencarian menu
$cari = trim($_GET["cari"] ?? "");

$filterMenu = [
    'deleted_at' => null
];

if ($cari !== "") {
    $filterMenu['$or'] = [
        ['nama_menu' => new MongoDB\BSON\Regex(preg_quote($cari), 'i')],
        ['deskripsi' => new MongoDB\BSON\Regex(preg_quote($cari), 'i')]
    ];
}

// Mengambil daftar menu
$daftar = $menuCollection->find(
    $filterMenu,
    ['sort' => ['nama_menu' => 1]]
)->toArray();

// Menghitung jumlah menu
$totalMenu = $menuCollection->countDocuments([
    'deleted_at' => null
]);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu | MBG</title>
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
            <a href="menu.php" class="active">Menu</a>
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
            <div>
                <p class="eyebrow">DAPUR / DAFTAR MENU</p>
                <h1>Menu pilihan,<br><span>siap disajikan.</span></h1>
                <p class="pantry-description">Kelola nama dan deskripsi menu yang tersedia di Makan.Beres.Gas.</p>
            </div>
        </section>
        <?php if ($pesan): ?><div class="notice notice-success"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <section class="pantry-panel">
            <div class="pantry-toolbar">
                <div>
                    <p class="eyebrow">DATA MENU</p>
                    <h2>Daftar Menu</h2>
                </div>
                <form class="search-box" method="get"><span>⌕</span><input type="search" name="cari" placeholder="Cari menu..." value="<?= htmlspecialchars($cari) ?>"><button class="search-submit" type="submit">Cari</button></form>
            </div>

            <div class="menu-card-grid">

                <?php if (!empty($daftar)): ?>

                    <?php foreach ($daftar as $m): ?>

                        <article class="menu-card">

                            <div class="menu-card-image">

                                <?php if (!empty($m['foto'])): ?>

                                    <img
                                        src="<?= htmlspecialchars($m['foto']) ?>"
                                        alt="<?= htmlspecialchars($m['nama_menu']) ?>">

                                <?php else: ?>

                                    <div class="menu-image-placeholder">
                                        🍽️
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="menu-card-content">

                                <h3>
                                    <?= htmlspecialchars($m['nama_menu'] ?? 'Tanpa nama') ?>
                                </h3>

                                <p>
                                    <?= htmlspecialchars(
                                        $m['deskripsi'] ?? 'Belum ada deskripsi menu.'
                                    ) ?>
                                </p>

                                <div class="menu-card-actions">
                                    <a href="edit_menu.php?id=<?= urlencode((string)$m['_id']) ?>" class="edit-button">
                                        Edit 
                                    </a>

                                    <form method="post" onsubmit="return confirm('Yakin ingin menghapus menu ini?')">
                                        <input type="hidden" name="aksi" value="hapus_menu">

                                        <input
                                            type="hidden"
                                            name="id_menu"
                                            value="<?= htmlspecialchars((string)$m['_id']) ?>"
                                        >

                                        <button type="submit" class="delete-button">
                                            Hapus
                                        </button>
                                    </form>
                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">
                        Menu belum tersedia. Silakan tambahkan menu melalui form di bawah.
                    </div>

                <?php endif; ?>

            </div>
        </section>

        <section class="add-ingredient-panel" style="display:block;">
            <div class="pantry-toolbar">
                <div>
                    <p class="eyebrow">FORM DATA</p>
                    <h2>Tambah Menu</h2>
                </div>
            </div>
            <form method="post" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group"><label for="nama_menu">Nama Menu</label><input id="nama_menu" name="nama_menu" maxlength="100" required placeholder="Contoh: Menu Spesial Hari Ini"></div>
                    <div class="form-group"><label for="deskripsi">Deskripsi Menu</label><textarea id="deskripsi" name="deskripsi" rows="4" placeholder="Tuliskan komposisi atau penjelasan menu"></textarea></div>
                    <div class="form-group">
                        <label for="foto">Foto Menu</label>
                        <input
                            type="file"
                            id="foto"
                            name="foto"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >
                    </div>
                </div><button class="primary-button" type="submit">Simpan Menu</button>
            </form>
        </section>
        <footer class="footer">
            <p>© 2026 Makan.Beres.Gas</p>
            <p>Menu dapur MBG ✦</p>
        </footer>
    </main>
    <script src="assets/script.js"></script>

</body>

</html>