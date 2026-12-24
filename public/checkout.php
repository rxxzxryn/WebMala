<?php
require dirname(__DIR__) . '/config/bootstrap.php';
$user = require_customer();

$cart = $_SESSION['cart'] ?? [];
if ($cart === []) {
    flash('เพิ่มเมนูลงตะกร้าก่อนสั่งซื้อ', 'error');
    redirect('/cart.php');
}

$error = '';
$name = (string) $user['name'];
$phone = '';
$address = '';
$profileStmt = $db->prepare('SELECT phone, address FROM users WHERE id = ?');
$profileStmt->bind_param('i', $user['id']);
$profileStmt->execute();
$profile = $profileStmt->get_result()->fetch_assoc();
if ($profile !== null) {
    $phone = (string) $profile['phone'];
    $address = (string) ($profile['address'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['customer_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['delivery_address'] ?? ''));
    $fulfillment = (string) ($_POST['fulfillment'] ?? '');
    $note = trim((string) ($_POST['note'] ?? ''));
    if ($name === '' || strlen($name) > 120 || $phone === '' || strlen($phone) > 30 || strlen($note) > 500) {
        $error = 'กรุณากรอกชื่อและเบอร์โทรศัพท์ให้ถูกต้อง';
    } elseif (!in_array($fulfillment, ['pickup', 'delivery'], true)) {
        $error = 'กรุณาเลือกวิธีรับอาหาร';
    } elseif ($fulfillment === 'delivery' && ($address === '' || strlen($address) > 2000)) {
        $error = 'กรุณากรอกที่อยู่จัดส่ง';
    } else {
        $deliveryFee = $fulfillment === 'delivery' ? 25.00 : 0.00;
        $db->begin_transaction();
        try {
            $lockedItems = [];
            $subtotal = 0.0;
            $productStmt = $db->prepare('SELECT id, name, price FROM products WHERE id = ? AND is_available = 1 FOR UPDATE');
            foreach ($cart as $productId => $quantity) {
                $id = (int) $productId;
                $quantity = max(1, min(99, (int) $quantity));
                $productStmt->bind_param('i', $id);
                $productStmt->execute();
                $product = $productStmt->get_result()->fetch_assoc();
                if ($product === null) {
                    throw new DomainException('มีเมนูในตะกร้าที่ไม่พร้อมขายแล้ว กรุณาตรวจสอบตะกร้าอีกครั้ง');
                }
                $product['quantity'] = $quantity;
                $product['line_total'] = (float) $product['price'] * $quantity;
                $subtotal += $product['line_total'];
                $lockedItems[] = $product;
            }
            if ($lockedItems === []) {
                throw new DomainException('ตะกร้าสินค้าว่าง กรุณาเลือกเมนูใหม่');
            }

            $total = $subtotal + $deliveryFee;
            $orderNumber = 'ML' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $db->prepare(
                'INSERT INTO orders (order_number, user_id, customer_name, phone, fulfillment, delivery_address, note, subtotal, delivery_fee, total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'sisssssddd',
                $orderNumber,
                $user['id'],
                $name,
                $phone,
                $fulfillment,
                $address,
                $note,
                $subtotal,
                $deliveryFee,
                $total
            );
            $stmt->execute();
            $orderId = $db->insert_id;

            $itemStmt = $db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($lockedItems as $item) {
                $productId = (int) $item['id'];
                $productName = (string) $item['name'];
                $price = (float) $item['price'];
                $quantity = (int) $item['quantity'];
                $lineTotal = (float) $item['line_total'];
                $itemStmt->bind_param('iisdid', $orderId, $productId, $productName, $price, $quantity, $lineTotal);
                $itemStmt->execute();
            }

            $updateUser = $db->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
            $updateUser->bind_param('sssi', $name, $phone, $address, $user['id']);
            $updateUser->execute();
            $db->commit();
            $_SESSION['cart'] = [];
            $_SESSION['user']['name'] = $name;
            flash('รับออเดอร์แล้ว ขอบคุณที่สั่งอาหารกับเรา');
            redirect('/order.php?id=' . $orderId);
        } catch (DomainException $exception) {
            $db->rollback();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            $db->rollback();
            throw $exception;
        }
    }
}

$pageTitle = 'ยืนยันคำสั่งซื้อ';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="form-card wide">
    <p class="eyebrow">CHECKOUT</p>
    <h1>ยืนยันคำสั่งซื้อ</h1>
    <p class="muted">ชำระเงินสดตอนรับอาหาร · ค่าจัดส่ง 25 บาท</p>
    <?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="checkout-layout">
            <div>
                <div class="field"><label for="customer_name">ชื่อผู้รับ</label><input id="customer_name" name="customer_name" maxlength="120" required value="<?= e($name) ?>"></div>
                <div class="field"><label for="phone">เบอร์โทรศัพท์</label><input id="phone" name="phone" type="tel" maxlength="30" required value="<?= e($phone) ?>"></div>
                <div class="field">
                    <label for="fulfillment">วิธีรับอาหาร</label>
                    <select id="fulfillment" name="fulfillment" required>
                        <option value="pickup">รับที่ร้าน · ไม่มีค่าจัดส่ง</option>
                        <option value="delivery" <?= ($_POST['fulfillment'] ?? '') === 'delivery' ? 'selected' : '' ?>>จัดส่ง · 25 บาท</option>
                    </select>
                </div>
                <div class="field"><label for="delivery_address">ที่อยู่จัดส่ง (กรอกเมื่อเลือกจัดส่ง)</label><textarea id="delivery_address" name="delivery_address" maxlength="2000"><?= e($address) ?></textarea></div>
                <div class="field"><label for="note">หมายเหตุถึงร้าน (ไม่บังคับ)</label><textarea id="note" name="note" maxlength="500"><?= e($_POST['note'] ?? '') ?></textarea></div>
            </div>
            <aside class="panel">
                <h2>รายการในตะกร้า</h2>
                <?php foreach ($cart as $productId => $quantity): ?>
                    <?php
                    $summaryStmt = $db->prepare('SELECT name, price FROM products WHERE id = ?');
                    $summaryId = (int) $productId;
                    $summaryStmt->bind_param('i', $summaryId);
                    $summaryStmt->execute();
                    $summaryItem = $summaryStmt->get_result()->fetch_assoc();
                    ?>
                    <?php if ($summaryItem !== null): ?>
                        <div class="summary-line"><span><?= e($summaryItem['name']) ?> × <?= e($quantity) ?></span><strong>฿<?= e(money((float) $summaryItem['price'] * (int) $quantity)) ?></strong></div>
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class="form-actions"><button class="button" type="submit">ยืนยันและสั่งซื้อ</button><a class="button secondary" href="/cart.php">กลับไปแก้ตะกร้า</a></div>
            </aside>
        </div>
    </form>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
