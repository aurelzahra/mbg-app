<?php
require_once "koneksi.php";
$pesan = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama_menu"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    if ($nama === "") {
        $pesan = "Nama menu wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO menu (nama_menu, deskripsi) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $nama, $deskripsi);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: menu.php?status=tambah"); exit;
        } else $pesan = "Menu gagal ditambahkan: " . mysqli_error($conn);
    }
}
if (($_GET["status"] ?? "") === "tambah") $pesan = "Menu berhasil ditambahkan.";
$cari = trim($_GET["cari"] ?? "");
if ($cari !== "") {
    $stmt = mysqli_prepare($conn, "SELECT id_menu, nama_menu, deskripsi FROM menu WHERE nama_menu LIKE ? OR deskripsi LIKE ? ORDER BY nama_menu");
    $pola = "%" . $cari . "%"; mysqli_stmt_bind_param($stmt, "ss", $pola, $pola); mysqli_stmt_execute($stmt); $daftar = mysqli_stmt_get_result($stmt);
} else $daftar = mysqli_query($conn, "SELECT id_menu, nama_menu, deskripsi FROM menu ORDER BY nama_menu");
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
