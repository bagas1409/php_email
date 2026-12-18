<?php
/**
 * includes/auth.php
 * Helper cek login, manajemen session PHP, dan proteksi CSRF token.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Memulai session PHP dengan cookie parameter yang aman.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    session_start();
}

/**
 * Cek apakah user sudah login.
 */
function isLoggedIn(): bool
{
    startSecureSession();
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

/**
 * Ambil ID user yang sedang login.
 */
function currentUserId(): ?int
{
    return isLoggedIn() ? $_SESSION['user_id'] : null;
}

/**
 * Ambil username yang sedang login.
 */
function currentUsername(): ?string
{
    return isLoggedIn() ? ($_SESSION['username'] ?? null) : null;
}

/**
 * Wajibkan login sebelum mengakses halaman.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect('./login.php');
    }
}

/**
 * Redirect ke dashboard jika user sudah login.
 */
function redirectIfAuthenticated(): void
{
    if (isLoggedIn()) {
        redirect('./dashboard.php');
    }
}

/**
 * Ambil atau buat CSRF token pada session aktif.
 */
function generateCsrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifikasi CSRF token dari form POST.
 */
function verifyCsrfToken(?string $token): bool
{
    startSecureSession();
    if ($token === null || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Render input hidden CSRF token untuk form HTML.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(generateCsrfToken()) . '">';
}
