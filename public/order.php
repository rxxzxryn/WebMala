<?php
require dirname(__DIR__) . '/config/bootstrap.php';
$user = require_customer();
$orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($orderId === false || $orderId === null || $orderId < 1) {
    http_response_code(404);
    exit('ไม่พบคำสั่งซื้อ');
}

$stmt = $db->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $orderId, $user['id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
if ($order === null) {
    http_response_code(404);
    exit('ไม่พบคำสั่งซื้อ');
}
$itemStmt = $db->prepare('SELECT product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = ? ORDER BY id');
$itemStmt->bind_param('i', $orderId);
$itemStmt->execute();
$items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$statusLabels = [
    'pending' => 'รอยืนยัน',
    'confirmed' => 'รับออเดอร์แล้ว',
    'preparing' => 'กำลังเตรียม',
    'ready' => 'พร้อมรับ',
    'completed' => 'สำเร็จ',
    'cancelled' => 'ยกเลิก',
];

$pageTitle = 'รายละเอียดออเดอร์';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="section-heading">
    <div><p class="eyebrow">ORDER <?= e($order['order_number']) ?></p><h1 class="page-title">รายละเอียดคำสั่งซื้อ</h1></div>
    <span class="status status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span>
</div>
<div class="cart-layout">
    <section class="panel table-wrap">
        <table>
            <thead><tr><th>รายการ</th><th>ราคา/หน่วย</th><th>จำนวน</th><th>รวม</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr><td><?= e($item['product_name']) ?></td><td>฿<?= e(money($item['unit_price'])) ?></td><td><?= e($item['quantity']) ?></td><td>฿<?= e(money($item['line_total'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <aside class="panel">
        <h2>ข้อมูลรับอาหาร</h2>
        <p><?= e($order['customer_name']) ?><br><?= e($order['phone']) ?></p>
        <p><?= $order['fulfillment'] === 'delivery' ? 'จัดส่ง: ' . e($order['delivery_address']) : 'รับที่ร้าน' ?></p>
        <?php if ($order['note'] !== ''): ?><p class="muted">หมายเหตุ: <?= e($order['note']) ?></p><?php endif; ?>
        <div class="summary-line"><span>ยอดสินค้า</span><strong>฿<?= e(money($order['subtotal'])) ?></strong></div>
        <div class="summary-line"><span>ค่าจัดส่ง</span><strong>฿<?= e(money($order['delivery_fee'])) ?></strong></div>
        <div class="summary-line summary-total"><span>ยอดรวม</span><strong>฿<?= e(money($order['total'])) ?></strong></div>
    </aside>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
