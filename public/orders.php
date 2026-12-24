<?php
require dirname(__DIR__) . '/config/bootstrap.php';
$user = require_customer();

$stmt = $db->prepare('SELECT id, order_number, fulfillment, status, total, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$statusLabels = [
    'pending' => 'รอยืนยัน',
    'confirmed' => 'รับออเดอร์แล้ว',
    'preparing' => 'กำลังเตรียม',
    'ready' => 'พร้อมรับ',
    'completed' => 'สำเร็จ',
    'cancelled' => 'ยกเลิก',
];
$pageTitle = 'ออเดอร์ของฉัน';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="section-heading"><h1 class="page-title">ออเดอร์ของฉัน</h1><a class="button" href="/">สั่งอาหารเพิ่ม</a></div>
<?php if ($orders === []): ?>
    <div class="panel empty-state"><h2>ยังไม่มีประวัติการสั่งซื้อ</h2><p>เมนูอร่อย ๆ รอคุณอยู่</p></div>
<?php else: ?>
    <div class="panel table-wrap">
        <table>
            <thead><tr><th>เลขออเดอร์</th><th>วันที่</th><th>รับอาหาร</th><th>สถานะ</th><th>ยอดรวม</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= e($order['order_number']) ?></td>
                    <td><?= e($order['created_at']) ?></td>
                    <td><?= $order['fulfillment'] === 'delivery' ? 'จัดส่ง' : 'รับที่ร้าน' ?></td>
                    <td><span class="status status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                    <td>฿<?= e(money($order['total'])) ?></td>
                    <td><a href="/order.php?id=<?= e($order['id']) ?>">รายละเอียด</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
