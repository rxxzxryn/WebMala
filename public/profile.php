<?php
require dirname(__DIR__) . '/config/bootstrap.php';

$user = current_user();
if ($user === null) {
    flash('กรุณาเข้าสู่ระบบเพื่อดูโปรไฟล์', 'error');
    redirect('/login.php');
}

$stmt = $db->prepare('SELECT name, email, phone, address, created_at FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
if ($profile === null) {
    http_response_code(404);
    exit('ไม่พบบัญชีผู้ใช้');
}

$error = '';
$name = (string) $profile['name'];
$phone = (string) $profile['phone'];
$address = (string) ($profile['address'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));

    if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
        $error = 'กรุณากรอกชื่อไม่เกิน 120 ตัวอักษร';
    } elseif (mb_strlen($phone, 'UTF-8') > 30) {
        $error = 'เบอร์โทรศัพท์ต้องไม่เกิน 30 ตัวอักษร';
    } elseif (mb_strlen($address, 'UTF-8') > 2000) {
        $error = 'ที่อยู่ต้องไม่เกิน 2,000 ตัวอักษร';
    } else {
        $update = $db->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
        $update->bind_param('sssi', $name, $phone, $address, $user['id']);
        $update->execute();
        $_SESSION['user']['name'] = $name;
        flash('บันทึกข้อมูลโปรไฟล์แล้ว');
        redirect('/profile.php');
    }
}

$pageTitle = 'โปรไฟล์ของฉัน';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="form-card wide profile-card">
    <p class="eyebrow">MY ACCOUNT</p>
    <h1>โปรไฟล์และข้อมูลส่วนตัว</h1>
    <p class="muted">จัดการข้อมูลติดต่อที่ใช้สำหรับรับออเดอร์ของคุณ</p>

    <div class="profile-overview">
        <span class="account-avatar profile-avatar" aria-hidden="true"><?= e(mb_substr($name, 0, 1, 'UTF-8')) ?></span>
        <div>
            <strong><?= e($name) ?></strong>
            <span><?= $user['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'สมาชิก' ?></span>
        </div>
        <span class="profile-since">สมาชิกตั้งแต่ <?= e(date('d/m/Y', strtotime((string) $profile['created_at']))) ?></span>
    </div>

    <?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field">
            <label for="name">ชื่อที่ใช้รับออเดอร์</label>
            <input id="name" name="name" maxlength="120" autocomplete="name" required value="<?= e($name) ?>">
        </div>
        <div class="field">
            <label for="email">อีเมล</label>
            <input id="email" type="email" value="<?= e($profile['email']) ?>" readonly>
            <small class="muted">อีเมลใช้เข้าสู่ระบบ และไม่สามารถแก้ไขจากหน้านี้ได้</small>
        </div>
        <div class="field">
            <label for="phone">เบอร์โทรศัพท์</label>
            <input id="phone" name="phone" type="tel" maxlength="30" autocomplete="tel" value="<?= e($phone) ?>">
        </div>
        <div class="field">
            <label for="address">ที่อยู่สำหรับจัดส่ง</label>
            <textarea id="address" name="address" maxlength="2000" autocomplete="street-address"><?= e($address) ?></textarea>
        </div>
        <div class="form-actions">
            <button class="button" type="submit">บันทึกข้อมูล</button>
            <a class="button secondary" href="<?= $user['role'] === 'admin' ? '/admin/' : '/' ?>">กลับหน้าหลัก</a>
        </div>
    </form>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
