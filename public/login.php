<?php
require dirname(__DIR__) . '/config/bootstrap.php';

if (current_user() !== null) {
    redirect(current_user()['role'] === 'admin' ? '/admin/' : '/');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = $db->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    if ($account === null || $account['role'] !== 'customer' || !password_verify($password, $account['password_hash'])) {
        $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $account['id'],
            'name' => $account['name'],
            'email' => $account['email'],
            'role' => 'customer',
        ];
        flash('เข้าสู่ระบบแล้ว');
        redirect('/');
    }
}

$pageTitle = 'เข้าสู่ระบบ';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="form-card">
    <nav class="auth-tabs" aria-label="เลือกประเภทบัญชี">
        <a class="auth-tab active" href="/login.php" aria-current="page">ลูกค้า</a>
        <a class="auth-tab" href="/admin/login.php">แอดมิน</a>
    </nav>
    <p class="eyebrow">WELCOME BACK</p>
    <h1>เข้าสู่ระบบลูกค้า</h1>
    <p class="muted">เข้าสู่ระบบเพื่อสั่งอาหารและติดตามออเดอร์</p>
    <?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="email">อีเมล</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">รหัสผ่าน</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="button" type="submit">เข้าสู่ระบบ</button>
    </form>
    <p class="muted" style="margin:18px 0 0">ยังไม่มีบัญชี? <a href="/register.php">สมัครสมาชิก</a></p>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
