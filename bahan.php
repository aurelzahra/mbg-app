<?php
require_once "koneksi.php";

$pesan = "";
$jenisPesan = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "tambah_bahan") {
    $nama = trim($_POST["nama_bahan"] ?? "");
    $stok = $_POST["stok"] ?? "";
    $satuan = trim($_POST["satuan"] ?? "");

    if ($nama === "" || !is_numeric($stok) || (float)$stok < 0 || $satuan === "") {
        $pesan = "Mohon isi nama bahan, stok yang valid, dan satuan.";
        $jenisPesan = "error";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO ingredients (nama_bahan, stok, satuan) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sds", $nama, $stok, $satuan);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: bahan.php?status=tambah");
            exit;
        } else {
            $pesan = "Bahan belum berhasil ditambahkan: " . mysqli_error($conn);
            $jenisPesan = "error";
        }
    }
}

if (($_GET["status"] ?? "") === "tambah") {
    $pesan = "Bahan baku berhasil ditambahkan.";
}

$cari = trim($_GET["cari"] ?? "");
if ($cari !== "") {
    $stmt = mysqli_prepare($conn, "SELECT id_ingredient, nama_bahan, stok, satuan FROM ingredients WHERE nama_bahan LIKE ? ORDER BY nama_bahan");
    $pola = "%" . $cari . "%";
    mysqli_stmt_bind_param($stmt, "s", $pola);
    mysqli_stmt_execute($stmt);
    $daftarBahan = mysqli_stmt_get_result($stmt);
} else {
    $daftarBahan = mysqli_query($conn, "SELECT id_ingredient, nama_bahan, stok, satuan FROM ingredients ORDER BY nama_bahan");
}

$totalQ = mysqli_query($conn, "SELECT COUNT(*) AS total FROM ingredients");
$totalBahan = (int)(mysqli_fetch_assoc($totalQ)["total"] ?? 0);
$lowQ = mysqli_query($conn, "SELECT COUNT(*) AS total FROM ingredients WHERE stok <= 5");
$stokRendah = (int)(mysqli_fetch_assoc($lowQ)["total"] ?? 0);
$aman = $totalBahan - $stokRendah;

function angkaBahan($nilai) { return number_format((float)$nilai, 2, ",", "."); }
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
                <?php if ($daftarBahan && mysqli_num_rows($daftarBahan) > 0): ?>
                    <?php while ($b = mysqli_fetch_assoc($daftarBahan)): ?>

                        <?php
                        // Mengubah nama bahan menjadi huruf kecil
                        $namaBahan = strtolower(trim($b['nama_bahan']));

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

                        // Jika nama tidak ditemukan, gunakan ikon default
                        $ikon = $ikonBahan[$namaBahan] ?? '📦';
                        ?>

                        <tr>
                            <td>
                                <div class="ingredient-info">
                                    <div class="ingredient-symbol">
                                        <?= $ikon ?>
                                    </div>

                                    <div>
                                        <h3>
                                        <?= htmlspecialchars($b['nama_bahan']) ?>
                                        </h3>
                                        <p>Persediaan Dapur</p>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <?= angkaBahan($b['stok']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($b['satuan']) ?>
                            </td>

                            <td>
                                <span class="status <?= ((float)$b['stok'] <= 5) ? 'low' : 'healthy' ?>">
                                    <?= ((float)$b['stok'] <= 5) ? 'Perlu dicek' : 'Stok Cukup' ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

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
