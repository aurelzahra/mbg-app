<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/koneksi.php';

$pesan = "";
$jenisPesan = "success";

$bahanCollection = $conn->selectCollection('ingredients');
$riwayatCollection = $conn->selectCollection('stock_transactions');

function angkaTransaksi($nilai) {
    return number_format((float)$nilai, 2, ",", ".");
}

function parseObjectId($id) {
    if (!is_string($id) || trim($id) === "") {
        return null;
    }
    try {
        return new MongoDB\BSON\ObjectId($id);
    } catch (Throwable $e) {
        return null;
    }
}

$activeFilter = [
    '$or' => [
        ['deleted_at' => null],
        ['deleted_at' => ['$exists' => false]],
    ],
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idBahan = trim($_POST["id_ingredient"] ?? "");
    $oidBahan = parseObjectId($idBahan);
    $dicatatOleh = $_SESSION["nama"] ?? "Pengguna";
    $jenis = $_POST["jenis_transaksi"] ?? "";
    $jumlah = $_POST["jumlah"] ?? "";
    $ket = trim($_POST["keterangan"] ?? "");

    if (
        !$oidBahan ||
        $dicatatOleh === "" ||
        !in_array($jenis, ["masuk", "keluar"], true) ||
        !is_numeric($jumlah) ||
        (float)$jumlah <= 0 ||
        mb_strlen($ket) > 50
    ) {
        $pesan = "Periksa kembali bahan, nama pencatat, jenis transaksi, dan jumlahnya.";
        $jenisPesan = "error";
    } else {
        $bahan = $bahanCollection->findOne([
            '_id' => $oidBahan,
            '$and' => [$activeFilter],
        ]);

        if (!$bahan) {
            $pesan = "Bahan baku tidak ditemukan atau sudah dihapus.";
            $jenisPesan = "error";
        } else {
            $stokLama = (float)($bahan['stok'] ?? 0);
            $qty = (float)$jumlah;
            $stokBaru = ($jenis === "masuk") ? ($stokLama + $qty) : ($stokLama - $qty);

            if ($jenis === "keluar" && $stokBaru < 0) {
                $pesan = "Stok tidak cukup untuk transaksi keluar.";
                $jenisPesan = "error";
            } else {
                try {
                    // Perbarui stok bahan di collection ingredients
                    $bahanCollection->updateOne(
                        ['_id' => $oidBahan],
                        ['$set' => [
                            'stok' => $stokBaru,
                            'updated_at' => new MongoDB\BSON\UTCDateTime(),
                        ]]
                    );

                    // Simpan riwayat transaksi ke collection stock_transactions
                    $riwayatCollection->insertOne([
                        'ingredient_id' => $oidBahan,
                        'nama_bahan' => (string)($bahan['nama_bahan'] ?? ''),
                        'satuan' => (string)($bahan['satuan'] ?? ''),
                        'dicatat_oleh' => $dicatatOleh,
                        'jenis_transaksi' => $jenis,
                        'jumlah' => $qty,
                        'stok_sebelum' => $stokLama,
                        'stok_sesudah' => $stokBaru,
                        'keterangan' => $ket,
                        'tanggal_transaksi' => new MongoDB\BSON\UTCDateTime(),
                    ]);

                    header("Location: transaksi_stok.php?status=berhasil");
                    exit;
                } catch (Throwable $e) {
                    $pesan = "Transaksi gagal disimpan.";
                    $jenisPesan = "error";
                }
            }
        }
    }
}

if (($_GET["status"] ?? "") === "berhasil") {
    $pesan = "Transaksi berhasil disimpan dan stok bahan telah diperbarui.";
    $jenisPesan = "success";
}

$daftarBahan = $bahanCollection->find(
    $activeFilter,
    ['sort' => ['nama_bahan' => 1]]
)->toArray();

$riwayat = $riwayatCollection->find(
    [],
    ['sort' => ['tanggal_transaksi' => -1], 'limit' => 20]
)->toArray();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Stok | MBG</title>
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
        <a href="bahan.php" class="">Bahan Baku</a>
        <a href="transaksi_stok.php" class="active">Transaksi Stok</a>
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
            <p class="eyebrow">PERSEDIAAN / TRANSAKSI</p>
            <h1>Catat pergerakan stok,<br><span>secara otomatis.</span></h1>
            <p class="pantry-description">Setiap transaksi yang disimpan akan memperbarui jumlah stok bahan dan mencatat riwayatnya di MongoDB.</p>
        </div>
    </section>

    <?php if ($pesan): ?>
        <div class="notice <?= $jenisPesan === 'error' ? 'notice-error' : 'notice-success' ?>">
            <span><?= $jenisPesan === 'error' ? '!' : '✓' ?></span>
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="pantry-panel">
        <div class="pantry-toolbar">
            <div><p class="eyebrow">FORM TRANSAKSI</p><h2>Transaksi Stok Baru</h2></div>
        </div>
        <?php if (empty($daftarBahan)): ?>
            <p class="notice notice-error">Tambahkan data bahan terlebih dahulu di halaman Bahan Baku sebelum membuat transaksi.</p>
        <?php else: ?>
        <form method="post" action="transaksi_stok.php">
            <div class="form-grid">
                <div class="form-group">
                    <label for="id_ingredient">Pilih Bahan</label>
                    <select name="id_ingredient" id="id_ingredient" required>
                        <option value="">Pilih bahan</option>
                        <?php foreach ($daftarBahan as $b): ?>
                            <option value="<?= htmlspecialchars((string)$b['_id']) ?>">
                                <?= htmlspecialchars($b['nama_bahan'] ?? 'Tanpa nama') ?> — stok <?= angkaTransaksi($b['stok'] ?? 0) ?> <?= htmlspecialchars($b['satuan'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="jenis_transaksi">Jenis Transaksi</label>
                    <select name="jenis_transaksi" id="jenis_transaksi" required>
                        <option value="">Pilih jenis</option>
                        <option value="masuk">Stok Masuk</option>
                        <option value="keluar">Stok Keluar</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="jumlah">Jumlah</label>
                    <input type="number" name="jumlah" id="jumlah" min="0.01" step="0.01" placeholder="Misalnya 5" required>
                </div>
                <div class="form-group">
                    <label for="keterangan">Keterangan (opsional)</label>
                    <input type="text" name="keterangan" id="keterangan" maxlength="50" placeholder="Misalnya pembelian bahan">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="primary-button">Simpan Transaksi</button>
            </div>
        </form>
        <?php endif; ?>
    </section>

    <section class="pantry-panel">
        <div class="pantry-toolbar">
            <div><p class="eyebrow">CATATAN AKTIVITAS</p><h2>Riwayat Transaksi Terbaru</h2></div>
        </div>
        <div class="table-wrapper">
            <table class="pantry-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Bahan</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Dicatat oleh</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($riwayat)): ?>
                    <?php foreach ($riwayat as $r): ?>
                        <?php
                        $waktu = "-";
                        if (isset($r["tanggal_transaksi"]) && $r["tanggal_transaksi"] instanceof MongoDB\BSON\UTCDateTime) {
                            $waktu = $r["tanggal_transaksi"]
                                ->toDateTime()
                                ->setTimezone(new DateTimeZone("Asia/Jakarta"))
                                ->format("d/m/Y H:i");
                        }
                        $jenisTrx = $r["jenis_transaksi"] ?? "masuk";
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($waktu) ?></td>
                            <td><strong><?= htmlspecialchars($r["nama_bahan"] ?? "-") ?></strong></td>
                            <td>
                                <span class="status <?= $jenisTrx === "masuk" ? "healthy" : "low" ?>">
                                    <?= htmlspecialchars(ucfirst($jenisTrx)) ?>
                                </span>
                            </td>
                            <td>
                                <?= ($jenisTrx === "masuk" ? "+" : "−") . angkaTransaksi($r["jumlah"] ?? 0) . " " . htmlspecialchars($r["satuan"] ?? "") ?>
                            </td>
                            <td><?= htmlspecialchars($r["dicatat_oleh"] ?? "-") ?></td>
                            <td><?= htmlspecialchars($r["keterangan"] ?? "") ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="empty-state">Belum ada transaksi.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <footer class="footer"><p>© 2026 Makan.Beres.Gas</p><p>Riwayat tersimpan di MongoDB ✦</p></footer>
</main>
</body>
</html>
