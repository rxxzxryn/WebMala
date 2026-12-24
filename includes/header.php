<?php
$pageTitle = $pageTitle ?? 'Mala Patiphan';
$viewer = current_user();
$notice = take_flash();
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isAdminArea = $requestPath === '/admin' || str_starts_with($requestPath, '/admin/');
$isCustomer = $viewer !== null && $viewer['role'] === 'customer';
$showCustomerNav = $viewer === null || $isCustomer;
$showLoginWarning = !$isCustomer && $requestPath !== '/login.php';
$ordersHref = $isCustomer ? '/orders.php' : '/login.php';
$messagesHref = $isCustomer ? '/messages.php' : '/login.php';
$cartHref = $isCustomer ? '/cart.php' : '/login.php';
$unreadMessageCount = 0;
if ($isCustomer) {
    $unreadStmt = $db->prepare('SELECT COUNT(*) AS total FROM customer_messages WHERE user_id = ? AND is_read = 0');
    $unreadStmt->bind_param('i', $viewer['id']);
    $unreadStmt->execute();
    $unreadMessageCount = (int) $unreadStmt->get_result()->fetch_assoc()['total'];
}
$isOrdersPage = in_array($requestPath, ['/orders.php', '/order.php'], true);
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Mala Patiphan</title>
    <link rel="stylesheet" href="/assets/style.css">
    <script src="/assets/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <div class="header-left">
        <a class="brand" href="/">MALA<span>PATIPHAN</span></a>
    </div>
    <?php if ($viewer !== null && $viewer['role'] === 'admin'): ?>
        <nav class="mode-switch" aria-label="สลับพื้นที่ใช้งาน">
            <a class="mode-link <?= $isAdminArea ? '' : 'active' ?>" href="/" <?= $isAdminArea ? '' : 'aria-current="page"' ?>>หน้าร้าน</a>
            <a class="mode-link <?= $isAdminArea ? 'active' : '' ?>" href="/admin/" <?= $isAdminArea ? 'aria-current="page"' : '' ?>>หลังบ้าน</a>
        </nav>
    <?php endif; ?>
    <?php if ($showCustomerNav): ?>
        <nav class="customer-nav" aria-label="เมนูลูกค้า">
            <a class="<?= $requestPath === '/' ? 'active' : '' ?>" href="/" <?= $requestPath === '/' ? 'aria-current="page"' : '' ?>>หน้าแรก</a>
            <a class="<?= $isCustomer && $isOrdersPage ? 'active' : '' ?>" href="<?= e($ordersHref) ?>" <?= $isCustomer && $isOrdersPage ? 'aria-current="page"' : '' ?> <?= $showLoginWarning ? 'data-login-warning="true"' : '' ?>>คำสั่งซื้อ</a>
            <a class="<?= $isCustomer && $requestPath === '/messages.php' ? 'active' : '' ?>" href="<?= e($messagesHref) ?>" <?= $isCustomer && $requestPath === '/messages.php' ? 'aria-current="page"' : '' ?> <?= $showLoginWarning ? 'data-login-warning="true"' : '' ?>>
                กล่องข้อความ
                <?php if ($isCustomer && $unreadMessageCount > 0): ?><span class="unread-badge"><?= $unreadMessageCount > 99 ? '99+' : e($unreadMessageCount) ?></span><?php endif; ?>
            </a>
            <a class="<?= $isCustomer && $requestPath === '/cart.php' ? 'active' : '' ?>" href="<?= e($cartHref) ?>" <?= $isCustomer && $requestPath === '/cart.php' ? 'aria-current="page"' : '' ?> <?= $showLoginWarning ? 'data-login-warning="true"' : '' ?>>ตะกร้า</a>
        </nav>
    <?php endif; ?>
    <nav class="main-nav">
        <?php if (!$showCustomerNav): ?><a href="/">เมนู</a><a href="/cart.php">ตะกร้า</a><?php endif; ?>
        <details class="account-menu">
            <?php if ($viewer !== null): ?>
                <?php $accountInitial = mb_substr((string) $viewer['name'], 0, 1, 'UTF-8'); ?>
                <summary class="account-trigger">
                    <span class="account-avatar" aria-hidden="true"><?= e($accountInitial) ?></span>
                    <span class="account-name"><?= e($viewer['name']) ?></span>
                    <span class="account-chevron" aria-hidden="true">⌄</span>
                </summary>
            <?php else: ?>
                <summary class="account-trigger">
                    <span class="account-avatar" aria-hidden="true">♙</span>
                    <span class="account-name">บัญชี</span>
                    <span class="account-chevron" aria-hidden="true">⌄</span>
                </summary>
            <?php endif; ?>
            <div class="account-panel">
                <?php if ($viewer !== null): ?>
                    <div class="account-summary">
                        <strong><?= e($viewer['name']) ?></strong>
                        <span><?= e($viewer['email']) ?></span>
                        <small><?= $viewer['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'สมาชิก' ?></small>
                    </div>
                    <a href="/profile.php">โปรไฟล์และข้อมูลส่วนตัว</a>
                    <?php if ($viewer['role'] === 'customer'): ?>
                        <a href="/orders.php">ออเดอร์ของฉัน</a>
                    <?php else: ?>
                        <a href="/admin/">ไปหน้าหลังบ้าน</a>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="account-summary">
                        <strong>บัญชีผู้ใช้</strong>
                        <span>เข้าสู่ระบบหรือสมัครสมาชิก</span>
                    </div>
                    <a href="/login.php">เข้าสู่ระบบ</a>
                    <a href="/register.php">สมัครสมาชิก</a>
                <?php endif; ?>
                <div class="account-settings" role="group" aria-label="ตั้งค่า">
                    <span class="account-settings-title">ตั้งค่า</span>
                    <button class="theme-choice" type="button" data-theme-choice="light" aria-pressed="true">☀ โทนสว่าง</button>
                    <button class="theme-choice" type="button" data-theme-choice="dark" aria-pressed="false">☾ โทนมืด</button>
                </div>
                <?php if ($viewer !== null): ?>
                    <form action="/logout.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button class="nav-button" type="submit">ออกจากระบบ</button>
                    </form>
                <?php endif; ?>
            </div>
        </details>
    </nav>
    <?php if ($showLoginWarning): ?>
        <dialog class="login-warning" id="login-warning" aria-labelledby="login-warning-title" aria-describedby="login-warning-description">
            <span class="login-warning-icon" aria-hidden="true">!</span>
            <h2 id="login-warning-title">กรุณาเข้าสู่ระบบ</h2>
            <p id="login-warning-description">เข้าสู่ระบบก่อนเพื่อดูคำสั่งซื้อ กล่องข้อความ หรือตะกร้าของคุณ</p>
            <div class="login-warning-actions">
                <button class="button" type="button" data-login-warning-continue>เข้าสู่ระบบ</button>
                <button class="button secondary" type="button" data-login-warning-cancel>ยกเลิก</button>
            </div>
        </dialog>
    <?php endif; ?>
</header>
<main class="page-shell">
    <?php if ($notice !== null): ?>
        <div class="notice notice-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div>
    <?php endif; ?>
