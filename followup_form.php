<?php
require 'config.php';
login_required();
$title = 'Catat Follow-up Sales';

$uid = (int)$_SESSION['user']['id'];
$preLeadId = (int)($_GET['lead_id'] ?? 0);

if (is_admin()) {
    $leads = $pdo->query("
        SELECT l.lead_id, l.lead_code, l.lead_title, c.company_name
        FROM leads l JOIN contacts c ON c.contact_id = l.contact_id
        ORDER BY l.created_at DESC
    ")->fetchAll();
} else {
    $stmtL = $pdo->prepare("
        SELECT l.lead_id, l.lead_code, l.lead_title, c.company_name
        FROM leads l JOIN contacts c ON c.contact_id = l.contact_id
        WHERE l.assigned_sales_id = ?
        ORDER BY l.created_at DESC
    ");
    $stmtL->execute([$uid]);
    $leads = $stmtL->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leadId   = (int)$_POST['lead_id'];
    $actType  = $_POST['activity_type'] ?? 'Telepon';
    $actDate  = $_POST['activity_datetime'] ?: date('Y-m-d H:i:s');
    $summary  = trim($_POST['summary']);
    $nextAct  = trim($_POST['next_action']);
    $nextDate = $_POST['next_followup_date'] ?: null;
    $newStat  = $_POST['update_status'] ?? '';

    $stmt = $pdo->prepare("
        INSERT INTO followups
        (lead_id, activity_type, activity_datetime, summary, next_action, next_followup_date, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$leadId, $actType, $actDate, $summary, $nextAct, $nextDate, $uid]);

    // Opsional: Update status pipeline lead sekaligus jika dipilih
    if ($newStat !== '' && $leadId > 0) {
        $pdo->prepare("UPDATE leads SET pipeline_status = ? WHERE lead_id = ?")->execute([$newStat, $leadId]);
        if ($newStat === 'Won') {
            $pdo->prepare("
                UPDATE contacts c JOIN leads l ON l.contact_id = c.contact_id
                SET c.lifecycle_status = 'Customer' WHERE l.lead_id = ?
            ")->execute([$leadId]);
        }
    }

    header('Location: followups.php');
    exit;
}

require 'header.php';
?>

<div class="panel">
    <div class="panel-head">
        <h3>📅 Catat Aktivitas Follow-up</h3>
        <a href="followups.php" class="link-more">← Kembali</a>
    </div>

    <?php if (!$leads): ?>
        <div style="padding:16px;background:#fef2f2;color:#b91c1c;border-radius:10px;margin-bottom:16px">
            Buat lead terlebih dahulu. <a href="lead_form.php"><b>Tambah lead</b></a>
        </div>
    <?php else: ?>
        <form method="post">
            <div class="field">
                <label>Pilih Lead / Peluang *</label>
                <select name="lead_id" required>
                    <option value="">-- Pilih Lead --</option>
                    <?php foreach ($leads as $ld): ?>
                        <option value="<?= $ld['lead_id'] ?>" <?= $preLeadId === (int)$ld['lead_id'] ? 'selected' : '' ?>>
                            [<?= e($ld['lead_code']) ?>] <?= e($ld['company_name']) ?> — <?= e($ld['lead_title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>Jenis Aktivitas *</label>
                <select name="activity_type">
                    <?php foreach (['Telepon', 'WhatsApp', 'Email', 'Meeting', 'Kunjungan', 'Kirim Sampel'] as $tp): ?>
                        <option value="<?= $tp ?>"><?= $tp ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>Tanggal & Waktu Follow-up *</label>
                <input type="datetime-local" name="activity_datetime" value="<?= date('Y-m-d\TH:i') ?>" required>
            </div>

            <div class="field">
                <label>Ringkasan Hasil Komunikasi *</label>
                <textarea name="summary" rows="3" placeholder="Contoh: Sudah kirim penawaran harga corrugated box dan sampel bahan ke PIC." required></textarea>
            </div>

            <div class="field">
                <label>Tindak Lanjut Berikutnya (Next Action)</label>
                <input name="next_action" placeholder="Contoh: Konfirmasi persetujuan desain & PO">
            </div>

            <div class="field">
                <label>Jadwal Follow-up Berikutnya</label>
                <input type="date" name="next_followup_date" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
            </div>

            <div class="field">
                <label>Perbarui Status Pipeline Lead (Opsional)</label>
                <select name="update_status">
                    <option value="">-- Tetap seperti sebelumnya --</option>
                    <?php foreach (['Contacted', 'Qualified', 'Won', 'Lost'] as $st): ?>
                        <option value="<?= $st ?>"><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn">Simpan Follow-up</button>
            <a href="followups.php" class="btn" style="background:#64748b">Batal</a>
        </form>
    <?php endif; ?>
</div>

<?php require 'footer.php'; ?>