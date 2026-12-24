<?php
require dirname(__DIR__, 2) . '/config/bootstrap.php';
require_admin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save') {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priceInput = (string) ($_POST['price'] ?? '');
        $available = isset($_POST['is_available']) ? 1 : 0;
        if ($categoryId === false || $categoryId === null || $categoryId < 1 || $name === '' || strlen($name) > 160 || strlen($description) > 5000 || !is_numeric($priceInput) || !is_finite((float) $priceInput) || (float) $priceInput < 0 || (float) $priceInput > 99999999) {
            $error = 'กรุณาตรวจสอบชื่อ หมวดหมู่ และราคา';
        } else {
            $price = (float) $priceInput;
            if ($productId === false || $productId === null || $productId < 1) {
                $stmt = $db->prepare('INSERT INTO products (category_id, name, description, price, is_available) VALUES (?, ?, ?, ?, ?)');
                $stmt->bind_param('issdi', $categoryId, $name, $description, $price, $available);
                $stmt->execute();
                flash('เพิ่มเมนูแล้ว');
            } else {
                $stmt = $db->prepare('UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, is_available = ? WHERE id = ?');
                $stmt->bind_param('issdii', $categoryId, $name, $description, $price, $available, $productId);
                $stmt->execute();
                flash('บันทึกเมนูแล้ว');
            }
            redirect('/admin/products.php');
        }
    } elseif ($action === 'toggle') {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId === null || $productId < 1) {
            $error = 'ไม่พบเมนูที่เลือก';
        } else {
            $stmt = $db->prepare('UPDATE products SET is_available = 1 - is_available WHERE id = ?');
            $stmt->bind_param('i', $productId);
            $stmt->execute();
            flash('เปลี่ยนสถานะเมนูแล้ว');
            redirect('/admin/products.php');
        }
    } else {
        http_response_code(400);
        exit('Invalid product action');
    }
}

$categories = $db->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetch_all(MYSQLI_ASSOC);
$products = $db->query(
    'SELECT p.id, p.name, p.description, p.price, p.is_available, p.category_id, c.name AS category_name
     FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.is_available DESC, c.sort_order, p.id'
)->fetch_all(MYSQLI_ASSOC);
$pageTitle = 'จัดการเมนู';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<p class="eyebrow">BACK OFFICE</p>
<div class="section-heading"><h1 class="page-title">จัดการเมนู</h1></div>
<nav class="admin-nav">
    <a class="button secondary" href="/admin/">ภาพรวม</a>
    <a class="button" href="/admin/products.php">จัดการเมนู</a>
    <a class="button secondary" href="/admin/orders.php">จัดการออเดอร์</a>
    <a class="button secondary" href="/admin/revenue.php">รายรับ</a>
</nav>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
<section class="form-card wide">
    <h2>เพิ่มเมนูใหม่</h2>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <div class="field"><label for="name">ชื่อเมนู</label><input id="name" name="name" maxlength="160" required></div>
        <div class="field"><label for="category_id">หมวดหมู่</label><select id="category_id" name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= e($category['id']) ?>"><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="price">ราคา (บาท)</label><input id="price" name="price" type="number" min="0" max="99999999" step="0.01" required></div>
        <div class="field"><label for="description">รายละเอียด</label><textarea id="description" name="description" maxlength="5000"></textarea></div>
        <button class="button" type="submit">เพิ่มเมนู</button>
    </form>
</section>
<section class="panel table-wrap">
    <h2>เมนูทั้งหมด</h2>
    <?php if ($products === []): ?>
        <div class="empty-state">ยังไม่มีเมนู</div>
    <?php else: ?>
        <table>
            <thead><tr><th>ชื่อ/รายละเอียด</th><th>หมวดหมู่</th><th>ราคา</th><th>สถานะ</th><th>บันทึก</th></tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td>
                        <form id="product-<?= e($product['id']) ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="save">
                            <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                            <input class="table-input" name="name" maxlength="160" required value="<?= e($product['name']) ?>">
                            <textarea class="table-input" name="description" maxlength="5000" rows="2"><?= e($product['description']) ?></textarea>
                        </form>
                    </td>
                    <td>
                        <select class="table-input" name="category_id" form="product-<?= e($product['id']) ?>" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= e($category['id']) ?>" <?= (int) $category['id'] === (int) $product['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input class="table-input" type="number" name="price" form="product-<?= e($product['id']) ?>" min="0" step="0.01" required value="<?= e($product['price']) ?>"></td>
                    <td><span class="status"><?= (int) $product['is_available'] === 1 ? 'กำลังขาย' : 'ปิดขาย' ?></span></td>
                    <td>
                        <button class="button small" type="submit" form="product-<?= e($product['id']) ?>">บันทึก</button>
                        <form class="inline-form" method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                            <button class="button secondary small" type="submit"><?= (int) $product['is_available'] === 1 ? 'ปิดขาย' : 'เปิดขาย' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
