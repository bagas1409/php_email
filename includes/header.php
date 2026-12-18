<?php
/**
 * includes/header.php
 * Template header HTML (load Tailwind CSS) & navbar dashboard.
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Payloads Mail';
$activeMenu = $activeMenu ?? '';
$username = currentUsername() ?? 'User';

$navClass = static function (string $menu) use ($activeMenu): string {
    $base = 'px-3 py-2 rounded-lg text-sm font-medium transition ';
    return $activeMenu === $menu
        ? $base . 'bg-[#EC5F0A] text-white'
        : $base . 'text-[#F3F4F4]/80 hover:bg-[#F3F4F4]/10 hover:text-white';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Payloads Mail</title>
    <link rel="stylesheet" href="./assets/css/style.css">
</head>
<body class="min-h-screen bg-[#F3F4F4] text-[#202734] flex flex-col">
    <header class="bg-[#25343F] text-[#F3F4F4] border-b border-slate-800 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-4 py-3.5">
                <div class="flex items-center gap-6">
                    <a href="./dashboard.php" class="flex items-center gap-2 font-bold text-lg tracking-tight text-white">
                        <span>Payloads Mail</span>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-[#EC5F0A]/20 text-[#EC5F0A] border border-[#EC5F0A]/40">@payloads.web.id</span>
                    </a>

                    <nav class="flex items-center gap-1.5">
                        <a href="./dashboard.php" class="<?= $navClass('dashboard') ?>">Dashboard</a>
                        <a href="./emails.php" class="<?= $navClass('emails') ?>">Menu Email</a>
                        <a href="./inbox.php" class="<?= $navClass('inbox') ?>">Inbox</a>
                    </nav>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    <span class="text-[#F3F4F4]/80 hidden sm:inline">Halo, <strong class="text-white"><?= e($username) ?></strong></span>
                    <a
                        href="./logout.php"
                        class="px-3 py-1.5 rounded-lg bg-[#F3F4F4]/10 hover:bg-red-600 text-[#F3F4F4] font-medium transition"
                    >
                        Keluar
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-8">
