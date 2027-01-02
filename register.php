<?php
require_once __DIR__ . "/koneksi.php";

$usersCollection = $conn->selectCollection('users');

$pesan = "";
$jenisPesan = "error";

// Daftar akun yang diperbolehkan
$daftarAkun = [
    "managermbg@mail.com" => [
        "nama" => "Manager Dapur",
        "role" => "admin"
    ],
    "ownermbg@mail.com" => [
        "nama" => "Owner Dapur",
        "role" => "admin"
    ],
    "staf1mbg@mail.com" => [
        "nama" => "Staf Dapur 1",
        "role" => "staf"
    ],
    "staf2mbg@mail.com" => [
        "nama" => "Staf Dapur 2",
        "role" => "staf"
    ],
    "staf3mbg@mail.com" => [
        "nama" => "Staf Dapur 3",
        "role" => "staf"
    ],
    "staf4mbg@mail.com" => [
        "nama" => "Staf Dapur 4",
        "role" => "staf"
    ],
    "staf5mbg@mail.com" => [
        "nama" => "Staf Dapur 5",
        "role" => "staf"
    ]
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi_password"] ?? "";

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
    }elseif (!isset($daftarAkun[$email])) {
        $pesan = "Email tidak terdaftar dalam daftar akun yang diizinkan.";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak cocok.";
    } elseif ($usersCollection->findOne(["email" => $email])) {
        $pesan = "Email sudah pernah didaftarkan.";
    } else {
        $akun = $daftarAkun[$email];

        $usersCollection->insertOne([
            "nama" => $akun["nama"],
            "email" => $email,
            "password" => password_hash($password, PASSWORD_DEFAULT),
            "role" => $akun["role"],
            "created_at" => new MongoDB\BSON\UTCDateTime()
        ]);

        $pesan = "Pendaftaran berhasil! Silakan login.";
        $jenisPesan = "success";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | MBG</title>
    <link rel="icon" type="image/png" href="assets/mbg-favicon.png">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">

    <div class="auth-container">

        <div class="auth-brand">
            <h1>Makan<span>.Beres.</span>Gas</h1>
            <p>DAPUR LEBIH TERATUR</p>
        </div>

        <div class="auth-card">

            <h2>Buat Akun Baru</h2>
            <p class="auth-description">
                Daftarkan akun kamu untuk mulai mengelola dapur.
            </p>

            <?php if ($pesan): ?>
                <div class="alert <?= $jenisPesan ?>">
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    required
                >

                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        required>
                    <button type="button" class="toggle-password"
                        onclick="togglePassword('password', this)">👁</button>
                    
                </div>
                

                <label for="konfirmasi_password">Konfirmasi Password</label>
                <div class="password-wrapper">
                    <input
                        type="password"
                        id="konfirmasi_password"
                        name="konfirmasi_password"
                        placeholder="Ulangi password"
                        required
                    >
                    <button type="button" class="toggle-password"
                        onclick="togglePassword('konfirmasi_password', this)">👁</button>
                </div>

                <button type="submit">Daftar</button>
                
            </form>

            <p class="auth-link">
                Sudah punya akun?
                <a href="login.php">Login di sini</a>
            </p>

        </div>
    </div>
<script src="assets/script.js"></script>
</body>
</html>
