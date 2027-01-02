<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/koneksi.php";

// Mengambil collection MongoDB
$menuCollection = $conn->selectCollection('menus');
$bahanCollection = $conn->selectCollection('ingredients');

// Menyiapkan pesan notifikasi
$pesan = "";
$jenisPesan = "success";


// Fungsi konversi ID MongoDB
function parseSampahId($id) {
    if (!is_string($id) || trim($id) === "") {
        return null;
    }

    try {
        return new MongoDB\BSON\ObjectId($id);
    } catch (Throwable $e) {
        return null;
    }
}

// Proses Pulihkan atau Hapus Permanen
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $jenis = $_POST["jenis"] ?? "";
    $id = parseSampahId($_POST["id"] ?? "");

    if (!$id || !in_array($jenis, ["menu", "bahan"], true)) {
        $pesan = "Data tidak valid.";
        $jenisPesan = "error";
    } else {
        $collection = ($jenis === "menu")
            ? $menuCollection
            : $bahanCollection;

        try {
            if ($aksi === "pulihkan") {
                $hasil = $collection->updateOne(
                    [
                        '_id' => $id,
                        'deleted_at' => ['$ne' => null]
                    ],
                    [
                        '$set' => ['deleted_at' => null]
                    ]
                );

                if ($hasil->getMatchedCount() === 0) {
                    throw new Exception("Data tidak ditemukan.");
                }

                header("Location: sampah.php?status=pulihkan");
                exit;

            } elseif ($aksi === "hapus_permanen") {
                $data = $collection->findOne([
                    '_id' => $id,
                    'deleted_at' => ['$ne' => null]
                ]);

                if (!$data) {
                    throw new Exception("Data tidak ditemukan.");
                }

                // Menghapus dokumen dari MongoDB
                $collection->deleteOne([
                    '_id' => $id
                ]);

                // Menghapus foto menu jika file masih tersedia
                if ($jenis === "menu" && !empty($data['foto'])) {
                    $lokasiFoto = __DIR__ . "/" . $data['foto'];

                    if (is_file($lokasiFoto)) {
                        unlink($lokasiFoto);
                    }
                }

                header("Location: sampah.php?status=hapus");
                exit;

            } else {
                throw new Exception("Aksi tidak dikenali.");
            }

        } catch (Throwable $e) {
            $pesan = "Proses gagal. Silakan coba kembali.";
            $jenisPesan = "error";
        }
    }
}

// Notifikasi setelah proses berhasil
$status = $_GET["status"] ?? "";

if ($status === "pulihkan") {
    $pesan = "Data berhasil dipulihkan.";
} elseif ($status === "hapus") {
    $pesan = "Data berhasil dihapus permanen.";
}


// Mengambil menu yang sudah dihapus
$daftarMenuSampah = $menuCollection->find(
    [
        'deleted_at' => ['$ne' => null]
    ],
    [
        'sort' => ['deleted_at' => -1]
    ]
)->toArray();

// Mengambil bahan baku yang sudah dihapus
$daftarBahanSampah = $bahanCollection->find(
    [
        'deleted_at' => ['$ne' => null]
    ],
    [
        'sort' => ['deleted_at' => -1]
    ]
)->toArray();

// Menghitung jumlah data yang terhapus
$totalMenuSampah = count($daftarMenuSampah);
$totalBahanSampah = count($daftarBahanSampah);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sampah | Makan.Beres.Gas</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <div class="container sampah-container">
        <a href="index.php" class="sampah-back-button">
            <span>←</span> Kembali
        </a>

        <h1>Tempat Sampah</h1>
        <p>Kelola menu dan bahan baku yang sudah dihapus.</p>

        <?php if ($pesan !== ""): ?>
            <div class="alert <?= htmlspecialchars($jenisPesan) ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <div class="sampah-ringkasan">
            <div class="sampah-card">
                <h3>Menu Terhapus</h3>
                <h2><?= $totalMenuSampah ?></h2>
            </div>

            <div class="sampah-card">
                <h3>Bahan Baku Terhapus</h3>
                <h2><?= $totalBahanSampah ?></h2>
            </div>
        </div>


        <div class="sampah-tabs">
            <button type="button" class="sampah-tab active" onclick="tampilkanSampah('menu')">
                Menu
            </button>

            <button type="button" class="sampah-tab" onclick="tampilkanSampah('bahan')">
                Bahan Baku
            </button>
        </div>

        <div id="sampah-menu" class="sampah-section">

            <h2>Menu yang Dihapus</h2>

            <div class="menu-card-grid">

                <?php if (!empty($daftarMenuSampah)): ?>

                    <?php foreach ($daftarMenuSampah as $m): ?>

                        <article class="menu-card">

                            <div class="menu-card-image">

                                <?php if (!empty($m['foto'])): ?>

                                    <img
                                        src="<?= htmlspecialchars($m['foto']) ?>"
                                        alt="<?= htmlspecialchars($m['nama_menu'] ?? 'Menu') ?>">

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

                                    <form method="post">
                                        <input type="hidden" name="aksi" value="pulihkan">
                                        <input type="hidden" name="jenis" value="menu">
                                        <input type="hidden" name="id"
                                            value="<?= htmlspecialchars((string)$m['_id']) ?>">

                                        <button type="submit" class="edit-button"
                                            onclick="return confirm('Pulihkan menu ini?')">
                                            Pulihkan
                                        </button>
                                    </form>

                                    <form method="post"
                                        onsubmit="return confirm('Hapus menu ini secara permanen?')">

                                        <input type="hidden" name="aksi" value="hapus_permanen">
                                        <input type="hidden" name="jenis" value="menu">
                                        <input type="hidden" name="id"
                                            value="<?= htmlspecialchars((string)$m['_id']) ?>">

                                        <button type="submit" class="delete-button">
                                            Hapus Permanen
                                        </button>

                                    </form>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">
                        Belum ada menu di tempat sampah.
                    </div>

                <?php endif; ?>

            </div>

        </div>

        <div id="sampah-bahan" class="sampah-section" style="display: none;">
            <h2>Bahan Baku yang Dihapus</h2>
            <div class="sampah-bahan-list">

                <?php if (!empty($daftarBahanSampah)): ?>

                    <?php foreach ($daftarBahanSampah as $b): ?>

                        <article class="sampah-bahan-card">

                            <div class="sampah-bahan-info">

                                <h3>
                                    <?= htmlspecialchars($b['nama_bahan'] ?? 'Tanpa nama') ?>
                                </h3>

                                <p>
                                    Stok:
                                    <?= htmlspecialchars((string)($b['stok'] ?? 0)) ?>
                                    <?= htmlspecialchars($b['satuan'] ?? '') ?>
                                </p>

                            </div>

                            <div class="sampah-bahan-actions">

                                <form method="post">
                                    <input type="hidden" name="aksi" value="pulihkan">
                                    <input type="hidden" name="jenis" value="bahan">
                                    <input type="hidden" name="id"
                                        value="<?= htmlspecialchars((string)$b['_id']) ?>">

                                    <button type="submit" class="edit-button"
                                        onclick="return confirm('Pulihkan bahan baku ini?')">
                                        Pulihkan
                                    </button>
                                </form>

                                <form method="post"
                                    onsubmit="return confirm('Hapus bahan baku ini secara permanen?')">

                                    <input type="hidden" name="aksi" value="hapus_permanen">
                                    <input type="hidden" name="jenis" value="bahan">
                                    <input type="hidden" name="id"
                                        value="<?= htmlspecialchars((string)$b['_id']) ?>">

                                    <button type="submit" class="delete-button">
                                        Hapus Permanen
                                    </button>

                                </form>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">
                        Belum ada bahan baku di tempat sampah.
                    </div>

                <?php endif; ?>

            </div>

        </div>
    </div>

<script src="assets/script.js"></script>
</body>
</html>

