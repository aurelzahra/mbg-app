<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/koneksi.php";

$menuCollection = $conn->selectCollection('menus');

$idMenu = $_POST['id_menu'] ?? $_GET['id'] ?? '';

try {
    $objectId = new MongoDB\BSON\ObjectId($idMenu);

    // Proses menyimpan perubahan menu
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $nama = trim($_POST["nama_menu"] ?? "");
        $deskripsi = trim($_POST["deskripsi"] ?? "");

        if ($nama === "" || $deskripsi === "") {
            throw new Exception("Nama dan deskripsi wajib diisi.");
        }

        $dataUpdate = [
            'nama_menu' => $nama,
            'deskripsi' => $deskripsi
        ];

        // Jika admin memilih foto baru
        if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                throw new Exception("Upload foto gagal.");
            }

            if ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
                throw new Exception("Ukuran foto maksimal 2 MB.");
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES["foto"]["tmp_name"]);

            $formatFoto = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatFoto[$mime])) {
                throw new Exception("Format foto harus JPG, PNG, atau WEBP.");
            }

            $folderFoto = __DIR__ . "/image/menu/";

            if (!is_dir($folderFoto)) {
                mkdir($folderFoto, 0775, true);
            }

            $namaFile = bin2hex(random_bytes(16)) . "." . $formatFoto[$mime];

            if (!move_uploaded_file(
                $_FILES["foto"]["tmp_name"],
                $folderFoto . $namaFile
            )) {
                throw new Exception("Foto gagal disimpan.");
            }

            $dataUpdate['foto'] = "image/menu/" . $namaFile;
        }

        $hasilUpdate = $menuCollection->updateOne(
            [
                '_id' => $objectId,
                'deleted_at' => null
            ],
            [
                '$set' => $dataUpdate
            ]
        );

        if ($hasilUpdate->getMatchedCount() === 0) {
            throw new Exception("Menu tidak ditemukan.");
        }

        header("Location: menu.php?status=edit");
        exit;
    }

    // Mengambil data menu untuk ditampilkan
    $menu = $menuCollection->findOne([
        '_id' => $objectId,
        'deleted_at' => null
    ]);

    if (!$menu) {
        die("Menu tidak ditemukan.");
    }

} catch (Throwable $e) {
    die("Terjadi kesalahan: " . htmlspecialchars($e->getMessage()));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu - Makan.Beres.Gas</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <div class="edit-menu-container">
        <h2>Edit Menu</h2>

        <form method="post" enctype="multipart/form-data">

            <input
                type="hidden"
                name="id_menu"
                value="<?= htmlspecialchars((string) $menu['_id']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="nama_menu">Nama Menu</label>
                    <input
                        type="text"
                        id="nama_menu"
                        name="nama_menu"
                        value="<?= htmlspecialchars($menu['nama_menu'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        required
                    ><?= htmlspecialchars($menu['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Foto Saat Ini</label>
                    <img
                        src="<?= htmlspecialchars($menu['foto'] ?? '') ?>"
                        alt="Foto Menu"
                        style="width: 200px; border-radius: 10px;"
                    >
                </div>

                <div class="form-group">
                    <label for="foto">Ganti Foto Menu (Opsional)</label>
                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        accept="image/jpeg,image/png,image/webp"
                    >
                </div>

            </div>

            <div class="edit-menu-actions">
                <button type="submit" name="aksi" value="edit_menu" class="edit-submit-button">
                    Simpan Perubahan
                </button>

                <a href="menu.php" class="edit-back-button">Kembali</a>

            </div>

        </form>
    </div>

    <script src="assets/script.js"></script>

</body>
</html>