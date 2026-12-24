<?php
require dirname(__DIR__) . '/config/bootstrap.php';

if (current_user() !== null) {
    redirect(current_user()['role'] === 'admin' ? '/admin/' : '/');
}

$error = '';
$name = '';
$email = '';
$phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'กรุณากรอกชื่อ อีเมล และรหัสผ่านอย่างน้อย 8 ตัวอักษรให้ถูกต้อง';
    } elseif ($password !== $confirmPassword) {
        $error = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';
    } else {
        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, "customer")');
            $stmt->bind_param('ssss', $name, $email, $phone, $passwordHash);
            $stmt->execute();
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $db->insert_id,
                'name' => $name,
                'email' => $email,
                'role' => 'customer',
            ];
            flash('สมัครสมาชิกสำเร็จ เลือกเมนูที่ชอบได้เลย');
            redirect('/');
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                $error = 'อีเมลนี้ถูกใช้สมัครสมาชิกแล้ว';
            } else {
                throw $exception;
            }
        }
    }
}

$pageTitle = 'สมัครสมาชิก';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="form-card">
    <p class="eyebrow">JOIN MALA PATIPHAN</p>
    <h1>สมัครสมาชิก</h1>
    <p class="muted">สมัครก่อนสั่งซื้อ เพื่อดูประวัติและติดตามออเดอร์ของคุณ</p>
    <?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="name">ชื่อที่ใช้รับออเดอร์</label><input id="name" name="name" maxlength="120" required value="<?= e($name) ?>"></div>
        <div class="field"><label for="email">อีเมล</label><input id="email" name="email" type="email" maxlength="190" autocomplete="email" required value="<?= e($email) ?>"></div>
        <div class="field"><label for="phone">เบอร์โทรศัพท์</label><input id="phone" name="phone" type="tel" maxlength="30" autocomplete="tel" value="<?= e($phone) ?>"></div>
        <div class="field"><label for="password">รหัสผ่าน (อย่างน้อย 8 ตัวอักษร)</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
        <div class="field"><label for="confirm_password">ยืนยันรหัสผ่าน</label><input id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required></div>
        <button class="button" type="submit">สมัครสมาชิก</button>
    </form>
    <p class="muted" style="margin:18px 0 0">มีบัญชีแล้ว? <a href="/login.php">เข้าสู่ระบบ</a></p>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
