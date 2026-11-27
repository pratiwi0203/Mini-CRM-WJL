<?php
require 'config.php';
login_required();

$id  = (int)($_GET['id'] ?? 0);
$uid = (int)$_SESSION['user']['id'];
$c   = null;

if ($id > 0) {
    $q = $pdo->prepare("SELECT * FROM contacts WHERE contact_id = ?");
    $q->execute([$id]);
    $c = $q->fetch();
    if (!$c || (!is_admin() && (int)$c['assigned_sales_id'] !== $uid)) {
        die('Akses ditolak atau data tidak ditemukan.');
    }
}

$title = $id ? 'Edit Contact' : 'Tambah Contact';
$salesList = is_admin()
    ? $pdo->query("SELECT user_id, full_name FROM users WHERE account_status = 'Aktif' ORDER BY full_name")->fetchAll()
    : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company = trim($_POST['company_name']);
    $person  = trim($_POST['contact_person']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $city    = trim($_POST['city']);
    $ind     = trim($_POST['industry']);
    $status  = $_POST['lifecycle_status'] ?? 'Prospect';
    $notes   = trim($_POST['notes']);
    $salesId = is_admin() ? (int)($_POST['assigned_sales_id'] ?: $uid) : $uid;

    if ($id > 0) {
        $stmt = $pdo->prepare("
            UPDATE contacts
            SET company_name = ?, contact_person = ?, email = ?, phone = ?,
                city = ?, industry = ?, lifecycle_status = ?, assigned_sales_id = ?, notes = ?
            WHERE contact_id = ?
        ");
        $stmt->execute([$company, $person, $email, $phone, $city, $ind, $status, $salesId, $notes, $id]);
    } else {
        // Generate contact_code otomatis (CNT-0001, CNT-0002, dst.)
        $nextNum = (int)$pdo->query("SELECT COALESCE(MAX(contact_id), 0) + 1 FROM contacts")->fetchColumn();
        $code = 'CNT-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO contacts
            (contact_code, company_name, contact_person, email, phone, city, industry, lifecycle_status, assigned_sales_id, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$code, $company, $person, $email, $phone, $city, $ind, $status, $salesId, $notes]);
    }

    header('Location: contacts.php');
    exit;
}

require 'header.php';
?>

<div class="panel">
    <div class="panel-head">
        <h3><?= e($title) ?></h3>
        <a href="contacts.php" class="link-more">← Kembali ke Daftar</a>
    </div>

    <form method="post">
        <?php if ($c): ?>
            <div class="field">
                <label>Kode Contact</label>
                <input value="<?= e($c['contact_code']) ?>" disabled style="background:#f1f5f9;font-weight:700">
            </div>
        <?php endif; ?>

        <div class="field">
            <label>Nama Perusahaan *</label>
            <input name="company_name" value="<?= e($c['company_name'] ?? '') ?>" required>
        </div>

        <div class="field">
            <label>Contact Person (PIC)</label>
            <input name="contact_person" value="<?= e($c['contact_person'] ?? '') ?>">
        </div>

        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="<?= e($c['email'] ?? '') ?>">
        </div>

        <div class="field">
            <label>Telepon</label>
            <input name="phone" value="<?= e($c['phone'] ?? '') ?>">
        </div>

        <div class="field">
            <label>Kota</label>
            <input name="city" value="<?= e($c['city'] ?? '') ?>">
        </div>

        <div class="field">
            <label>Industri</label>
            <input name="industry" value="<?= e($c['industry'] ?? '') ?>" placeholder="Contoh: Makanan & Minuman, Kosmetik, Farmasi">
        </div>

        <div class="field">
            <label>Status</label>
            <select name="lifecycle_status">
                <?php foreach (['Prospect', 'Customer'] as $st): ?>
                    <option value="<?= $st ?>" <?= (($c['lifecycle_status'] ?? 'Prospect') === $st) ? 'selected' : '' ?>>
                        <?= $st ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (is_admin()): ?>
            <div class="field">
                <label>PIC Sales Penanggung Jawab</label>
                <select name="assigned_sales_id">
                    <?php foreach ($salesList as $s): ?>
                        <option value="<?= $s['user_id'] ?>" <?= ((int)($c['assigned_sales_id'] ?? $uid) === (int)$s['user_id']) ? 'selected' : '' ?>>
                            <?= e($s['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="field">
            <label>Catatan</label>
            <textarea name="notes" rows="3"><?= e($c['notes'] ?? '') ?></textarea>
        </div>

        <button class="btn">Simpan Contact</button>
        <a href="contacts.php" class="btn" style="background:#64748b">Batal</a>
    </form>
</div>

<?php require 'footer.php'; ?>