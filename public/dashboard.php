<?php
/**
 * public/dashboard.php
 * Halaman utama dashboard: ringkasan statistik alamat email, total pesan, dan unread.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$userId = currentUserId();
$totalMailboxes = 0;
$totalMessages = 0;
$unreadMessages = 0;
$recentMessages = [];
$dbError = '';

try {
    $pdo = getDbConnection();

    $stmtMailbox = $pdo->prepare('SELECT COUNT(*) FROM mailboxes WHERE user_id = :uid');
    $stmtMailbox->execute(['uid' => $userId]);
    $totalMailboxes = (int) $stmtMailbox->fetchColumn();

    $stmtTotal = $pdo->prepare(
        'SELECT COUNT(*) FROM messages m
         INNER JOIN mailboxes mb ON m.mailbox_id = mb.id
         WHERE mb.user_id = :uid'
    );
    $stmtTotal->execute(['uid' => $userId]);
    $totalMessages = (int) $stmtTotal->fetchColumn();

    $stmtUnread = $pdo->prepare(
        'SELECT COUNT(*) FROM messages m
         INNER JOIN mailboxes mb ON m.mailbox_id = mb.id
         WHERE mb.user_id = :uid AND m.is_read = FALSE'
    );
    $stmtUnread->execute(['uid' => $userId]);
    $unreadMessages = (int) $stmtUnread->fetchColumn();

    $stmtRecent = $pdo->prepare(
        'SELECT m.id, m.from_address, m.from_name, m.to_address, m.subject, m.is_read, m.received_at
         FROM messages m
         INNER JOIN mailboxes mb ON m.mailbox_id = mb.id
         WHERE mb.user_id = :uid
         ORDER BY m.received_at DESC
         LIMIT 5'
    );
    $stmtRecent->execute(['uid' => $userId]);
    $recentMessages = $stmtRecent->fetchAll();
} catch (Throwable $e) {
    $dbError = 'Gagal memuat data dari database. Pastikan tabel schema.sql sudah dijalankan.';
}

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[#202734]">Dashboard</h1>
        <p class="text-sm text-[#202734]/75 mt-1">Ringkasan akun dan aktivitas inbox email kamu.</p>
    </div>

    <div class="flex flex-col sm:flex-row w-full sm:w-auto items-stretch sm:items-center gap-3">
        <a
            href="./emails.php"
            class="px-4 py-2.5 rounded-lg bg-[#25343F] hover:bg-[#BFC9D1] hover:text-[#202734] text-[#F3F4F4] text-sm font-semibold text-center transition"
        >
            + Buat Alamat Email
        </a>
        <a
            href="./inbox.php"
            class="px-4 py-2.5 rounded-lg bg-[#EC5F0A] hover:opacity-90 text-white text-sm font-semibold text-center transition"
        >
            Buka Inbox
        </a>
    </div>
</div>

<?php if ($dbError !== ''): ?>
    <div class="mb-6 rounded-xl border border-red-400 bg-red-50 px-4 py-3 text-sm text-red-700">
        <?= e($dbError) ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
    <div class="bg-[#EFECD7] border border-slate-300 rounded-2xl p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-[#202734]/70">Alamat Email Aktif</p>
        <p class="mt-2 text-3xl font-bold text-[#202734]"><?= $totalMailboxes ?></p>
        <a href="./emails.php" class="mt-3 inline-block text-xs font-semibold text-[#EC5F0A] hover:underline">Kelola alamat &rarr;</a>
    </div>

    <div class="bg-[#EFECD7] border border-slate-300 rounded-2xl p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-[#202734]/70">Total Email Masuk</p>
        <p class="mt-2 text-3xl font-bold text-[#202734]"><?= $totalMessages ?></p>
        <a href="./inbox.php" class="mt-3 inline-block text-xs font-semibold text-[#EC5F0A] hover:underline">Lihat semua pesan &rarr;</a>
    </div>

    <div class="bg-[#EFECD7] border border-slate-300 rounded-2xl p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-[#202734]/70">Belum Dibaca</p>
        <p class="mt-2 text-3xl font-bold text-[#EC5F0A]"><?= $unreadMessages ?></p>
        <a href="./inbox.php" class="mt-3 inline-block text-xs font-semibold text-[#EC5F0A] hover:underline">Baca sekarang &rarr;</a>
    </div>
</div>

<!-- Adsterra Native Banner -->
<div class="mb-8 flex justify-center">
    <div class="w-full">
        <script async fetchpriority="high" data-cfasync="false" src="https://bicea.org/21/58916f9a205ff062680638dc37ce5fb9"></script>
        <div id="container-58916f9a205ff062680638dc37ce5fb9"></div>
    </div>
</div>

<div class="bg-white border border-slate-300 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-base font-bold text-[#202734]">Email Masuk Terbaru</h2>
        <a href="./inbox.php" class="text-xs font-semibold text-[#EC5F0A] hover:underline">Lihat Semua</a>
    </div>

    <?php if (empty($recentMessages)): ?>
        <div class="p-8 text-center text-sm text-[#202734]/65">
            Belum ada email masuk. Buat alamat email di <a href="./emails.php" class="text-[#EC5F0A] font-semibold hover:underline">Menu Email</a> terlebih dahulu.
        </div>
    <?php else: ?>
        <!-- Tampilan Mobile (Card List) -->
        <div class="md:hidden divide-y divide-slate-200">
            <?php foreach ($recentMessages as $msg): ?>
                <a href="./inbox.php?open=<?= (int) $msg['id'] ?>" class="block p-4 hover:bg-slate-50 transition">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <?php if (!$msg['is_read']): ?>
                            <span class="inline-block px-2 py-0.5 text-xs font-semibold rounded-full bg-[#EC5F0A]/15 text-[#EC5F0A]">Baru</span>
                        <?php else: ?>
                            <span class="inline-block px-2 py-0.5 text-xs font-medium rounded-full bg-slate-200 text-slate-600">Dibaca</span>
                        <?php endif; ?>
                        <span class="text-xs text-[#202734]/65"><?= e(formatDate($msg['received_at'])) ?></span>
                    </div>
                    <p class="text-sm font-semibold text-[#202734] truncate"><?= e($msg['subject'] ?: '(Tanpa Subjek)') ?></p>
                    <p class="text-xs text-[#202734]/80 truncate mt-0.5">
                        Dari: <?= e($msg['from_name'] !== '' ? $msg['from_name'] : $msg['from_address']) ?> &bull; Ke: <?= e($msg['to_address']) ?>
                    </p>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Tampilan Desktop (Table) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-100 text-[#202734]/75 border-b border-slate-200">
                        <th class="py-3 px-4 font-semibold">Status</th>
                        <th class="py-3 px-4 font-semibold">Pengirim</th>
                        <th class="py-3 px-4 font-semibold">Tujuan</th>
                        <th class="py-3 px-4 font-semibold">Subjek</th>
                        <th class="py-3 px-4 font-semibold">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php foreach ($recentMessages as $msg): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4">
                                <?php if (!$msg['is_read']): ?>
                                    <span class="inline-block px-2 py-0.5 text-xs font-semibold rounded-full bg-[#EC5F0A]/15 text-[#EC5F0A]">Baru</span>
                                <?php else: ?>
                                    <span class="inline-block px-2 py-0.5 text-xs font-medium rounded-full bg-slate-200 text-slate-600">Dibaca</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 font-medium text-[#202734]">
                                <?= e($msg['from_name'] !== '' ? $msg['from_name'] : $msg['from_address']) ?>
                            </td>
                            <td class="py-3 px-4 text-[#202734]/80"><?= e($msg['to_address']) ?></td>
                            <td class="py-3 px-4">
                                <a href="./inbox.php?open=<?= (int) $msg['id'] ?>" class="font-medium text-[#202734] hover:text-[#EC5F0A] hover:underline">
                                    <?= e($msg['subject'] ?: '(Tanpa Subjek)') ?>
                                </a>
                            </td>
                            <td class="py-3 px-4 text-xs text-[#202734]/65 whitespace-nowrap"><?= e(formatDate($msg['received_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
