<?php
require 'config.php';
login_required();

$id  = (int)($_GET['id'] ?? 0);
$uid = (int)$_SESSION['user']['id'];
$l   = null;

if ($id > 0) {
    $q = $pdo->prepare("SELECT * FROM leads WHERE lead_id = ?");
    $q->execute([$id]);
    $l = $q->fetch();
    if (!$l || (!is_admin() && (int)$l['assigned_sales_id'] !== $uid)) {
        die('Akses ditolak atau data tidak ditemukan.');
    }
}

$title = $id ? 'Edit Lead' : 'Tambah Lead';

// Daftar Contact (Admin melihat semua, Sales melihat miliknya)
if (is_admin()) {
    $contacts = $pdo->query("SELECT contact_id, contact_code, company_name FROM contacts ORDER BY company_name")->fetchAll();
    $salesList = $pdo->query("SELECT user_id, full_name FROM users WHERE account_status = 'Aktif' ORDER BY full_name")->fetchAll();
} else {
    $stmtC = $pdo->prepare("SELECT contact_id, contact_code, company_name FROM contacts WHERE assigned_sales_id = ? ORDER BY company_name");
    $stmtC->execute([$uid]);
    $contacts = $stmtC->fetchAll();
    $salesList = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contactId = (int)$_POST['contact_id'];
    $leadTitle = trim($_POST['lead_title']);
    $source    = trim($_POST['lead_source']);
    $status    = $_POST['pipeline_status'] ?? 'New';
    $estValue  = (float)($_POST['estimated_value'] ?: 0);
    $closeDate = $_POST['expected_close_date'] ?: null;
    $notes     = trim($_POST['notes']);
    $salesId   = is_admin() ? (int)($_POST['assigned_sales_id'] ?: $uid) : $uid;

    if ($id > 0) {
        $stmt = $pdo->prepare("
            UPDATE leads
            SET contact_id = ?, lead_title = ?, lead_source = ?, pipeline_status = ?,
                estimated_value = ?, expected_close_date = ?, assigned_sales_id = ?, notes = ?
            WHERE lead_id = ?
        ");
        $stmt->execute([$contactId, $leadTitle, $source, $status, $estValue, $closeDate, $salesId, $notes, $id]);
    } else {
        // Generate lead_code otomatis (LD-0001, LD-0002, dst.)
        $nextNum = (int)$pdo->query("SELECT COALESCE(MAX(lead_id), 0) + 1 FROM leads")->fetchColumn();
        $code = 'LD-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO leads
            (lead_code, contact_id, lead_title, lead_source, pipeline_status, estimated_value, expected_close_date, assigned_sales_id, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$code, $contactId, $leadTitle, $source, $status, $estValue, $closeDate, $salesId, $notes]);
    }

    // OTOMATISASI SLIDE: Jika status Lead = Won, ubah lifecycle_status Contact menjadi Customer
    if ($status === 'Won' && $contactId > 0) {
        $pdo->prepare("UPDATE contacts SET lifecycle_status = 'Customer' WHERE contact_id = ?")
            ->execute([$contactId]);
    }

    header('Location: leads.php');
    exit;
}

require 'header.php';
?>

<div class="panel">
    <div class="panel-head">
        <h3><?= e($title) ?></h3>
        <a href="leads.php" class="link-more">← Kembali ke Daftar Leads</a>
    </div>

    <?php if (!$contacts): ?>
        <div style="padding:16px;background:#fef2f2;color:#b91c1c;border-radius:10px;margin-bottom:16px">
            Belum ada data Contact. Silakan <a href="contact_form.php"><b>Tambah Contact</b></a> terlebih dahulu sebelum membuat Lead.
        </div>
    <?php endif; ?>

    <form method="post">
        <?php if ($l): ?>
            <div class="field">
                <label>Kode Lead</label>
                <input value="<?= e($l['lead_code']) ?>" disabled style="background:#f1f5f9;font-weight:700">
            </div>
        <?php endif; ?>

        <div class="field">
            <label>Perusahaan / Contact *</label>
            <select name="contact_id" required>
                <option value="">-- Pilih Perusahaan --</option>
                <?php foreach ($contacts as $ct): ?>
                    <option value="<?= $ct['contact_id'] ?>" <?= ((int)($l['contact_id'] ?? 0) === (int)$ct['contact_id']) ? 'selected' : '' ?>>
                        [<?= e($ct['contact_code']) ?>] <?= e($ct['company_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label>Judul Peluang / Kebutuhan Kemasan *</label>
            <input name="lead_title" value="<?= e($l['lead_title'] ?? '') ?>" placeholder="Contoh: Pengadaan 5.000 pcs Corrugated Box Custom" required>
        </div>

        <div class="field">
            <label>Sumber Lead</label>
            <select name="lead_source">
                <?php foreach (['Website', 'Referral', 'Telemarketing', 'Pameran', 'Repeat Order', 'Lainnya'] as $src): ?>
                    <option value="<?= $src ?>" <?= (($l['lead_source'] ?? 'Website') === $src) ? 'selected' : '' ?>><?= $src ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label>Status Pipeline *</label>
            <select name="pipeline_status">
                <?php foreach (['New', 'Contacted', 'Qualified', 'Won', 'Lost'] as $st): ?>
                    <option value="<?= $st ?>" <?= (($l['pipeline_status'] ?? 'New') === $st) ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label>Estimasi Nilai Penjualan (Rp)</label>
            <input type="number" name="estimated_value" value="<?= e($l['estimated_value'] ?? '15000000') ?>" min="0" step="1000">
        </div>

        <div class="field">
            <label>Target Tanggal Closing</label>
            <input type="date" name="expected_close_date" value="<?= e($l['expected_close_date'] ?? date('Y-m-d', strtotime('+14 days'))) ?>">
        </div>

        <?php if (is_admin()): ?>
            <div class="field">
                <label>PIC Sales Penanggung Jawab</label>
                <select name="assigned_sales_id">
                    <?php foreach ($salesList as $s): ?>
                        <option value="<?= $s['user_id'] ?>" <?= ((int)($l['assigned_sales_id'] ?? $uid) === (int)$s['user_id']) ? 'selected' : '' ?>>
                            <?= e($s['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="field">
            <label>Catatan Peluang</label>
            <textarea name="notes" rows="3"><?= e($l['notes'] ?? '') ?></textarea>
        </div>

        <button class="btn">Simpan Lead</button>
        <a href="leads.php" class="btn" style="background:#64748b">Batal</a>
    </form>
</div>

<?php require 'footer.php'; ?>