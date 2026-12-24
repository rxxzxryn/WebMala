<?php
require dirname(__DIR__, 2) . '/config/bootstrap.php';

if (current_user() !== null && current_user()['role'] === 'admin') {
    redirect('/admin/');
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
    if ($account === null || $account['role'] !== 'admin' || !password_verify($password, $account['password_hash'])) {
        $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $account['id'],
            'name' => $account['name'],
            'email' => $account['email'],
            'role' => 'admin',
        ];
        flash('เข้าสู่ระบบหลังบ้านแล้ว');
        redirect('/admin/');
    }
}
$adminCount = (int) $db->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'")->fetch_assoc()['total'];

$pageTitle = 'เข้าสู่ระบบแอดมิน';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="form-card">
    <nav class="auth-tabs" aria-label="เลือกประเภทบัญชี">
        <a class="auth-tab" href="/login.php">ลูกค้า</a>
        <a class="auth-tab active" href="/admin/login.php" aria-current="page">แอดมิน</a>
    </nav>
    <p class="eyebrow">STAFF ONLY</p>
    <h1>เข้าสู่ระบบหลังบ้าน</h1>
    <?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="email">อีเมลแอดมิน</label><input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">รหัสผ่าน</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="button" type="submit">เข้าสู่ระบบ</button>
    </form>
    <?php if ($adminCount === 0): ?><p class="muted" style="margin:18px 0 0">ยังไม่มีบัญชีแอดมิน? <a href="/admin/setup.php">ตั้งค่าบัญชีแอดมินครั้งแรก</a></p><?php endif; ?>
</section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
