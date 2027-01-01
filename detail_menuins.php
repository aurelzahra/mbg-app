<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Mengambil ID resep dari URL
$idResep = $_GET["id"] ?? "";

// Validasi ID resep
if (!ctype_digit($idResep)) {
    die("ID resep tidak valid.");
}

// Mengambil detail resep dari TheMealDB
$urlAPI = "https://www.themealdb.com/api/json/v1/1/lookup.php?i=" . urlencode($idResep);

$context = stream_context_create([
    'http' => [
        'timeout' => 15
    ]
]);

$hasil = @file_get_contents($urlAPI, false, $context);

$dataAPI = $hasil !== false
    ? json_decode($hasil, true)
    : null;

$resep = $dataAPI["meals"][0] ?? null;
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Resep | MBG</title>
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
    </div>
</header>

<main class="container pantry-page">

    <?php if ($resep): ?>

        <section class="pantry-hero">
            <div>
                <p class="eyebrow">DAPUR / INSPIRASI MENU / DETAIL</p>
                <h1>
                    <?= htmlspecialchars($resep["strMeal"]) ?>
                </h1>
                <p class="pantry-description">
                    <?= htmlspecialchars($resep["strArea"] ?: "Asal tidak diketahui") ?>
                    ·
                    <?= htmlspecialchars($resep["strCategory"] ?: "Kategori tidak diketahui") ?>
                </p>
            </div>
        </section>

        <section class="pantry-panel">

            <div class="detail-recipe-image">
                <img
                    src="<?= htmlspecialchars($resep["strMealThumb"]) ?>"
                    alt="<?= htmlspecialchars($resep["strMeal"]) ?>">
            </div>

            <div class="detail-recipe-section">
                <h2>Bahan-Bahan</h2>

                <ul class="detail-ingredient-list">
                    <?php for ($i = 1; $i <= 20; $i++): ?>
                        <?php
                        $bahan = trim($resep["strIngredient" . $i] ?? "");
                        $takaran = trim($resep["strMeasure" . $i] ?? "");
                        ?>

                        <?php if ($bahan !== ""): ?>
                            <li>
                                <span><?= htmlspecialchars($bahan) ?></span>
                                <span><?= htmlspecialchars($takaran) ?></span>
                            </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                </ul>

            </div>

            <div class="detail-recipe-section">
                <h2>Langkah-Langkah Memasak</h2>

                <p>
                    <?= nl2br(htmlspecialchars($resep["strInstructions"] ?? "Langkah memasak belum tersedia.")) ?>
                </p>
            </div>    

            <?php if (!empty($resep["strYoutube"])): ?>
                <p>
                    <a 
                        href="<?= htmlspecialchars($resep["strYoutube"]) ?>" 
                        target="_blank"
                        rel="noopener noreferrer"
                        class="detail-video-button">
                        ▶ Tonton Video Tutorial
                    </a>
                </p>
            <?php endif; ?>

        </section>

    <?php else: ?>

        <div class="empty-state">
            Detail resep tidak ditemukan atau API sedang tidak dapat diakses.
        </div>

    <?php endif; ?>

    <a href="inspirasi_menu.php" class="detail-back-button">
        ← Kembali 
    </a>

    <footer class="footer">
        <p>© 2026 Makan.Beres.Gas</p>
        <p>Inspirasi menu dapur ✦</p>
    </footer>

</main>

</body>
</html>
