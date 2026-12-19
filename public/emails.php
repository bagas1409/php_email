<?php
/**
 * public/emails.php
 * Menu Email: buat alamat @payloads.web.id (kustom/acak), copy, dan hapus alamat.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$userId = currentUserId();
$emailDomain = strtolower((string) env('EMAIL_DOMAIN', 'payloads.web.id'));
$error = '';
$success = '';
$prefixInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        try {
            $pdo = getDbConnection();

            if ($action === 'create') {
                $prefixInput = strtolower(trim((string) ($_POST['prefix'] ?? '')));

                if ($prefixInput === '') {
                    $prefixInput = generateRandomPrefix(10);
                }

                if (!preg_match('/^[a-z0-9](?:[a-z0-9._-]{1,48}[a-z0-9])?$/', $prefixInput)) {
                    $error = 'Prefix harus 3–50 karakter (huruf kecil, angka, titik, strip, atau underscore, dan diawali/diakhiri huruf/angka).';
                } else {
                    $fullAddress = $prefixInput . '@' . $emailDomain;

                    $check = $pdo->prepare('SELECT id FROM mailboxes WHERE LOWER(address) = LOWER(:address) LIMIT 1');
                    $check->execute(['address' => $fullAddress]);

                    if ($check->fetch()) {
                        $error = 'Alamat ' . $fullAddress . ' sudah terdaftar. Silakan gunakan nama lain.';
                    } else {
                        $insert = $pdo->prepare('INSERT INTO mailboxes (user_id, address) VALUES (:uid, :address)');
                        $insert->execute([
                            'uid' => $userId,
                            'address' => $fullAddress,
                        ]);
                        $success = 'Alamat email ' . $fullAddress . ' berhasil dibuat.';
                        $prefixInput = '';
                    }
                }
            } elseif ($action === 'delete') {
                $mailboxId = (int) ($_POST['mailbox_id'] ?? 0);
                if ($mailboxId > 0) {
                    $del = $pdo->prepare('DELETE FROM mailboxes WHERE id = :id AND user_id = :uid');
                    $del->execute([
                        'id' => $mailboxId,
                        'uid' => $userId,
                    ]);
                    if ($del->rowCount() > 0) {
                        $success = 'Alamat email beserta seluruh pesannya berhasil dihapus.';
                    } else {
                        $error = 'Alamat email tidak ditemukan atau bukan milik akun kamu.';
                    }
                }
            }
        } catch (Throwable $e) {
            $error = 'Terjadi kesalahan pada database.';
        }
    }
}

$mailboxes = [];
try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT mb.id, mb.address, mb.created_at,
                COUNT(m.id) AS total_messages,
                COUNT(m.id) FILTER (WHERE m.is_read = FALSE) AS unread_messages
         FROM mailboxes mb
         LEFT JOIN messages m ON m.mailbox_id = mb.id
         WHERE mb.user_id = :uid
         GROUP BY mb.id
         ORDER BY mb.created_at DESC'
    );
    $stmt->execute(['uid' => $userId]);
    $mailboxes = $stmt->fetchAll();
} catch (Throwable $e) {
    if ($error === '') {
        $error = 'Gagal memuat daftar alamat email dari database.';
    }
}

$pageTitle = 'Menu Email';
$activeMenu = 'emails';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl font-bold text-[#202734]">Menu Email</h1>
    <p class="text-sm text-[#202734]/75 mt-1">Buat dan kelola alamat email <span class="font-semibold text-[#EC5F0A]">@<?= e($emailDomain) ?></span> milikmu.</p>
</div>

<?php if ($success !== ''): ?>
    <div class="mb-6 rounded-xl border border-emerald-400 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
        <?= e($success) ?>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="mb-6 rounded-xl border border-red-400 bg-red-50 px-4 py-3 text-sm text-red-700">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<div class="bg-[#EFECD7] border border-slate-300 rounded-2xl p-6 shadow-sm mb-8">
    <h2 class="text-base font-bold text-[#202734] mb-4">Buat Alamat Email Baru</h2>

    <form action="" method="POST" class="flex flex-col sm:flex-row gap-3">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">

        <div class="flex-1 min-w-0 flex rounded-lg border border-slate-700 bg-[#F3F4F4] overflow-hidden focus-within:ring-2 focus-within:ring-[#EC5F0A]">
            <input
                type="text"
                id="prefixInput"
                name="prefix"
                value="<?= e($prefixInput) ?>"
                maxlength="50"
                placeholder="Nama prefix (kosongkan untuk acak)"
                class="w-full min-w-0 bg-transparent px-3.5 py-2.5 text-sm text-[#202734] placeholder-slate-500 focus:outline-none"
            >
            <span class="shrink-0 inline-flex items-center px-2.5 sm:px-3.5 bg-slate-200 text-xs sm:text-sm font-medium text-[#202734] border-l border-slate-300">
                @<?= e($emailDomain) ?>
            </span>
        </div>

        <button
            type="button"
            id="btnRandomPrefix"
            class="px-4 py-2.5 rounded-lg bg-[#BFC9D1] hover:bg-slate-300 text-[#202734] text-sm font-semibold transition cursor-pointer whitespace-nowrap"
        >
            Acak Nama
        </button>

        <button
            type="submit"
            class="px-5 py-2.5 rounded-lg bg-[#25343F] hover:bg-[#EC5F0A] text-[#F3F4F4] text-sm font-semibold transition cursor-pointer whitespace-nowrap"
        >
            + Buat Alamat
        </button>
    </form>
</div>

<div class="bg-white border border-slate-300 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-base font-bold text-[#202734]">Daftar Alamat Email Kamu (<?= count($mailboxes) ?>)</h2>
    </div>

    <?php if (empty($mailboxes)): ?>
        <div class="p-8 text-center text-sm text-[#202734]/65">
            Kamu belum memiliki alamat email. Buat satu alamat di form atas untuk mulai menerima email.
        </div>
    <?php else: ?>
        <!-- Tampilan Mobile (Card List) -->
        <div class="md:hidden divide-y divide-slate-200">
            <?php foreach ($mailboxes as $mb): ?>
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-[#202734] break-all"><?= e($mb['address']) ?></p>
                            <p class="text-xs text-[#202734]/65 mt-0.5">
                                <?= (int) $mb['total_messages'] ?> pesan
                                <?php if ((int) $mb['unread_messages'] > 0): ?>
                                    &bull; <span class="font-semibold text-[#EC5F0A]"><?= (int) $mb['unread_messages'] ?> baru</span>
                                <?php endif; ?>
                                &bull; <?= e(formatDate($mb['created_at'])) ?>
                            </p>
                        </div>
                        <button
                            type="button"
                            data-copy="<?= e($mb['address']) ?>"
                            class="copy-btn shrink-0 px-2.5 py-1 text-xs rounded border border-slate-300 bg-[#F3F4F4] hover:bg-[#BFC9D1] text-[#202734] transition cursor-pointer"
                        >
                            Copy
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            href="./inbox.php?mailbox_id=<?= (int) $mb['id'] ?>"
                            class="flex-1 text-center px-3 py-2 rounded-lg bg-[#25343F] hover:bg-[#EC5F0A] text-[#F3F4F4] text-xs font-semibold transition"
                        >
                            Buka Inbox
                        </a>
                        <form action="" method="POST" class="inline" onsubmit="return confirm('Hapus alamat <?= e($mb['address']) ?> beserta seluruh email di dalamnya?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="mailbox_id" value="<?= (int) $mb['id'] ?>">
                            <button
                                type="submit"
                                class="px-3 py-2 rounded-lg border border-red-300 text-red-600 hover:bg-red-600 hover:text-white text-xs font-semibold transition cursor-pointer"
                            >
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Tampilan Desktop (Table) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-100 text-[#202734]/75 border-b border-slate-200">
                        <th class="py-3 px-4 font-semibold">Alamat Email</th>
                        <th class="py-3 px-4 font-semibold">Pesan</th>
                        <th class="py-3 px-4 font-semibold">Dibuat</th>
                        <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php foreach ($mailboxes as $mb): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3.5 px-4 font-semibold text-[#202734]">
                                <div class="flex items-center gap-2">
                                    <span><?= e($mb['address']) ?></span>
                                    <button
                                        type="button"
                                        data-copy="<?= e($mb['address']) ?>"
                                        class="copy-btn px-2 py-0.5 text-xs rounded border border-slate-300 bg-[#F3F4F4] hover:bg-[#BFC9D1] text-[#202734] transition cursor-pointer"
                                    >
                                        Copy
                                    </button>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="text-[#202734] font-medium"><?= (int) $mb['total_messages'] ?></span>
                                <?php if ((int) $mb['unread_messages'] > 0): ?>
                                    <span class="ml-1.5 inline-block px-2 py-0.5 text-xs font-semibold rounded-full bg-[#EC5F0A]/15 text-[#EC5F0A]">
                                        <?= (int) $mb['unread_messages'] ?> baru
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#202734]/65 whitespace-nowrap">
                                <?= e(formatDate($mb['created_at'])) ?>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a
                                        href="./inbox.php?mailbox_id=<?= (int) $mb['id'] ?>"
                                        class="px-3 py-1.5 rounded-lg bg-[#25343F] hover:bg-[#EC5F0A] text-[#F3F4F4] text-xs font-semibold transition"
                                    >
                                        Buka Inbox
                                    </a>
                                    <form action="" method="POST" class="inline" onsubmit="return confirm('Hapus alamat <?= e($mb['address']) ?> beserta seluruh email di dalamnya?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="mailbox_id" value="<?= (int) $mb['id'] ?>">
                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 rounded-lg border border-red-300 text-red-600 hover:bg-red-600 hover:text-white text-xs font-semibold transition cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Adsterra Banner 160x300 -->
<div class="mt-8 flex justify-center">
    <div class="overflow-hidden rounded-xl">
        <script>
          atOptions = {
            'key' : 'b3816306824a5e5e74fe6a9c9e823bfd',
            'format' : 'iframe',
            'height' : 300,
            'width' : 160,
            'params' : {}
          };
        </script>
        <script data-cfasync="false" src="https://bicea.org/22/b3816306824a5e5e74fe6a9c9e823bfd"></script>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
