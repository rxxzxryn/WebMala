<?php
require dirname(__DIR__, 2) . '/config/bootstrap.php';
require_admin();

$stats = [
    'pending_orders' => (int) $db->query("SELECT COUNT(*) AS total FROM orders WHERE status = 'pending'")->fetch_assoc()['total'],
    'today_sales' => (float) $db->query("SELECT COALESCE(SUM(total), 0) AS total FROM orders WHERE status <> 'cancelled' AND DATE(created_at) = CURDATE()")->fetch_assoc()['total'],
    'month_sales' => (float) $db->query("SELECT COALESCE(SUM(total), 0) AS total FROM orders WHERE status <> 'cancelled' AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetch_assoc()['total'],
    'products' => (int) $db->query('SELECT COUNT(*) AS total FROM products WHERE is_available = 1')->fetch_assoc()['total'],
    'customers' => (int) $db->query("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'")->fetch_assoc()['total'],
];
$openOrders = $db->query(
    'SELECT id, order_number, customer_name, fulfillment, status, total, created_at
     FROM orders
     WHERE status NOT IN (\'completed\', \'cancelled\')
     ORDER BY FIELD(status, \'pending\', \'confirmed\', \'preparing\', \'ready\'), created_at DESC
     LIMIT 10'
)->fetch_all(MYSQLI_ASSOC);
$statusLabels = [
    'pending' => 'รอยืนยัน',
    'confirmed' => 'รับออเดอร์แล้ว',
    'preparing' => 'กำลังเตรียม',
    'ready' => 'พร้อมรับ',
    'completed' => 'สำเร็จ',
    'cancelled' => 'ยกเลิก',
];

$pageTitle = 'ภาพรวมหลังบ้าน';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<p class="eyebrow">MALA PATIPHAN · BACK OFFICE</p>
<div class="section-heading"><h1 class="page-title">ภาพรวมร้าน</h1><span class="muted">เข้าสู่ระบบในชื่อ <?= e(current_user()['name']) ?></span></div>
<nav class="admin-nav">
    <a class="button" href="/admin/">ภาพรวม</a>
    <a class="button secondary" href="/admin/products.php">จัดการเมนู</a>
    <a class="button secondary" href="/admin/orders.php">จัดการออเดอร์</a>
    <a class="button secondary" href="/admin/revenue.php">รายรับ</a>
</nav>
<div class="stats-grid">
    <div class="stat-card"><span class="muted">ออเดอร์ใหม่ที่รอยืนยัน</span><strong><?= e($stats['pending_orders']) ?></strong></div>
    <div class="stat-card"><span class="muted">ยอดออเดอร์วันนี้ (ไม่รวมยกเลิก)</span><strong>฿<?= e(money($stats['today_sales'])) ?></strong></div>
    <div class="stat-card"><span class="muted">ยอดออเดอร์เดือนนี้ (ไม่รวมยกเลิก)</span><strong>฿<?= e(money($stats['month_sales'])) ?></strong></div>
    <div class="stat-card"><span class="muted">เมนูที่เปิดขาย</span><strong><?= e($stats['products']) ?></strong></div>
    <div class="stat-card"><span class="muted">สมาชิกทั้งหมด</span><strong><?= e($stats['customers']) ?></strong></div>
</div>
<section class="panel table-wrap">
    <div class="section-heading">
        <h2>คิวออเดอร์ที่ต้องจัดการ</h2>
        <a class="button small" href="/admin/orders.php">เปิดหน้ารับออเดอร์</a>
    </div>
    <?php if ($openOrders === []): ?>
        <div class="empty-state">ไม่มีออเดอร์ที่รอดำเนินการ</div>
    <?php else: ?>
        <table>
            <thead><tr><th>เลขออเดอร์</th><th>ลูกค้า</th><th>วันที่</th><th>รับอาหาร</th><th>สถานะ</th><th>ยอดรวม</th></tr></thead>
            <tbody>
            <?php foreach ($openOrders as $order): ?>
                <tr>
                    <td><a href="/admin/orders.php?id=<?= e($order['id']) ?>"><?= e($order['order_number']) ?></a></td>
                    <td><?= e($order['customer_name']) ?></td>
                    <td><?= e($order['created_at']) ?></td>
                    <td><?= $order['fulfillment'] === 'delivery' ? 'จัดส่ง' : 'รับที่ร้าน' ?></td>
                    <td><span class="status status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                    <td>฿<?= e(money($order['total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
