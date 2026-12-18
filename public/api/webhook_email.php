<?php
/**
 * public/api/webhook_email.php
 * Endpoint penerima email JSON dari Cloudflare Worker (validasi X-Webhook-Secret).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method Not Allowed'], 405);
}

$expectedSecret = (string) env('WEBHOOK_SECRET', '');
$providedSecret = (string) ($_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? '');

if ($expectedSecret === '') {
    jsonResponse(['ok' => false, 'error' => 'WEBHOOK_SECRET belum dikonfigurasi di server.'], 500);
}

if ($providedSecret === '' || !hash_equals($expectedSecret, $providedSecret)) {
    jsonResponse(['ok' => false, 'error' => 'Unauthorized'], 401);
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody !== false ? $rawBody : '', true);

if (!is_array($payload)) {
    jsonResponse(['ok' => false, 'error' => 'Invalid JSON payload'], 400);
}

$toAddress = strtolower(trim((string) ($payload['to_address'] ?? '')));
$fromAddress = trim((string) ($payload['from_address'] ?? ''));
$fromName = trim((string) ($payload['from_name'] ?? ''));
$subject = (string) ($payload['subject'] ?? '(Tanpa Subjek)');
$bodyText = (string) ($payload['body_text'] ?? '');
$bodyHtml = (string) ($payload['body_html'] ?? '');

if ($toAddress === '' || $fromAddress === '') {
    jsonResponse(['ok' => false, 'error' => 'to_address dan from_address wajib diisi.'], 422);
}

try {
    $pdo = getDbConnection();

    $stmtMailbox = $pdo->prepare('SELECT id FROM mailboxes WHERE LOWER(address) = LOWER(:address) LIMIT 1');
    $stmtMailbox->execute(['address' => $toAddress]);
    $mailbox = $stmtMailbox->fetch();

    if (!$mailbox) {
        // Return 200 agar Cloudflare Worker tidak melakukan retry untuk alamat yang tidak terdaftar
        jsonResponse([
            'ok' => true,
            'ignored' => true,
            'reason' => 'Mailbox tidak terdaftar.',
        ], 200);
    }

    $insert = $pdo->prepare(
        'INSERT INTO messages (mailbox_id, from_address, from_name, to_address, subject, body_text, body_html)
         VALUES (:mailbox_id, :from_address, :from_name, :to_address, :subject, :body_text, :body_html)
         RETURNING id'
    );
    $insert->execute([
        'mailbox_id' => (int) $mailbox['id'],
        'from_address' => substr($fromAddress, 0, 255),
        'from_name' => substr($fromName, 0, 255),
        'to_address' => substr($toAddress, 0, 255),
        'subject' => $subject !== '' ? $subject : '(Tanpa Subjek)',
        'body_text' => $bodyText,
        'body_html' => $bodyHtml,
    ]);

    $messageId = (int) $insert->fetchColumn();

    jsonResponse([
        'ok' => true,
        'message_id' => $messageId,
    ], 201);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => 'Gagal menyimpan pesan ke database.'], 500);
}
