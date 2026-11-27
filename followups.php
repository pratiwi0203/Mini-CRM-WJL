<?php
require 'config.php';
login_required();
$title = 'Aktivitas Follow-ups';

$uid = (int)$_SESSION['user']['id'];
$where = is_admin() ? "1=1" : "l.assigned_sales_id = $uid";

$rows = $pdo->query("
    SELECT f.*, l.lead_code, l.lead_title, l.pipeline_status,
           c.company_name, c.contact_person, u.full_name AS sales_name
    FROM followups f
    JOIN leads l ON l.lead_id = f.lead_id
    JOIN contacts c ON c.contact_id = l.contact_id
    LEFT JOIN users u ON u.user_id = COALESCE(f.created_by, l.assigned_sales_id)
    WHERE $where
    ORDER BY f.activity_datetime DESC
")->fetchAll();

require 'header.php';
?>

<div class="page-head">
    <div>
        <h1>📅 Riwayat Follow-up Sales</h1>
        <p>Catatan komunikasi dan jadwal tindak lanjut pelanggan</p>
    </div>
    <a href="followup_form.php" class="btn">+ Catat Follow-up</a>
</div>

<div class="panel">
    <div class="tablewrap">
        <table>
            <tr>
                <th>Waktu</th>
                <th>Perusahaan & Lead</th>
                <th>Aktivitas</th>
                <th>Ringkasan & Next Action</th>
                <th>Status Lead</th>
                <th>Sales</th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td>
                        <b><?= date('d M Y', strtotime($r['activity_datetime'])) ?></b><br>
                        <small style="color:#64748b"><?= date('H:i', strtotime($r['activity_datetime'])) ?> WIB</small>
                    </td>
                    <td>
                        <b><?= e($r['company_name']) ?></b><br>
                        <small style="color:#475569">[<?= e($r['lead_code']) ?>] <?= e($r['lead_title']) ?></small>
                    </td>
                    <td><b><?= e($r['activity_type']) ?></b></td>
                    <td>
                        <?= e($r['summary']) ?>
                        <?php if (!empty($r['next_action'])): ?>
                            <br><small style="color:#2563eb">➡ Next: <?= e($r['next_action']) ?> (<?= e($r['next_followup_date'] ?? '-') ?>)</small>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= e($r['pipeline_status']) ?>"><?= e($r['pipeline_status']) ?></span></td>
                    <td><?= e($r['sales_name'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="empty">Belum ada catatan follow-up. Klik <b>+ Catat Follow-up</b> untuk memulai.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php require 'footer.php'; ?>