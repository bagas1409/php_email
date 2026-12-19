<?php
/**
 * public/inbox.php
 * Halaman daftar & baca isi email masuk (HTML aman di iframe sandbox, auto-refresh, hapus).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$userId = currentUserId();
$selectedMailboxId = isset($_GET['mailbox_id']) && $_GET['mailbox_id'] !== '' ? (int) $_GET['mailbox_id'] : 0;
$openMessageId = isset($_GET['open']) && $_GET['open'] !== '' ? (int) $_GET['open'] : 0;

$mailboxes = [];
$dbError = '';

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT id, address FROM mailboxes WHERE user_id = :uid ORDER BY created_at DESC');
    $stmt->execute(['uid' => $userId]);
    $mailboxes = $stmt->fetchAll();
} catch (Throwable $e) {
    $dbError = 'Gagal memuat daftar alamat email dari database.';
}

$pageTitle = 'Inbox';
$activeMenu = 'inbox';
require_once __DIR__ . '/../includes/header.php';
?>

<div
    id="inboxContainer"
    data-csrf="<?= e(generateCsrfToken()) ?>"
    data-open-id="<?= $openMessageId ?>"
>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#202734]">Inbox Email</h1>
            <p class="text-sm text-[#202734]/75 mt-1">Email masuk otomatis diperbarui setiap 12 detik.</p>
        </div>

        <div class="flex flex-col sm:flex-row w-full sm:w-auto items-stretch sm:items-center gap-3">
            <select
                id="mailboxFilter"
                class="w-full sm:w-auto rounded-lg border border-slate-700 bg-white px-3.5 py-2 text-sm text-[#202734] focus:outline-none focus:ring-2 focus:ring-[#EC5F0A]"
            >
                <option value="0">Semua Alamat Email</option>
                <?php foreach ($mailboxes as $mb): ?>
                    <option value="<?= (int) $mb['id'] ?>" <?= $selectedMailboxId === (int) $mb['id'] ? 'selected' : '' ?>>
                        <?= e($mb['address']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button
                type="button"
                id="btnRefreshInbox"
                class="w-full sm:w-auto px-4 py-2 rounded-lg bg-[#25343F] hover:bg-[#EC5F0A] text-[#F3F4F4] text-sm font-semibold transition cursor-pointer"
            >
                Refresh
            </button>
        </div>
    </div>

    <?php if ($dbError !== ''): ?>
        <div class="mb-6 rounded-xl border border-red-400 bg-red-50 px-4 py-3 text-sm text-red-700">
            <?= e($dbError) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white border border-slate-300 rounded-2xl shadow-sm overflow-hidden">
        <!-- Tampilan Mobile (Card List) -->
        <div id="inboxMobileList" class="md:hidden divide-y divide-slate-200">
            <div class="py-8 text-center text-sm text-[#202734]/65">
                Memuat email...
            </div>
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
                        <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="inboxTableBody" class="divide-y divide-slate-200">
                    <tr>
                        <td colspan="6" class="py-8 text-center text-sm text-[#202734]/65">
                            Memuat email...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Baca Detail Email -->
<div id="messageModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-2 sm:p-4">
    <div class="w-full max-w-3xl bg-[#F3F4F4] border border-slate-700 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <div class="bg-[#25343F] text-[#F3F4F4] px-4 sm:px-6 py-3.5 sm:py-4 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="modalSubject" class="text-base sm:text-lg font-bold text-white break-words">Subjek Email</h2>
                <p class="text-xs text-[#F3F4F4]/80 mt-1 break-all">
                    Dari: <span id="modalFrom" class="font-medium text-white"></span> &bull;
                    Kepada: <span id="modalTo" class="font-medium text-[#EC5F0A]"></span>
                </p>
                <p id="modalDate" class="text-xs text-[#F3F4F4]/65 mt-0.5"></p>
            </div>
            <button
                type="button"
                id="btnCloseModal"
                class="shrink-0 px-3 py-1.5 rounded-lg bg-[#F3F4F4]/10 hover:bg-red-600 text-white text-xs sm:text-sm font-semibold transition cursor-pointer"
            >
                Tutup
            </button>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto flex-1">
            <div id="modalHtmlWrapper" class="hidden">
                <iframe
                    id="modalIframe"
                    sandbox=""
                    class="w-full min-h-[260px] sm:min-h-[380px] bg-white rounded-xl border border-slate-300"
                    title="Isi Email"
                ></iframe>
            </div>

            <pre
                id="modalTextBody"
                class="hidden whitespace-pre-wrap break-words font-sans text-sm text-[#202734] bg-white p-4 sm:p-5 rounded-xl border border-slate-300"
            ></pre>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
