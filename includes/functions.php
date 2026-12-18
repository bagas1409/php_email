<?php
/**
 * includes/functions.php
 * Helper sanitasi output, redirect, format tanggal, dan response JSON.
 */

declare(strict_types=1);

/**
 * Escape string untuk mencegah XSS saat render ke HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect ke URL tertentu dan hentikan eksekusi.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Kirim response JSON terstruktur dan hentikan eksekusi.
 */
function jsonResponse(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Format timestamp PostgreSQL ke format tanggal yang mudah dibaca.
 */
function formatDate(?string $timestamp): string
{
    if ($timestamp === null || $timestamp === '') {
        return '-';
    }

    try {
        $dt = new DateTimeImmutable($timestamp);
        return $dt->format('d M Y, H:i');
    } catch (Throwable) {
        return $timestamp;
    }
}

/**
 * Generate prefix alamat email acak (huruf kecil + angka).
 */
function generateRandomPrefix(int $length = 10): string
{
    $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $max = strlen($chars) - 1;
    $result = '';

    for ($i = 0; $i < $length; $i++) {
        $result .= $chars[random_int(0, $max)];
    }

    return $result;
}
