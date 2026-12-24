<?php
require dirname(__DIR__, 2) . '/config/bootstrap.php';

$adminCount = (int) $db->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'")->fetch_assoc()['total'];
if ($adminCount > 0) {
    http_response_code(404);
    exit('ตั้งค่าบัญชีแอดมินเสร็จแล้ว');
}

$setupKey = getenv('ADMIN_SETUP_KEY');
$error = '';
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $providedKey = (string) ($_POST['setup_key'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    if (!is_string($setupKey) || $setupKey === '') {
        $error = 'ยังไม่ได้ตั้ง ADMIN_SETUP_KEY ในไฟล์ .env';
    } elseif (!hash_equals($setupKey, $providedKey)) {
        $error = 'Setup key ไม่ถูกต้อง';
    } elseif ($name === '' || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'กรุณากรอกชื่อและอีเมลให้ถูกต้อง';
    } elseif (strlen($password) < 12) {
        $error = 'รหัสผ่านแอดมินต้องมีอย่างน้อย 12 ตัวอักษร';
    } elseif ($password !== $confirmPassword) {
        $error = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';
    } else {
        $db->begin_transaction();
        try {
            $lock = $db->query("SELECT id FROM users WHERE role = 'admin' FOR UPDATE");
            if ($lock->num_rows > 0) {
                $db->rollback();
                http_response_code(404);
                exit('ตั้งค่าบัญชีแอดมินเสร็จแล้ว');
            }
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "admin")');
            $stmt->bind_param('sss', $name, $email, $passwordHash);
            $stmt->execute();
            $db->commit();
            flash('สร้างบัญชีแอดมินเรียบร้อย กรุณาเข้าสู่ระบบ');
            redirect('/admin/login.php');
        } catch (mysqli_sql_exception $exception) {
            $db->rollback();
            if ((int) $exception->getCode() === 1062) {
                $error = 'อีเมลนี้ถูกใช้แล้ว';
            } else {
                throw $exception;
            }
        } catch (Throwable $exception) {
            $db->rollback();
            throw $exception;
        }
    }
}

$pageTitle = 'ตั้งค่าแอดมิน';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="form-card">
    <p class="eyebrow">ONE-TIME SETUP</p>
    <h1>สร้างบัญชีแอดมิน</h1>
    <p class="muted">หน้านี้ใช้ได้ครั้งเดียว ตั้งรหัสผ่านที่คาดเดายากและเก็บ setup key เป็นความลับ</p>
    <?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="setup_key">Setup key</label><input id="setup_key" name="setup_key" type="password" autocomplete="off" required></div>
        <div class="field"><label for="name">ชื่อแอดมิน</label><input id="name" name="name" maxlength="120" required value="<?= e($name) ?>"></div>
        <div class="field"><label for="email">อีเมล</label><input id="email" name="email" type="email" maxlength="190" required value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">รหัสผ่าน (อย่างน้อย 12 ตัวอักษร)</label><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required></div>
        <div class="field"><label for="confirm_password">ยืนยันรหัสผ่าน</label><input id="confirm_password" name="confirm_password" type="password" minlength="12" autocomplete="new-password" required></div>
        <button class="button" type="submit">สร้างบัญชีแอดมิน</button>
    </form>
</section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
