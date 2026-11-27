<?php
require 'config.php';
login_required();
$title = is_admin() ? 'Dashboard Admin' : 'Dashboard Sales';

$uid = (int)$_SESSION['user']['id'];
$whereC = is_admin() ? "1=1" : "assigned_sales_id = $uid";
$whereL = is_admin() ? "1=1" : "l.assigned_sales_id = $uid";
$whereF = is_admin() ? "1=1" : "l.assigned_sales_id = $uid";

// 5 Kartu Statistik Utama (Termasuk Total Penjualan Won)
$totalContacts  = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE $whereC")->fetchColumn();
$totalLeads     = (int)$pdo->query("SELECT COUNT(*) FROM leads l WHERE $whereL")->fetchColumn();
$todayFollowup  = (int)$pdo->query("SELECT COUNT(*) FROM followups f JOIN leads l ON l.lead_id = f.lead_id WHERE DATE(f.activity_datetime) = CURDATE() AND $whereF")->fetchColumn();
$leadsWon       = (int)$pdo->query("SELECT COUNT(*) FROM leads l WHERE l.pipeline_status = 'Won' AND $whereL")->fetchColumn();
$totalPenjualan = (float)$pdo->query("SELECT COALESCE(SUM(l.estimated_value), 0) FROM leads l WHERE l.pipeline_status = 'Won' AND $whereL")->fetchColumn();

// Sales Pipeline (1 - 5)
$stages = $pdo->query("SELECT l.pipeline_status, COUNT(*) n FROM leads l WHERE $whereL GROUP BY l.pipeline_status")->fetchAll(PDO::FETCH_KEY_PAIR);

// Follow-up Terbaru
$recentFollowups = $pdo->query("
    SELECT f.activity_datetime, c.company_name, c.contact_person, u.full_name AS sales_name, l.pipeline_status
    FROM followups f
    JOIN leads l ON l.lead_id = f.lead_id
    JOIN contacts c ON c.contact_id = l.contact_id
    LEFT JOIN users u ON u.user_id = COALESCE(f.created_by, l.assigned_sales_id)
    WHERE $whereF
    ORDER BY f.activity_datetime DESC
    LIMIT 4
")->fetchAll();

// Aktivitas Sales (Jumlah Leads & Nilai Penjualan per Sales)
$salesStats = $pdo->query("
    SELECT u.full_name,
           COUNT(l.lead_id) AS total_leads,
           COALESCE(SUM(CASE WHEN l.pipeline_status = 'Won' THEN l.estimated_value ELSE 0 END), 0) AS total_omzet
    FROM users u
    LEFT JOIN leads l ON l.assigned_sales_id = u.user_id
    WHERE u.role = 'Sales' AND u.account_status = 'Aktif'
    GROUP BY u.user_id
    ORDER BY total_omzet DESC, total_leads DESC
    LIMIT 4
")->fetchAll();

// Data Grafik Aktivitas Follow-up (Senin - Jumat minggu ini)
$daysLabel = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
$dayCounts = [0, 0, 0, 0, 0];
$rawChart = $pdo->query("
    SELECT WEEKDAY(f.activity_datetime) AS wd, COUNT(*) AS cnt
    FROM followups f
    JOIN leads l ON l.lead_id = f.lead_id
    WHERE YEARWEEK(f.activity_datetime, 1) = YEARWEEK(CURDATE(), 1) AND $whereF
    GROUP BY wd
")->fetchAll(PDO::FETCH_KEY_PAIR);

for ($i = 0; $i < 5; $i++) {
    $dayCounts[$i] = (int)($rawChart[$i] ?? 0);
}
$maxVal = max(10, max($dayCounts));

require 'header.php';
?>

<div class="page-head">
    <div>
        <h1>▦ <?= e($title) ?></h1>
        <p>Ringkasan data pelanggan, total penjualan, dan aktivitas tim</p>
    </div>
    <div class="period-badge">
        📅 Periode: 1 – <?= date('t F Y') ?> ▾
    </div>
</div>

<!-- Kartu Statistik Utama -->
<div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));">
    <div class="stat-card stat-blue">
        <div class="stat-icon">👥</div>
        <div class="stat-info">
            <small>Total Contacts</small>
            <strong><?= $totalContacts ?></strong>
            <span>↑ Data master terdaftar</span>
        </div>
    </div>
    <div class="stat-card stat-teal">
        <div class="stat-icon">🎯</div>
        <div class="stat-info">
            <small>Total Leads</small>
            <strong><?= $totalLeads ?></strong>
            <span>↑ Peluang penjualan</span>
        </div>
    </div>
    <div class="stat-card stat-orange">
        <div class="stat-icon">📅</div>
        <div class="stat-info">
            <small>Follow-up Hari Ini</small>
            <strong><?= $todayFollowup ?></strong>
            <span>↑ Aktivitas tindak lanjut</span>
        </div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon">🏆</div>
        <div class="stat-info">
            <small>Leads Won</small>
            <strong><?= $leadsWon ?></strong>
            <span>↑ Terkonversi Customer</span>
        </div>
    </div>
    <div class="stat-card stat-green" style="background: linear-gradient(135deg, #ecfccb 0%, #bef264 100%);">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <small>Total Penjualan (Won)</small>
            <strong style="font-size:20px;">Rp <?= number_format($totalPenjualan, 0, ',', '.') ?></strong>
            <span>↑ Omzet deal berhasil</span>
        </div>
    </div>
</div>

<!-- Sales Pipeline Stepper -->
<div class="panel">
    <div class="panel-head">
        <h3>⏳ Sales Pipeline</h3>
        <a href="leads.php" class="link-more">Lihat Detail →</a>
    </div>
    <div class="pipeline-row">
        <?php
        $pipeMeta = [
            ['New', 'p-new', 1],
            ['Contacted', 'p-contacted', 2],
            ['Qualified', 'p-qualified', 3],
            ['Won', 'p-won', 4],
            ['Lost', 'p-lost', 5],
        ];
        foreach ($pipeMeta as $idx => [$label, $cls, $num]):
        ?>
            <div class="pipe-step <?= $cls ?>">
                <div class="pipe-num"><?= $num ?></div>
                <div>
                    <small style="font-size:12px;color:#475569;font-weight:600;display:block"><?= $label ?></small>
                    <strong style="font-size:20px;color:#0f172a"><?= $stages[$label] ?? 0 ?></strong>
                </div>
            </div>
            <?php if ($idx < 4): ?><span class="pipe-arrow">›</span><?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<!-- Grafik Aktivitas Follow-up & Tabel Follow-up Terbaru -->
<div class="grid-2">
    <div class="panel" style="margin-bottom:0">
        <div class="panel-head">
            <h3>📊 Aktivitas Follow-up</h3>
            <a href="followups.php" class="link-more">Lihat Grafik →</a>
        </div>
        <?php
        $xs = [55, 130, 205, 280, 355];
        $pts = [];
        foreach ($dayCounts as $i => $val) {
            $y = 140 - (($val / $maxVal) * 110);
            $pts[] = [$xs[$i], round($y, 1), $val];
        }
        $polyPoints = implode(' ', array_map(fn($p) => "{$p[0]},{$p[1]}", $pts));
        $areaPoints = "55,140 $polyPoints 355,140";
        ?>
        <svg viewBox="0 0 400 170" style="width:100%;height:auto">
            <defs>
                <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.28"/>
                    <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.02"/>
                </linearGradient>
            </defs>
            <?php for ($g = 0; $g <= 5; $g++): $gy = 140 - ($g * 22); ?>
                <line x1="40" y1="<?= $gy ?>" x2="375" y2="<?= $gy ?>" stroke="#e2e8f0" stroke-width="1"/>
                <text x="28" y="<?= $gy + 4 ?>" font-size="10" fill="#64748b" text-anchor="end"><?= round(($maxVal / 5) * $g) ?></text>
            <?php endfor; ?>
            <polygon points="<?= $areaPoints ?>" fill="url(#areaGrad)"/>
            <polyline fill="none" stroke="#1d4ed8" stroke-width="2.5" points="<?= $polyPoints ?>"/>
            <?php foreach ($pts as $i => [$px, $py, $val]): ?>
                <circle cx="<?= $px ?>" cy="<?= $py ?>" r="4" fill="#1d4ed8"/>
                <text x="<?= $px ?>" y="<?= $py - 8 ?>" font-size="10" font-weight="700" fill="#0f172a" text-anchor="middle"><?= $val ?></text>
                <text x="<?= $px ?>" y="160" font-size="11" fill="#475569" text-anchor="middle"><?= $daysLabel[$i] ?></text>
            <?php endforeach; ?>
        </svg>
    </div>

    <div class="panel" style="margin-bottom:0">
        <div class="panel-head">
            <h3>🗂 Follow-up Terbaru</h3>
            <a href="followups.php" class="link-more">Lihat Semua →</a>
        </div>
        <div class="tablewrap">
            <table>
                <tr>
                    <th>Tanggal</th>
                    <th>Perusahaan</th>
                    <th>PIC</th>
                    <th>Sales</th>
                    <th>Status</th>
                </tr>
                <?php foreach ($recentFollowups as $rf): ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($rf['activity_datetime'])) ?></td>
                        <td><b><?= e($rf['company_name']) ?></b></td>
                        <td><?= e($rf['contact_person'] ?? '-') ?></td>
                        <td><?= e($rf['sales_name'] ?? '-') ?></td>
                        <td><span class="badge <?= e($rf['pipeline_status']) ?>"><?= e($rf['pipeline_status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentFollowups): ?>
                    <tr><td colspan="5" class="empty">Belum ada aktivitas follow-up.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<!-- Baris Bawah: Aktivitas Sales & Welcome Banner -->
<div class="grid-2">
    <div class="panel" style="margin-bottom:0">
        <div class="panel-head">
            <h3>📈 Aktivitas & Penjualan Sales</h3>
        </div>
        <div class="sales-list">
            <?php foreach ($salesStats as $sl): ?>
                <div class="sales-item">
                    <div class="sales-avatar"><?= strtoupper(substr($sl['full_name'], 0, 1)) ?></div>
                    <div>
                        <strong style="display:block;font-size:14px;color:#0f172a"><?= e($sl['full_name']) ?></strong>
                        <span style="font-size:13px;font-weight:700;color:#1d4ed8;display:block"><?= (int)$sl['total_leads'] ?> Leads</span>
                        <small style="font-size:11px;font-weight:700;color:#15803d">Rp <?= number_format($sl['total_omzet'], 0, ',', '.') ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$salesStats): ?>
                <p style="font-size:13px;color:#64748b">Belum ada akun Sales terdaftar. Tambahkan lewat menu <b>Users</b>.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="welcome-card">
        <div>
            <h4>💡 Selamat datang di Mini CRM WAJATRI!</h4>
            <p>Kelola pelanggan, pantau peluang penjualan, dan tingkatkan hubungan bisnis bersama kami.</p>
        </div>
        <div style="font-size:48px">📦</div>
    </div>
</div>

<?php require 'footer.php'; ?>