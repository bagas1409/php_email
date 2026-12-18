<?php
/**
 * public/api/read_message.php
 * API JSON untuk mengambil detail email, menandai is_read = true, dan menghapus pesan.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn()) {
    jsonResponse(['ok' => false, 'error' => 'Unauthorized'], 401);
}

$userId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!verifyCsrfToken($csrf)) {
        jsonResponse(['ok' => false, 'error' => 'CSRF token tidak valid.'], 403);
    }

    $action = (string) ($_POST['action'] ?? '');
    $messageId = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete' && $messageId > 0) {
        try {
            $pdo = getDbConnection();
            $stmt = $pdo->prepare(
                'DELETE FROM messages m
                 USING mailboxes mb
                 WHERE m.mailbox_id = mb.id
                   AND m.id = :id
                   AND mb.user_id = :uid'
            );
            $stmt->execute([
                'id' => $messageId,
                'uid' => $userId,
            ]);

            if ($stmt->rowCount() === 0) {
                jsonResponse(['ok' => false, 'error' => 'Pesan tidak ditemukan.'], 404);
            }

            jsonResponse(['ok' => true]);
        } catch (Throwable $e) {
            jsonResponse(['ok' => false, 'error' => 'Gagal menghapus pesan.'], 500);
        }
    }

    jsonResponse(['ok' => false, 'error' => 'Aksi tidak valid.'], 400);
}

$messageId = (int) ($_GET['id'] ?? 0);
if ($messageId <= 0) {
    jsonResponse(['ok' => false, 'error' => 'ID pesan tidak valid.'], 400);
}

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT m.id, m.mailbox_id, m.from_address, m.from_name, m.to_address,
                m.subject, m.body_text, m.body_html, m.is_read, m.received_at
         FROM messages m
         INNER JOIN mailboxes mb ON m.mailbox_id = mb.id
         WHERE m.id = :id AND mb.user_id = :uid
         LIMIT 1'
    );
    $stmt->execute([
        'id' => $messageId,
        'uid' => $userId,
    ]);
    $message = $stmt->fetch();

    if (!$message) {
        jsonResponse(['ok' => false, 'error' => 'Pesan tidak ditemukan.'], 404);
    }

    if (!$message['is_read']) {
        $upd = $pdo->prepare('UPDATE messages SET is_read = TRUE WHERE id = :id');
        $upd->execute(['id' => $messageId]);
    }

    jsonResponse([
        'ok' => true,
        'message' => [
            'id' => (int) $message['id'],
            'from_address' => (string) $message['from_address'],
            'from_name' => (string) ($message['from_name'] ?? ''),
            'to_address' => (string) $message['to_address'],
            'subject' => (string) ($message['subject'] ?: '(Tanpa Subjek)'),
            'body_text' => (string) ($message['body_text'] ?? ''),
            'body_html' => (string) ($message['body_html'] ?? ''),
            'received_at' => formatDate($message['received_at']),
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => 'Gagal memuat detail email.'], 500);
}
