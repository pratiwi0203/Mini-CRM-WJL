<?php
require 'config.php';
login_required();
$title = 'Sales Pipeline & Leads';

$uid = (int)$_SESSION['user']['id'];
$statusFilter = trim($_GET['status'] ?? '');

if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if (is_admin()) {
        $pdo->prepare("DELETE FROM leads WHERE lead_id = ?")->execute([$delId]);
    } else {
        $pdo->prepare("DELETE FROM leads WHERE lead_id = ? AND assigned_sales_id = ?")->execute([$delId, $uid]);
    }
    header('Location: leads.php');
    exit;
}

$sql = "
    SELECT l.*, c.company_name, c.contact_person, u.full_name AS sales_name
    FROM leads l
    JOIN contacts c ON c.contact_id = l.contact_id
    LEFT JOIN users u ON u.user_id = l.assigned_sales_id
    WHERE 1=1
";
$params = [];

if (!is_admin()) {
    $sql .= " AND l.assigned_sales_id = ?";
    $params[] = $uid;
}
if ($statusFilter !== '') {
    $sql .= " AND l.pipeline_status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY l.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

require 'header.php';
?>

<div class="page-head">
    <div>
        <h1>🎯 Sales Pipeline & Leads</h1>
        <p>Pantau peluang penawaran kemasan dan konversi penjualan</p>
    </div>
    <a href="lead_form.php" class="btn">+ Tambah Lead</a>
</div>

<div class="panel">
    <form method="get" class="bar" style="gap:10px">
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <select name="status" style="padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px">
                <option value="">Semua Tahap Pipeline</option>
                <?php foreach (['New', 'Contacted', 'Qualified', 'Won', 'Lost'] as $st): ?>
                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn" type="submit">Filter</button>
            <?php if ($statusFilter !== ''): ?>
                <a href="leads.php" class="btn" style="background:#64748b">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="tablewrap">
        <table>
            <tr>
                <th>Kode</th>
                <th>Perusahaan</th>
                <th>Judul Peluang</th>
                <th>Nilai Estimasi</th>
                <th>Status</th>
                <th>PIC Sales</th>
                <th>Aksi</th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><b><?= e($r['lead_code']) ?></b></td>
                    <td>
                        <b><?= e($r['company_name']) ?></b><br>
                        <small style="color:#64748b">PIC: <?= e($r['contact_person'] ?? '-') ?></small>
                    </td>
                    <td><?= e($r['lead_title']) ?></td>
                    <td><b>Rp <?= number_format((float)$r['estimated_value'], 0, ',', '.') ?></b></td>
                    <td><span class="badge <?= e($r['pipeline_status']) ?>"><?= e($r['pipeline_status']) ?></span></td>
                    <td><?= e($r['sales_name'] ?? '-') ?></td>
                    <td>
                        <a href="followup_form.php?lead_id=<?= $r['lead_id'] ?>">+ Follow-up</a> |
                        <a href="lead_form.php?id=<?= $r['lead_id'] ?>">Edit</a> |
                        <a href="leads.php?delete=<?= $r['lead_id'] ?>" onclick="return confirm('Hapus lead ini?')" style="color:#dc2626">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="empty">Belum ada data lead. Klik <b>+ Tambah Lead</b> untuk membuat peluang baru.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php require 'footer.php'; ?>