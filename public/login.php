<?php
/**
 * public/login.php
 * Halaman & proses login user (password_verify, session_regenerate_id, CSRF).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

redirectIfAuthenticated();

$error = '';
$success = isset($_GET['registered']) ? 'Registrasi berhasil! Silakan masuk dengan akun kamu.' : '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $pdo = getDbConnection();
            $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1');
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = (string) $user['username'];

                redirect('./dashboard.php');
            } else {
                $error = 'Username atau password salah.';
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
    <title>Login — Payloads Mail</title>
    <link rel="stylesheet" href="./assets/css/style.css">
</head>
<body class="min-h-screen bg-[#F3F4F4] text-[#202734] flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-[#F3F4F4] border border-slate-800 rounded-2xl shadow-xl p-6 sm:p-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold tracking-tight text-[#202734]">Masuk ke Akun</h1>
            <p class="mt-1 text-sm text-[#202734]/80">Kelola inbox <span class="text-[#EC5F0A] font-semibold">@payloads.web.id</span> kamu</p>
        </div>

        <?php if ($success !== ''): ?>
            <div class="mb-5 rounded-lg border border-emerald-400 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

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
                    autocomplete="username"
                    placeholder="Masukkan username"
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
                    autocomplete="current-password"
                    placeholder="Masukkan password"
                    class="w-full rounded-lg bg-[#F3F4F4] border border-slate-700 px-3.5 py-2.5 text-sm text-[#202734] placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#EC5F0A] focus:border-transparent"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-[#25343F] hover:bg-[#BFC9D1] hover:text-[#202734] active:bg-[#EC5F0A] text-[#F3F4F4] font-semibold py-2.5 text-sm transition cursor-pointer"
            >
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-[#202734]/80">
            Belum punya akun?
            <a href="./register.php" class="text-[#EC5F0A] hover:underline font-semibold">Daftar di sini</a>
        </p>
    </div>
</body>
</html>
