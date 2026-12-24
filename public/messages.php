<?php
require dirname(__DIR__) . '/config/bootstrap.php';
$user = require_customer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') !== 'mark_all_read') {
        http_response_code(400);
        exit('คำสั่งไม่ถูกต้อง');
    }

    $markRead = $db->prepare('UPDATE customer_messages SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $markRead->bind_param('i', $user['id']);
    $markRead->execute();
    flash('อ่านข้อความทั้งหมดแล้ว');
    redirect('/messages.php');
}

$stmt = $db->prepare(
    'SELECT id, order_id, title, body, is_read, created_at
     FROM customer_messages
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC'
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$unreadCount = 0;
foreach ($messages as $message) {
    if ((int) $message['is_read'] === 0) {
        $unreadCount++;
    }
}

$pageTitle = 'กล่องข้อความ';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="section-heading">
    <div>
        <p class="eyebrow">MESSAGE CENTER</p>
        <h1 class="page-title">กล่องข้อความ</h1>
    </div>
    <?php if ($unreadCount > 0): ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="mark_all_read">
            <button class="button secondary" type="submit">อ่านทั้งหมด</button>
        </form>
    <?php endif; ?>
</div>
<p class="muted">ข้อความแจ้งเตือนเกี่ยวกับคำสั่งซื้อและสถานะการจัดเตรียม</p>
<?php if ($messages === []): ?>
    <section class="panel empty-state">
        <h2>ยังไม่มีข้อความ</h2>
        <p>เมื่อร้านอัปเดตสถานะคำสั่งซื้อ ข้อความจะแสดงที่นี่</p>
    </section>
<?php else: ?>
    <div class="message-list">
        <?php foreach ($messages as $message): ?>
            <article class="message-card <?= (int) $message['is_read'] === 0 ? 'message-unread' : '' ?>">
                <div class="message-content">
                    <div class="message-heading">
                        <h2><?= e($message['title']) ?></h2>
                        <?php if ((int) $message['is_read'] === 0): ?><span class="status message-new">ใหม่</span><?php endif; ?>
                    </div>
                    <p><?= e($message['body']) ?></p>
                    <time datetime="<?= e($message['created_at']) ?>"><?= e(date('d/m/Y H:i', strtotime((string) $message['created_at']))) ?></time>
                </div>
                <?php if ($message['order_id'] !== null): ?>
                    <a class="button secondary small" href="/order.php?id=<?= e($message['order_id']) ?>">ดูคำสั่งซื้อ</a>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
