<?php
require dirname(__DIR__, 2) . '/config/bootstrap.php';
require_admin();

$allowedStatuses = ['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'];
$statusLabels = [
    'pending' => 'รอยืนยัน',
    'confirmed' => 'รับออเดอร์แล้ว',
    'preparing' => 'กำลังเตรียม',
    'ready' => 'พร้อมรับ',
    'completed' => 'สำเร็จ',
    'cancelled' => 'ยกเลิก',
];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string) ($_POST['status'] ?? '');
    if ($orderId === false || $orderId === null || $orderId < 1 || !in_array($status, $allowedStatuses, true)) {
        $error = 'ข้อมูลสถานะออเดอร์ไม่ถูกต้อง';
    } else {
        $db->begin_transaction();
        try {
            $findOrder = $db->prepare('SELECT user_id, order_number, status FROM orders WHERE id = ? FOR UPDATE');
            $findOrder->bind_param('i', $orderId);
            $findOrder->execute();
            $order = $findOrder->get_result()->fetch_assoc();

            if ($order === null) {
                $db->rollback();
                $error = 'ไม่พบออเดอร์ที่ต้องการอัปเดต';
            } elseif ($order['status'] === $status) {
                $db->commit();
                flash('สถานะออเดอร์ไม่มีการเปลี่ยนแปลง');
                redirect('/admin/orders.php' . (isset($_GET['id']) ? '?id=' . (int) $_GET['id'] : ''));
            } else {
                $updateOrder = $db->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $updateOrder->bind_param('si', $status, $orderId);
                $updateOrder->execute();

                $messageTitle = 'อัปเดตสถานะคำสั่งซื้อ';
                $messageBody = 'คำสั่งซื้อ ' . $order['order_number'] . ' ของคุณเปลี่ยนสถานะเป็น ' . $statusLabels[$status];
                $message = $db->prepare(
                    'INSERT INTO customer_messages (user_id, order_id, title, body) VALUES (?, ?, ?, ?)'
                );
                $messageUserId = (int) $order['user_id'];
                $messageOrderId = (int) $orderId;
                $message->bind_param('iiss', $messageUserId, $messageOrderId, $messageTitle, $messageBody);
                $message->execute();
                $db->commit();

                flash('อัปเดตสถานะและส่งข้อความแจ้งลูกค้าแล้ว');
                redirect('/admin/orders.php' . (isset($_GET['id']) ? '?id=' . (int) $_GET['id'] : ''));
            }
        } catch (Throwable $exception) {
            $db->rollback();
            throw $exception;
        }
    }
}

$selectedOrder = null;
$selectedItems = [];
$selectedId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($selectedId !== false && $selectedId !== null && $selectedId > 0) {
    $stmt = $db->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->bind_param('i', $selectedId);
    $stmt->execute();
    $selectedOrder = $stmt->get_result()->fetch_assoc();
    if ($selectedOrder !== null) {
        $itemStmt = $db->prepare('SELECT product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = ? ORDER BY id');
        $itemStmt->bind_param('i', $selectedId);
        $itemStmt->execute();
        $selectedItems = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

$orders = $db->query(
    'SELECT id, order_number, customer_name, phone, fulfillment, status, total, created_at
     FROM orders ORDER BY FIELD(status, \'pending\', \'confirmed\', \'preparing\', \'ready\', \'completed\', \'cancelled\'), created_at DESC LIMIT 100'
)->fetch_all(MYSQLI_ASSOC);
$pendingCount = (int) $db->query("SELECT COUNT(*) AS total FROM orders WHERE status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'จัดการออเดอร์';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<p class="eyebrow">BACK OFFICE</p>
<div class="section-heading"><h1 class="page-title">จัดการออเดอร์</h1></div>
<nav class="admin-nav">
    <a class="button secondary" href="/admin/">ภาพรวม</a>
    <a class="button secondary" href="/admin/products.php">จัดการเมนู</a>
    <a class="button" href="/admin/orders.php">จัดการออเดอร์</a>
    <a class="button secondary" href="/admin/revenue.php">รายรับ</a>
</nav>
<div class="notice">มี <strong><?= e($pendingCount) ?></strong> ออเดอร์ใหม่ที่รอยืนยัน · ออเดอร์ใหม่จะแสดงไว้ด้านบน</div>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['id'])): ?>
    <section class="panel">
        <?php if ($selectedOrder === null): ?>
            <p>ไม่พบออเดอร์นี้</p>
        <?php else: ?>
            <h2>ออเดอร์ <?= e($selectedOrder['order_number']) ?></h2>
            <p><?= e($selectedOrder['customer_name']) ?> · <?= e($selectedOrder['phone']) ?></p>
            <p><?= $selectedOrder['fulfillment'] === 'delivery' ? 'จัดส่ง: ' . e($selectedOrder['delivery_address']) : 'รับที่ร้าน' ?></p>
            <?php if ($selectedOrder['note'] !== ''): ?><p class="muted">หมายเหตุ: <?= e($selectedOrder['note']) ?></p><?php endif; ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>รายการ</th><th>ราคาต่อหน่วย</th><th>จำนวน</th><th>รวม</th></tr></thead>
                    <tbody><?php foreach ($selectedItems as $item): ?><tr><td><?= e($item['product_name']) ?></td><td>฿<?= e(money($item['unit_price'])) ?></td><td><?= e($item['quantity']) ?></td><td>฿<?= e(money($item['line_total'])) ?></td></tr><?php endforeach; ?></tbody>
                </table>
            </div>
            <p><strong>ยอดรวม ฿<?= e(money($selectedOrder['total'])) ?></strong></p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<section class="panel table-wrap">
    <h2>ออเดอร์ล่าสุด (สูงสุด 100 รายการ)</h2>
    <?php if ($orders === []): ?>
        <div class="empty-state">ยังไม่มีออเดอร์</div>
    <?php else: ?>
        <table>
            <thead><tr><th>เลขออเดอร์</th><th>ลูกค้า</th><th>วันที่</th><th>รับอาหาร</th><th>ยอดรวม</th><th>สถานะ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= e($order['order_number']) ?></td>
                    <td><?= e($order['customer_name']) ?><br><span class="muted"><?= e($order['phone']) ?></span></td>
                    <td><?= e($order['created_at']) ?></td>
                    <td><?= $order['fulfillment'] === 'delivery' ? 'จัดส่ง' : 'รับที่ร้าน' ?></td>
                    <td>฿<?= e(money($order['total'])) ?></td>
                    <td>
                        <form class="inline-form" method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                            <select class="table-input" name="status" aria-label="สถานะออเดอร์ <?= e($order['order_number']) ?>">
                                <?php foreach ($allowedStatuses as $status): ?>
                                    <option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= e($statusLabels[$status]) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="button secondary small" type="submit">บันทึก</button>
                        </form>
                    </td>
                    <td><a href="/admin/orders.php?id=<?= e($order['id']) ?>">รายละเอียด</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
