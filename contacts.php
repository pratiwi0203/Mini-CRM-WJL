<?php
require 'config.php';
login_required();
$title = 'Data Contacts';

$uid = (int)$_SESSION['user']['id'];
$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

// Hapus data jika diminta
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if (is_admin()) {
        $pdo->prepare("DELETE FROM contacts WHERE contact_id = ?")->execute([$delId]);
    } else {
        $pdo->prepare("DELETE FROM contacts WHERE contact_id = ? AND assigned_sales_id = ?")->execute([$delId, $uid]);
    }
    header('Location: contacts.php');
    exit;
}

$sql = "
    SELECT c.*, u.full_name AS sales_name
    FROM contacts c
    LEFT JOIN users u ON u.user_id = c.assigned_sales_id
    WHERE 1=1
";
$params = [];

if (!is_admin()) {
    $sql .= " AND c.assigned_sales_id = ?";
    $params[] = $uid;
}
if ($search !== '') {
    $sql .= " AND (c.company_name LIKE ? OR c.contact_person LIKE ? OR c.city LIKE ? OR c.contact_code LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($statusFilter !== '') {
    $sql .= " AND c.lifecycle_status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

require 'header.php';
?>

<div class="page-head">
    <div>
        <h1>📇 Data Contacts</h1>
        <p>Daftar perusahaan prospek dan pelanggan aktif WAJATRI</p>
    </div>
    <a href="contact_form.php" class="btn">+ Tambah Contact</a>
</div>

<div class="panel">
    <form method="get" class="bar" style="gap:10px;flex-wrap:wrap">
        <div style="display:flex;gap:8px;flex-wrap:wrap;flex:1">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari kode, perusahaan, PIC, kota..."
                   style="padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;min-width:240px">
            <select name="status" style="padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px">
                <option value="">Semua Status</option>
                <option value="Prospect" <?= $statusFilter === 'Prospect' ? 'selected' : '' ?>>Prospect</option>
                <option value="Customer" <?= $statusFilter === 'Customer' ? 'selected' : '' ?>>Customer</option>
            </select>
            <button class="btn" type="submit">Filter</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="contacts.php" class="btn" style="background:#64748b">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="tablewrap">
        <table>
            <tr>
                <th>Kode</th>
                <th>Perusahaan</th>
                <th>PIC</th>
                <th>Kontak</th>
                <th>Kota & Industri</th>
                <th>Status</th>
                <th>PIC Sales</th>
                <th>Aksi</th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><b><?= e($r['contact_code']) ?></b></td>
                    <td><b><?= e($r['company_name']) ?></b></td>
                    <td><?= e($r['contact_person'] ?? '-') ?></td>
                    <td>
                        <?= e($r['phone'] ?? '-') ?><br>
                        <small style="color:#64748b"><?= e($r['email'] ?? '') ?></small>
                    </td>
                    <td>
                        <?= e($r['city'] ?? '-') ?><br>
                        <small style="color:#64748b"><?= e($r['industry'] ?? '') ?></small>
                    </td>
                    <td>
                        <span class="badge <?= $r['lifecycle_status'] === 'Customer' ? 'Won' : 'Qualified' ?>">
                            <?= e($r['lifecycle_status']) ?>
                        </span>
                    </td>
                    <td><?= e($r['sales_name'] ?? '-') ?></td>
                    <td>
                        <a href="contact_form.php?id=<?= $r['contact_id'] ?>">Edit</a> |
                        <a href="contacts.php?delete=<?= $r['contact_id'] ?>" onclick="return confirm('Hapus data contact ini?')" style="color:#dc2626">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="empty">Belum ada data contact. Klik <b>+ Tambah Contact</b> untuk menambahkan.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php require 'footer.php'; ?>