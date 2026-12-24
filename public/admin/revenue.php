<?php
require dirname(__DIR__, 2) . '/config/bootstrap.php';
require_admin();

$today = new DateTimeImmutable('today');
$defaultStart = $today->modify('first day of this month')->format('Y-m-d');
$defaultEnd = $today->format('Y-m-d');
$startInput = (string) ($_GET['start'] ?? $defaultStart);
$endInput = (string) ($_GET['end'] ?? $defaultEnd);
$startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $startInput);
$startErrors = DateTimeImmutable::getLastErrors();
$endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $endInput);
$endErrors = DateTimeImmutable::getLastErrors();
$error = '';

if (
    $startDate === false
    || ($startErrors !== false && ($startErrors['warning_count'] > 0 || $startErrors['error_count'] > 0))
    || $startDate->format('Y-m-d') !== $startInput
) {
    $error = 'วันที่เริ่มต้นไม่ถูกต้อง';
    $startDate = new DateTimeImmutable($defaultStart);
}
if (
    $endDate === false
    || ($endErrors !== false && ($endErrors['warning_count'] > 0 || $endErrors['error_count'] > 0))
    || $endDate->format('Y-m-d') !== $endInput
) {
    $error = 'วันที่สิ้นสุดไม่ถูกต้อง';
    $endDate = new DateTimeImmutable($defaultEnd);
}
if ($startDate > $endDate) {
    $error = 'วันที่เริ่มต้นต้องไม่อยู่หลังวันที่สิ้นสุด';
    $startDate = new DateTimeImmutable($defaultStart);
    $endDate = new DateTimeImmutable($defaultEnd);
}

$startBound = $startDate->format('Y-m-d') . ' 00:00:00';
$endBound = $endDate->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
$summaryStmt = $db->prepare(
    "SELECT COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS total_sales
     FROM orders
     WHERE status <> 'cancelled' AND created_at >= ? AND created_at < ?"
);
$summaryStmt->bind_param('ss', $startBound, $endBound);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc();
$summary['order_count'] = (int) $summary['order_count'];
$summary['total_sales'] = (float) $summary['total_sales'];
$averageOrder = $summary['order_count'] > 0 ? $summary['total_sales'] / $summary['order_count'] : 0;

$dailyStmt = $db->prepare(
    "SELECT DATE(created_at) AS sale_date, COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS total_sales
     FROM orders
     WHERE status <> 'cancelled' AND created_at >= ? AND created_at < ?
     GROUP BY DATE(created_at)
     ORDER BY sale_date DESC"
);
$dailyStmt->bind_param('ss', $startBound, $endBound);
$dailyStmt->execute();
$dailySales = $dailyStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ordersStmt = $db->prepare(
    "SELECT id, order_number, customer_name, status, total, created_at
     FROM orders
     WHERE status <> 'cancelled' AND created_at >= ? AND created_at < ?
     ORDER BY created_at DESC
     LIMIT 200"
);
$ordersStmt->bind_param('ss', $startBound, $endBound);
$ordersStmt->execute();
$salesOrders = $ordersStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$statusLabels = [
    'pending' => 'รอยืนยัน',
    'confirmed' => 'รับออเดอร์แล้ว',
    'preparing' => 'กำลังเตรียม',
    'ready' => 'พร้อมรับ',
    'completed' => 'สำเร็จ',
];

$pageTitle = 'รายงานรายรับ';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<p class="eyebrow">BACK OFFICE · SALES REPORT</p>
<div class="section-heading"><h1 class="page-title">รายงานรายรับ</h1></div>
<nav class="admin-nav">
    <a class="button secondary" href="/admin/">ภาพรวม</a>
    <a class="button secondary" href="/admin/products.php">จัดการเมนู</a>
    <a class="button secondary" href="/admin/orders.php">จัดการออเดอร์</a>
    <a class="button" href="/admin/revenue.php">รายรับ</a>
</nav>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel">
    <form method="get" class="revenue-filter">
        <div class="field"><label for="start">ตั้งแต่วันที่</label><input id="start" type="date" name="start" required value="<?= e($startDate->format('Y-m-d')) ?>"></div>
        <div class="field"><label for="end">ถึงวันที่</label><input id="end" type="date" name="end" required value="<?= e($endDate->format('Y-m-d')) ?>"></div>
        <button class="button" type="submit">ดูรายงาน</button>
    </form>
    <p class="muted">ยอดนี้รวมทุกออเดอร์ที่ยังไม่ถูกยกเลิก รวมออเดอร์ที่ยังรอดำเนินการ จึงเป็นยอดขายตามคำสั่งซื้อ ไม่ใช่ยอดเงินที่ยืนยันว่าเก็บแล้ว</p>
</section>
<div class="stats-grid">
    <div class="stat-card"><span class="muted">ยอดออเดอร์รวม</span><strong>฿<?= e(money($summary['total_sales'])) ?></strong></div>
    <div class="stat-card"><span class="muted">จำนวนออเดอร์ (ไม่รวมยกเลิก)</span><strong><?= e($summary['order_count']) ?></strong></div>
    <div class="stat-card"><span class="muted">ยอดเฉลี่ยต่อออเดอร์</span><strong>฿<?= e(money($averageOrder)) ?></strong></div>
</div>
<section class="panel table-wrap">
    <h2>สรุปแยกรายวัน</h2>
    <?php if ($dailySales === []): ?>
        <div class="empty-state">ไม่มีออเดอร์ในช่วงวันที่เลือก</div>
    <?php else: ?>
        <table>
            <thead><tr><th>วันที่</th><th>จำนวนออเดอร์</th><th>ยอดตามออเดอร์</th></tr></thead>
            <tbody>
            <?php foreach ($dailySales as $day): ?>
                <tr><td><?= e($day['sale_date']) ?></td><td><?= e($day['order_count']) ?></td><td>฿<?= e(money($day['total_sales'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<section class="panel table-wrap">
    <h2>รายละเอียดออเดอร์<?= count($salesOrders) === 200 ? ' (แสดง 200 รายการล่าสุด)' : '' ?></h2>
    <?php if ($salesOrders === []): ?>
        <div class="empty-state">ไม่มีออเดอร์ในช่วงวันที่เลือก</div>
    <?php else: ?>
        <table>
            <thead><tr><th>เลขออเดอร์</th><th>ลูกค้า</th><th>วันที่</th><th>สถานะ</th><th>ยอดตามออเดอร์</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($salesOrders as $order): ?>
                <tr>
                    <td><?= e($order['order_number']) ?></td>
                    <td><?= e($order['customer_name']) ?></td>
                    <td><?= e($order['created_at']) ?></td>
                    <td><span class="status status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                    <td>฿<?= e(money($order['total'])) ?></td>
                    <td><a href="/admin/orders.php?id=<?= e($order['id']) ?>">รายละเอียด</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
