<?php
/**
 * public/register.php
 * Halaman & proses registrasi user (validasi username, password_hash, CSRF).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

redirectIfAuthenticated();

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $error = 'Username harus 3–30 karakter (hanya huruf, angka, dan underscore).';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $pdo = getDbConnection();

            $stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1');
            $stmt->execute(['username' => $username]);

            if ($stmt->fetch()) {
                $error = 'Username sudah digunakan. Silakan pilih username lain.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (:username, :password_hash)');
                $insert->execute([
                    'username' => $username,
                    'password_hash' => $hash,
                ]);

                redirect('./login.php?registered=1');
            }
        } catch (Throwable $e) {
            $error = 'Terjadi kesalahan pada server/database. Pastikan database sudah terhubung.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — Payloads Mail</title>
    <link rel="stylesheet" href="./assets/css/style.css">
</head>
<body class="min-h-screen bg-[#F3F4F4] text-[#202734] flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-[#F3F4F4] border border-slate-800 rounded-2xl shadow-xl p-6 sm:p-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold tracking-tight text-[#202734]">Buat Akun Baru</h1>
            <p class="mt-1 text-sm text-[#202734]/80">Daftar untuk membuat alamat <span class="text-[#EC5F0A] font-semibold">@payloads.web.id</span></p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-5 rounded-lg border border-red-400 bg-red-50 px-4 py-3 text-sm text-red-700">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <?= csrfField() ?>

            <div>
                <label for="username" class="block text-sm font-medium text-[#202734] mb-1.5">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= e($username) ?>"
                    required
                    minlength="3"
                    maxlength="30"
                    pattern="[a-zA-Z0-9_]+"
                    autocomplete="username"
                    placeholder="Contoh: budi123"
                    class="w-full rounded-lg bg-[#F3F4F4] border border-slate-700 px-3.5 py-2.5 text-sm text-[#202734] placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#EC5F0A] focus:border-transparent"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#202734] mb-1.5">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    minlength="6"
                    autocomplete="new-password"
                    placeholder="Minimal 6 karakter"
                    class="w-full rounded-lg bg-[#F3F4F4] border border-slate-700 px-3.5 py-2.5 text-sm text-[#202734] placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#EC5F0A] focus:border-transparent"
                >
            </div>

            <div>
                <label for="confirm_password" class="block text-sm font-medium text-[#202734] mb-1.5">Konfirmasi Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    required
                    minlength="6"
                    autocomplete="new-password"
                    placeholder="Ulangi password"
                    class="w-full rounded-lg bg-[#F3F4F4] border border-slate-700 px-3.5 py-2.5 text-sm text-[#202734] placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#EC5F0A] focus:border-transparent"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-[#25343F] hover:bg-[#BFC9D1] hover:text-[#202734] active:bg-[#EC5F0A] text-[#F3F4F4] font-semibold py-2.5 text-sm transition cursor-pointer"
            >
                Daftar
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-[#202734]/80">
            Sudah punya akun?
            <a href="./login.php" class="text-[#EC5F0A] hover:underline font-semibold">Masuk di sini</a>
        </p>
    </div>
</body>
</html>
