<?php
require 'config.php';
admin_required();
$title = 'Kelola Pengguna';

$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}

if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId !== (int)$_SESSION['user']['id']) {
        $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$delId]);
    }
    header('Location: users.php');
    exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['user_id'] ?? 0);
    $fullName = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $role     = $_POST['role'];
    $status   = $_POST['account_status'];
    $pass     = $_POST['password'] ?? '';

    try {
        if ($id > 0) {
            if ($pass !== '') {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET full_name=?, username=?, email=?, phone=?, role=?, account_status=?, password_hash=? WHERE user_id=?")
                    ->execute([$fullName, $username, $email, $phone, $role, $status, $hash, $id]);
            } else {
                $pdo->prepare("UPDATE users SET full_name=?, username=?, email=?, phone=?, role=?, account_status=? WHERE user_id=?")
                    ->execute([$fullName, $username, $email, $phone, $role, $status, $id]);
            }
        } else {
            $hash = password_hash($pass ?: 'sales123', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (full_name, username, email, phone, password_hash, role, account_status) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$fullName, $username, $email, $phone, $hash, $role, $status]);
        }
        header('Location: users.php');
        exit;
    } catch (PDOException $e) {
        $msg = 'Username sudah digunakan atau data tidak valid.';
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
require 'header.php';
?>
<style>
    .pw-wrap { position: relative; display: flex; align-items: center; }
    .pw-wrap input { width: 100%; padding-right: 75px; }
    .pw-toggle {
        position: absolute; right: 10px; background: none; border: none;
        color: #1e40af; font-size: 12px; font-weight: 600; cursor: pointer;
    }
</style>

<div class="panel">
    <h3><?= $edit ? 'Edit Pengguna' : 'Tambah Akun Pengguna (Admin / Sales)' ?></h3>
    <?php if ($msg) echo '<p style="color:red">' . e($msg) . '</p>'; ?>
    <form method="post">
        <input type="hidden" name="user_id" value="<?= e($edit['user_id'] ?? 0) ?>">
        <div class="field"><label>Nama Lengkap *</label><input name="full_name" value="<?= e($edit['full_name'] ?? '') ?>" required></div>
        <div class="field"><label>Username *</label><input name="username" value="<?= e($edit['username'] ?? '') ?>" required></div>
        <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></div>
        <div class="field"><label>No. Telepon</label><input name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
        <div class="field">
            <label>Password <?= $edit ? '(Kosongkan jika tidak diubah)' : '(Default: sales123)' ?></label>
            <div class="pw-wrap">
                <input id="pwUser" type="password" name="password" <?= $edit ? '' : 'required' ?>>
                <button type="button" class="pw-toggle" onclick="togglePw('pwUser', this)">Lihat</button>
            </div>
        </div>
        <div class="field">
            <label>Role *</label>
            <select name="role">
                <?php foreach (['Sales', 'Admin'] as $r): ?>
                    <option value="<?= $r ?>" <?= (($edit['role'] ?? 'Sales') === $r) ? 'selected' : '' ?>><?= $r ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label>Status Akun *</label>
            <select name="account_status">
                <?php foreach (['Aktif', 'Nonaktif'] as $st): ?>
                    <option value="<?= $st ?>" <?= (($edit['account_status'] ?? 'Aktif') === $st) ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn">Simpan Pengguna</button>
        <?php if ($edit): ?><a class="btn" href="users.php" style="background:#667">Batal</a><?php endif; ?>
    </form>
</div>

<div class="panel">
    <h3>Daftar Pengguna</h3>
    <div class="tablewrap">
        <table>
            <tr>
                <th>Nama</th>
                <th>Username</th>
                <th>Email</th>
                <th>Telepon</th>
                <th>Role</th>
                <th>Status</th>
                <th>Login Terakhir</th>
                <th>Aksi</th>
            </tr>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><?= e($u['email'] ?? '-') ?></td>
                    <td><?= e($u['phone'] ?? '-') ?></td>
                    <td><b><?= e($u['role']) ?></b></td>
                    <td><?= e($u['account_status']) ?></td>
                    <td><?= e($u['last_login'] ?? '-') ?></td>
                    <td>
                        <a href="users.php?edit=<?= $u['user_id'] ?>">Edit</a>
                        <?php if ($u['user_id'] != $_SESSION['user']['id']): ?>
                            | <a href="users.php?delete=<?= $u['user_id'] ?>" onclick="return confirm('Hapus user ini?')">Hapus</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<script>
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    if (inp.type === 'password') {
        inp.type = 'text';
        btn.textContent = 'Sembunyi';
    } else {
        inp.type = 'password';
        btn.textContent = 'Lihat';
    }
}
</script>
<?php require 'footer.php'; ?>