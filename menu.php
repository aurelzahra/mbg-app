<?php
require_once __DIR__ . "/koneksi.php";

$pesan = "";
$jenisPesan = "success";

$menuCollection = $db->selectCollection('menus');

// Proses tambah menu
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama_menu"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");

    if ($nama === "") {
        $pesan = "Nama menu wajib diisi.";
        $jenisPesan = "error";
    } else {
        try {
            $menuCollection->insertOne([
                'nama_menu' => $nama,
                'deskripsi' => $deskripsi,
                'foto' => null,
                'deleted_at' => null,
                'created_at' => new MongoDB\BSON\UTCDateTime()
            ]);

            header("Location: menu.php?status=tambah");
            exit;
        } catch (Throwable $e) {
            $pesan = "Menu gagal ditambahkan.";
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

<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Menu | MBG</title><link rel="stylesheet" href="assets/style.css"></head><body>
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
        <a href="menu.php" class="active">Menu</a>
        <a href="bahan.php" class="">Bahan Baku</a>
        <a href="transaksi_stok.php" class="">Transaksi Stok</a>
    </nav>
    <div class="nav-profile"><div class="profile-avatar">M</div></div>
</header>
<main class="container pantry-page">
<section class="pantry-hero"><div><p class="eyebrow">DAPUR / DAFTAR MENU</p><h1>Menu pilihan,<br><span>siap disajikan.</span></h1><p class="pantry-description">Kelola nama dan deskripsi menu yang tersedia di Makan.Beres.Gas.</p></div></section>
<?php if ($pesan): ?><div class="notice notice-success"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
<section class="pantry-panel"><div class="pantry-toolbar"><div><p class="eyebrow">DATA MENU</p><h2>Daftar Menu</h2></div><form class="search-box" method="get"><span>⌕</span><input type="search" name="cari" placeholder="Cari menu..." value="<?= htmlspecialchars($cari) ?>"><button class="search-submit" type="submit">Cari</button></form></div>
<div class="table-wrapper"><table class="pantry-table"><thead><tr><th>Nama Menu</th><th>Deskripsi</th></tr></thead><tbody>
<?php if ($daftar && mysqli_num_rows($daftar)>0): while($m=mysqli_fetch_assoc($daftar)): ?><tr><td><strong><?= htmlspecialchars($m["nama_menu"]) ?></strong></td><td><?= nl2br(htmlspecialchars($m["deskripsi"] ?? "")) ?></td></tr><?php endwhile; else: ?><tr><td colspan="2" class="empty-state">Menu tidak ditemukan.</td></tr><?php endif; ?>
</tbody></table></div></section>
<section class="add-ingredient-panel" style="display:block;"><div class="pantry-toolbar"><div><p class="eyebrow">FORM DATA</p><h2>Tambah Menu</h2></div></div><form method="post"><div class="form-grid"><div class="form-group"><label for="nama_menu">Nama Menu</label><input id="nama_menu" name="nama_menu" maxlength="100" required placeholder="Contoh: Menu Spesial Hari Ini"></div><div class="form-group"><label for="deskripsi">Deskripsi Menu</label><textarea id="deskripsi" name="deskripsi" rows="4" placeholder="Tuliskan komposisi atau penjelasan menu"></textarea></div></div><button class="primary-button" type="submit">Simpan Menu</button></form></section>
<footer class="footer"><p>© 2026 Makan.Beres.Gas</p><p>Menu dapur MBG ✦</p></footer></main></body></html>
