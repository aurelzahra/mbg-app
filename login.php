<?php
session_start();
require_once __DIR__ . "/koneksi.php";

$usersCollection = $conn->selectCollection('users');

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    $user = $usersCollection->findOne([
        "email" => $email
    ]);

    if ($user && password_verify($password, $user->password)) {

        $_SESSION["user_id"] = (string) $user->_id;
        $_SESSION["nama"] = $user->nama;
        $_SESSION["email"] = $user->email;
        $_SESSION["role"] = $user->role;

        header("Location: index.php");
        exit;
    } else {
        $pesan = "Email atau password salah.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Makan.Beres.Gas</title>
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

            <h2>Selamat Datang!</h2>
            <p class="auth-description">
                Masuk ke akun kamu untuk mengelola dapur.
            </p>

            <?php if ($pesan !== ""): ?>
                <div class="alert error">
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
                        placeholder="Masukkan password"
                        required
                    >
                    <button type="button" class="toggle-password"
                        onclick="togglePassword('password', this)">👁</button>
                </div>
                
                <button type="submit">Login</button>
            </form>

            <p class="auth-link">
                Belum punya akun?
                <a href="register.php">Daftar di sini</a>
            </p>

        </div>
    </div>
<script src="assets/script.js"></script>
</body>
</html>
