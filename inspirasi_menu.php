<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Fungsi untuk mengambil data dari TheMealDB API
function ambilDataAPI($url) {
    $context = stream_context_create([
        'http' => [
            'timeout' => 15
        ]
    ]);

    $hasil = @file_get_contents($url, false, $context);

    if ($hasil === false) {
        return null;
    }

    return json_decode($hasil, true);
}

// Mengambil negara yang dipilih
$negaraDipilih = $_GET['negara'] ?? '';

// Mengambil resep berdasarkan negara
if ($negaraDipilih !== '') {
    $urlAPI = "https://www.themealdb.com/api/json/v1/1/filter.php?a=" . urlencode($negaraDipilih);
} else {
    $urlAPI = "https://www.themealdb.com/api/json/v1/1/search.php?f=a";
}

$dataAPI = ambilDataAPI($urlAPI);

// Memeriksa apakah API gagal diakses
$apiGagal = ($dataAPI === null);


$daftarResep = $dataAPI['meals'] ?? [];

// Mengambil daftar negara dari TheMealDB
$urlNegara = "https://www.themealdb.com/api/json/v1/1/list.php?a=list";

$dataNegara = ambilDataAPI($urlNegara);

$daftarNegara = $dataNegara['meals'] ?? [];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inspirasi Menu | MBG</title>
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
            <a href="index.php">Dashboard</a>
            <a href="menu.php">Menu</a>
            <a href="inspirasi_menu.php" class="active">Inspirasi Menu</a>
            <a href="bahan.php">Bahan Baku</a>
            <a href="transaksi_stok.php">Transaksi Stok</a>
        </nav>

        <div class="nav-profile">
            <div class="profile-avatar">
                <?= htmlspecialchars(strtoupper(substr($_SESSION["nama"] ?? "U", 0, 1))) ?>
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
                <p class="eyebrow">DAPUR / INSPIRASI MENU</p>
                <h1>Temukan ide menu,<br>
                    <span>dari berbagai negara.</span>
                </h1>
                <p class="pantry-description">
                    Jelajahi berbagai resep makanan untuk inspirasi
                    pengembangan menu katering.
                </p>
            </div>
        </section>

        <section class="pantry-panel">

            <div class="pantry-toolbar">
                <div>
                    <p class="eyebrow">REFERENSI MASAKAN</p>
                    <h2>Daftar Inspirasi Menu</h2>
                    <form method="get" class="inspiration-filter">
                        <label for="negara">Pilih Asal Masakan</label>

                        <select name="negara" id="negara" onchange="this.form.submit()">
                            <option value="">Semua Negara</option>
                            <?php foreach ($daftarNegara as $negara): ?>
                                <option 
                                    value="<?= htmlspecialchars($negara['strArea']) ?>"
                                    <?= $negaraDipilih === $negara['strArea'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($negara['strArea']) ?> 
                                </option> 
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>

            <div class="menu-card-grid">

                <?php if ($apiGagal): ?>
                    <div class="empty-state">
                        <h3>Gagal Mengakses API</h3>
                        <p>Maaf, kami tidak dapat mengambil data resep saat ini. Silakan coba lagi nanti.</p>
                    </div>
                <?php elseif (!empty($daftarResep)): ?>

                    <?php foreach ($daftarResep as $resep): ?>

                        <a href="detail_menuins.php?id=<?= urlencode($resep['idMeal']) ?>" class="inspiration-card-link">
                            <article class="menu-card">

                                <div class="menu-card-image">
                                    <img
                                        src="<?= htmlspecialchars($resep['strMealThumb']) ?>"
                                        alt="<?= htmlspecialchars($resep['strMeal']) ?>"
                                        loading="lazy">
                                </div>

                                <div class="menu-card-content">

                                    <h3>
                                        <?= htmlspecialchars($resep['strMeal']) ?>
                                    </h3>

                                    <p>
                                        Asal masakan:
                                        <?= htmlspecialchars($resep['strArea'] ?: 'Tidak diketahui') ?>
                                    </p>

                                </div>

                            </article>

                        </a>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">
                        <h3>Resep Tidak Ditemukan</h3>
                        <p>
                            Belum ada resep untuk negara yang dipilih. Silahkan pilih negara lain.
                        </p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

        <footer class="footer">
            <p>© 2026 Makan.Beres.Gas</p>
            <p>Inspirasi menu dapur ✦</p>
        </footer>

    </main>

</body>
</html>

