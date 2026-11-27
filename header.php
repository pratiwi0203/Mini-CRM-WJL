<?php
$title = $title ?? 'Dashboard';
$cur = basename($_SERVER['PHP_SELF']);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> | Mini CRM WAJATRI</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="layout">
    <aside class="side">
        <div class="brand-box">
            <div class="brand-logo"><span>W</span> WAJATRI</div>
            <div class="brand-sub">PT Wangsa Jatra Lestari</div>
        </div>
        <div class="app-title">Mini CRM</div>
        <div class="app-sub">Packaging Solutions</div>

        <a href="index.php" class="<?= $cur === 'index.php' ? 'active' : '' ?>">▦ Dashboard</a>
        <?php if (is_admin()): ?>
            <a href="users.php" class="<?= $cur === 'users.php' ? 'active' : '' ?>">👥 Users</a>
        <?php endif; ?>
        <a href="contacts.php" class="<?= in_array($cur, ['contacts.php', 'contact_form.php']) ? 'active' : '' ?>">📇 Contacts</a>
        <a href="leads.php" class="<?= in_array($cur, ['leads.php', 'lead_form.php']) ? 'active' : '' ?>">🎯 Leads</a>
        <a href="followups.php" class="<?= in_array($cur, ['followups.php', 'followup_form.php']) ? 'active' : '' ?>">📅 Follow-ups</a>
        <a href="leads.php">📊 Laporan</a>
        <?php if (is_admin()): ?>
            <a href="users.php">⚙ Pengaturan</a>
        <?php endif; ?>
        <hr>
        <a href="logout.php">↪ Keluar</a>
    </aside>

    <main class="main">
        <header class="top">
            <form class="search-bar" action="contacts.php" method="get">
                <span>🔍</span>
                <input type="text" name="q" placeholder="Cari pelanggan, lead, atau perusahaan...">
            </form>
            <div class="top-right">
                <div class="notif-btn" title="Notifikasi Follow-up">
                    🔔<span class="notif-dot">2</span>
                </div>
                <div class="user-pill">
                    <div class="avatar-circle"><?= strtoupper(substr($_SESSION['user']['name'] ?? 'A', 0, 1)) ?></div>
                    <span><?= e($_SESSION['user']['name'] ?? 'Administrator') ?> ▾</span>
                </div>
            </div>
        </header>
        <div class="content">