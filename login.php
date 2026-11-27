<?php
require 'config.php';
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = $pdo->prepare("SELECT * FROM users WHERE username = ? AND account_status = 'Aktif'");
    $q->execute([trim($_POST['username'])]);
    $u = $q->fetch();

    if ($u && password_verify($_POST['password'], $u['password_hash'])) {
        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?")->execute([$u['user_id']]);
        $_SESSION['user'] = [
            'id'   => $u['user_id'],
            'name' => $u['full_name'],
            'role' => $u['role']
        ];
        header('Location: index.php');
        exit;
    }
    $err = 'Username atau password salah atau akun nonaktif.';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login WJL CRM</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .pw-wrap { position: relative; display: flex; align-items: center; }
        .pw-wrap input { width: 100%; padding-right: 65px; }
        .pw-toggle {
            position: absolute; right: 10px; background: none; border: none;
            color: #1e40af; font-size: 12px; font-weight: 600; cursor: pointer;
        }
    </style>
</head>
<body class="login">
    <form class="loginbox" method="post">
        <h2>WJL Packaging CRM</h2>
        <p>PT Wangsa Jatra Lestari · Three Serangkai Group</p>
        <?php if ($err) echo '<p style="color:red">' . e($err) . '</p>'; ?>
        <div class="field">
            <label>Username</label>
            <input name="username" required>
        </div>
        <div class="field">
            <label>Password</label>
            <div class="pw-wrap">
                <input id="pwLogin" name="password" type="password" required>
                <button type="button" class="pw-toggle" onclick="togglePw('pwLogin', this)">Lihat</button>
            </div>
        </div>
        <button class="btn" style="width:100%">Masuk</button>
    </form>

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
</body>
</html>