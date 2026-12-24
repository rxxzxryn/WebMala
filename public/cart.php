<?php
require dirname(__DIR__) . '/config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('ล้างตะกร้าแล้ว');
        redirect('/cart.php');
    }
    if ($productId === false || $productId === null || $productId < 1) {
        flash('ไม่พบเมนูที่เลือก', 'error');
        redirect('/cart.php');
    }

    $cart = $_SESSION['cart'] ?? [];
    if ($action === 'add') {
        $stmt = $db->prepare('SELECT id FROM products WHERE id = ? AND is_available = 1');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            flash('เมนูนี้หมดหรือไม่พร้อมขายแล้ว', 'error');
            redirect('/cart.php');
        }
        $cart[$productId] = min(99, (int) ($cart[$productId] ?? 0) + 1);
        flash('เพิ่มเมนูลงตะกร้าแล้ว');
    } elseif ($action === 'update') {
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity === null || $quantity < 0 || $quantity > 99) {
            flash('จำนวนสินค้าต้องอยู่ระหว่าง 0 ถึง 99', 'error');
            redirect('/cart.php');
        }
        if ($quantity === 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = $quantity;
        }
        flash('อัปเดตตะกร้าแล้ว');
    } elseif ($action === 'remove') {
        unset($cart[$productId]);
        flash('นำเมนูออกจากตะกร้าแล้ว');
    } else {
        http_response_code(400);
        exit('Invalid cart action');
    }
    $_SESSION['cart'] = $cart;
    redirect('/cart.php');
}

$cart = $_SESSION['cart'] ?? [];
$items = [];
$subtotal = 0.0;
foreach ($cart as $productId => $quantity) {
    $stmt = $db->prepare('SELECT id, name, price, is_available FROM products WHERE id = ?');
    $id = (int) $productId;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if ($product !== null && (int) $product['is_available'] === 1) {
        $product['quantity'] = (int) $quantity;
        $product['line_total'] = (float) $product['price'] * (int) $quantity;
        $subtotal += $product['line_total'];
        $items[] = $product;
    }
}

$pageTitle = 'ตะกร้าสินค้า';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="section-heading"><h1 class="page-title">ตะกร้าของคุณ</h1><a class="muted" href="/">← เลือกเมนูเพิ่ม</a></div>
<?php if ($items === []): ?>
    <div class="panel empty-state"><h2>ตะกร้ายังว่างอยู่</h2><p>เลือกเมนูหม่าล่าที่ชอบแล้วมาเริ่มออเดอร์กัน</p><a class="button" href="/">ดูเมนู</a></div>
<?php else: ?>
    <div class="cart-layout">
        <section class="panel table-wrap">
            <table>
                <thead><tr><th>รายการ</th><th>ราคา</th><th>จำนวน</th><th>รวม</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td>฿<?= e(money($item['price'])) ?></td>
                        <td>
                            <form class="inline-form" action="/cart.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= e($item['id']) ?>">
                                <input class="quantity-input" type="number" name="quantity" min="0" max="99" value="<?= e($item['quantity']) ?>" aria-label="จำนวน <?= e($item['name']) ?>">
                                <button class="button secondary small" type="submit">อัปเดต</button>
                            </form>
                        </td>
                        <td>฿<?= e(money($item['line_total'])) ?></td>
                        <td>
                            <form action="/cart.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= e($item['id']) ?>">
                                <button class="nav-button" type="submit">ลบ</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        <aside class="panel">
            <h2>สรุปคำสั่งซื้อ</h2>
            <div class="summary-line"><span>ยอดสินค้า</span><strong>฿<?= e(money($subtotal)) ?></strong></div>
            <div class="summary-line"><span>ค่าจัดส่ง</span><span>คำนวณตอน checkout</span></div>
            <div class="form-actions"><a class="button" href="/checkout.php">ดำเนินการสั่งซื้อ</a></div>
            <form action="/cart.php" method="post" style="margin-top:12px">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="clear">
                <button class="button secondary" type="submit">ล้างตะกร้า</button>
            </form>
        </aside>
    </div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
