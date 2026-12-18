<?php
/**
 * public/api/get_messages.php
 * API JSON untuk auto-refresh daftar email masuk milik user.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn()) {
    jsonResponse(['ok' => false, 'error' => 'Unauthorized'], 401);
}

$userId = currentUserId();
$mailboxId = isset($_GET['mailbox_id']) && $_GET['mailbox_id'] !== '' ? (int) $_GET['mailbox_id'] : 0;

try {
    $pdo = getDbConnection();

    $sql = 'SELECT m.id, m.mailbox_id, m.from_address, m.from_name, m.to_address,
                   m.subject, m.is_read, m.received_at
            FROM messages m
            INNER JOIN mailboxes mb ON m.mailbox_id = mb.id
            WHERE mb.user_id = :uid';
    $params = ['uid' => $userId];

    if ($mailboxId > 0) {
        $sql .= ' AND m.mailbox_id = :mailbox_id';
        $params['mailbox_id'] = $mailboxId;
    }

    $sql .= ' ORDER BY m.received_at DESC LIMIT 100';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $messages = array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'mailbox_id' => (int) $row['mailbox_id'],
            'from_address' => (string) $row['from_address'],
            'from_name' => (string) ($row['from_name'] ?? ''),
            'to_address' => (string) $row['to_address'],
            'subject' => (string) ($row['subject'] ?: '(Tanpa Subjek)'),
            'is_read' => (bool) $row['is_read'],
            'received_at' => formatDate($row['received_at']),
        ];
    }, $rows);

    jsonResponse([
        'ok' => true,
        'messages' => $messages,
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => 'Gagal mengambil daftar email.'], 500);
}
