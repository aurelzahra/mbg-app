<?php
require_once "koneksi.php";
$pesan = "";
$jenisPesan = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idBahan = (int)($_POST["id_ingredient"] ?? 0);
    $idUser = (int)($_POST["id_user"] ?? 0);
    $jenis = $_POST["jenis_transaksi"] ?? "";
    $jumlah = $_POST["jumlah"] ?? "";
    $ket = trim($_POST["keterangan"] ?? "");

    if ($idBahan <= 0 || $idUser <= 0 || !in_array($jenis, ["masuk", "keluar"], true) || !is_numeric($jumlah) || (float)$jumlah <= 0) {
        $pesan = "Periksa kembali bahan, pengguna, jenis transaksi, dan jumlahnya.";
        $jenisPesan = "error";
    } else {
        if ($jenis === "keluar") {
            $cek = mysqli_prepare($conn, "SELECT stok FROM ingredients WHERE id_ingredient = ?");
            mysqli_stmt_bind_param($cek, "i", $idBahan);
            mysqli_stmt_execute($cek);
            $hasilCek = mysqli_stmt_get_result($cek);
            $dataCek = mysqli_fetch_assoc($hasilCek);
            if (!$dataCek || (float)$dataCek["stok"] < (float)$jumlah) {
                $pesan = "Stok tidak cukup untuk transaksi keluar.";
                $jenisPesan = "error";
            }
        }

        if ($pesan === "") {
            $stmt = mysqli_prepare($conn, "INSERT INTO stock_transaction (id_ingredient, id_user, jenis_transaksi, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iisds", $idBahan, $idUser, $jenis, $jumlah, $ket);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: transaksi_stok.php?status=berhasil");
                exit;
            } else {
                $pesan = "Transaksi gagal disimpan: " . mysqli_error($conn);
                $jenisPesan = "error";
            }
        }
    }
}

if (($_GET["status"] ?? "") === "berhasil") {
    $pesan = "Transaksi berhasil disimpan. Stok bahan telah diperbarui secara otomatis.";
    $jenisPesan = "success";
}

$bahan = mysqli_query($conn, "SELECT id_ingredient, nama_bahan, stok, satuan FROM ingredients ORDER BY nama_bahan");
$users = mysqli_query($conn, "SELECT id_user, nama FROM users ORDER BY nama");
$riwayat = mysqli_query($conn, "SELECT st.*, i.nama_bahan, i.satuan, u.nama FROM stock_transaction st JOIN ingredients i ON st.id_ingredient=i.id_ingredient JOIN users u ON st.id_user=u.id_user ORDER BY st.tanggal_transaksi DESC, st.id_transaction DESC LIMIT 20");
function angkaTransaksi($v) { return number_format((float)$v, 2, ",", "."); }
?> <!-- PASTIKAN TAG INI ADA UNTUK MENUTUP KODE PHP DI ATAS -->

<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Transaksi Stok | MBG</title><link rel="stylesheet" href="assets/style.css"></head>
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
        <a href="bahan.php" class="">Bahan Baku</a>
        <a href="transaksi_stok.php" class="active">Transaksi Stok</a>
    </nav>
    <div class="nav-profile"><div class="profile-avatar">M</div></div>
</header>
<main class="container pantry-page">
    <section class="pantry-hero"><div><p class="eyebrow">PERSEDIAAN / TRANSAKSI</p><h1>Catat pergerakan stok,<br><span>secara otomatis.</span></h1><p class="pantry-description">Setiap transaksi yang disimpan akan memicu Trigger database untuk memperbarui jumlah stok bahan.</p></div></section>
    <?php if ($pesan): ?>
        <div class="notice <?= $jenisPesan === 'error' ? 'notice-error' : 'notice-success' ?>">
            <span>✓</span>
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>
    <section class="pantry-panel">
        <div class="pantry-toolbar"><div><p class="eyebrow">FORM TRANSAKSI</p><h2>Transaksi Stok Baru</h2></div></div>
        <?php if (!$bahan || mysqli_num_rows($bahan) === 0 || !$users || mysqli_num_rows($users) === 0): ?>
            <p class="notice notice-error">Tambahkan data bahan dan pengguna terlebih dahulu sebelum membuat transaksi.</p>
        <?php else: ?>
        <form method="post" action="transaksi_stok.php">
            <div class="form-grid">
                <div class="form-group"><label for="id_ingredient">Pilih Bahan</label><select name="id_ingredient" id="id_ingredient" required><option value="">Pilih bahan</option><?php while ($b = mysqli_fetch_assoc($bahan)): ?><option value="<?= (int)$b["id_ingredient"] ?>"><?= htmlspecialchars($b["nama_bahan"]) ?> — stok <?= angkaTransaksi($b["stok"]) ?> <?= htmlspecialchars($b["satuan"]) ?></option><?php endwhile; ?></select></div>
                <div class="form-group"><label for="id_user">Dicatat oleh</label><select name="id_user" id="id_user" required><option value="">Pilih pengguna</option><?php while ($u = mysqli_fetch_assoc($users)): ?><option value="<?= (int)$u["id_user"] ?>"><?= htmlspecialchars($u["nama"]) ?></option><?php endwhile; ?></select></div>
                <div class="form-group"><label for="jenis_transaksi">Jenis Transaksi</label><select name="jenis_transaksi" id="jenis_transaksi" required><option value="">Pilih jenis</option><option value="masuk">Stok Masuk</option><option value="keluar">Stok Keluar</option></select></div>
                <div class="form-group"><label for="jumlah">Jumlah</label><input type="number" name="jumlah" id="jumlah" min="0.01" step="0.01" placeholder="Misalnya 5" required></div>
                <div class="form-group"><label for="keterangan">Keterangan (opsional)</label><input type="text" name="keterangan" id="keterangan" maxlength="50" placeholder="Misalnya pembelian bahan"></div>
            </div>
            <button type="submit" class="primary-button">Simpan Transaksi</button>
        </form>
        <?php endif; ?>
    </section>
    <section class="pantry-panel">
        <div class="pantry-toolbar"><div><p class="eyebrow">CATATAN AKTIVITAS</p><h2>Riwayat Transaksi Terbaru</h2></div></div>
        <div class="table-wrapper"><table class="pantry-table"><thead><tr><th>Waktu</th><th>Bahan</th><th>Jenis</th><th>Jumlah</th><th>Pengguna</th><th>Keterangan</th></tr></thead><tbody>
        <?php if ($riwayat && mysqli_num_rows($riwayat)>0): while ($r=mysqli_fetch_assoc($riwayat)): ?>
            <tr><td><?= date("d/m/Y H:i", strtotime($r["tanggal_transaksi"])) ?></td><td><strong><?= htmlspecialchars($r["nama_bahan"]) ?></strong></td><td><span class="status <?= $r["jenis_transaksi"]==="masuk" ? "healthy" : "low" ?>"><?= htmlspecialchars(ucfirst($r["jenis_transaksi"])) ?></span></td><td><?= ($r["jenis_transaksi"]==="masuk" ? "+" : "−") . angkaTransaksi($r["jumlah"]) . " " . htmlspecialchars($r["satuan"]) ?></td><td><?= htmlspecialchars($r["nama"]) ?></td><td><?= htmlspecialchars($r["keterangan"] ?? "") ?></td></tr>
        <?php endwhile; else: ?><tr><td colspan="6" class="empty-state">Belum ada transaksi.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
    <footer class="footer"><p>© 2026 Makan.Beres.Gas</p><p>Trigger bekerja di database ✦</p></footer>
</main>
</body>
</html>
