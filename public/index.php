<?php
require dirname(__DIR__) . '/config/bootstrap.php';

$categories = $db->query('SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetch_all(MYSQLI_ASSOC);
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
if ($selectedCategory !== '') {
    $stmt = $db->prepare(
        'SELECT p.id, p.name, p.description, p.price, c.name AS category_name
         FROM products p LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.is_available = 1 AND c.slug = ? ORDER BY p.id'
    );
    $stmt->bind_param('s', $selectedCategory);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $products = $db->query(
        'SELECT p.id, p.name, p.description, p.price, c.name AS category_name
         FROM products p LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.is_available = 1 ORDER BY c.sort_order, p.id'
    )->fetch_all(MYSQLI_ASSOC);
}

$illustrationKeys = [
    'หมูสามชั้น' => 'pork-belly',
    'ไก่หมักหม่าล่า' => 'chicken',
    'เห็ดออรินจิ' => 'king-oyster-mushroom',
    'เต้าหู้ปลา' => 'fish-tofu',
    'ลูกชิ้นหมู' => 'pork-meatball',
    'ลูกชิ้นเนื้อ' => 'beef-meatball',
    'ลูกชิ้นเอ็นหมู' => 'tendon-meatball',
    'ไส้กรอกแดง' => 'red-sausage',
    'ไส้กรอกชีส' => 'cheese-sausage',
    'ปูอัดย่าง' => 'crab-stick',
    'เบคอนพันเห็ดเข็มทอง' => 'bacon-enoki',
    'เห็ดเข็มทอง' => 'enoki',
    'ข้าวโพดอ่อน' => 'baby-corn',
    'บรอกโคลีย่าง' => 'broccoli',
    'กระเจี๊ยบเขียวย่าง' => 'okra',
    'หมึกกรอบย่าง' => 'squid',
    'ชาเย็น' => 'iced-tea',
    'น้ำเปล่า' => 'water',
];

$pageTitle = 'เมนูหม่าล่า';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <div class="eyebrow">MALA PATIPHAN · GRILL & CHILL</div>
        <h1>ไม้โปรดของคุณ<br>ย่างร้อนพร้อมเสิร์ฟ</h1>
        <p>เลือกลูกชิ้น เนื้อย่าง หรือผักที่ชอบ คลุกผงหม่าล่าหอม ๆ แล้วอร่อยได้ทุกคำ</p>
        <a class="button" href="#menu">เลือกเมนูเลย</a>
    </div>
    <div class="hero-art" aria-hidden="true">
        <svg viewBox="0 0 240 160"><use href="/assets/menu-illustrations.svg#pork-belly"></use></svg>
        <span class="hero-sticker">เผ็ดชา<br><strong>ถึงใจ!</strong></span>
    </div>
</section>
<section class="benefit-strip" aria-label="บริการของร้าน">
    <div><span class="benefit-icon">✦</span><span><strong>ย่างร้อนทุกไม้</strong><small>ทำใหม่ตามออเดอร์</small></span></div>
    <div><span class="benefit-icon">♡</span><span><strong>เลือกได้ตามชอบ</strong><small>ลูกชิ้น เนื้อ ผัก และของย่าง</small></span></div>
    <div><span class="benefit-icon">⌂</span><span><strong>รับได้สองแบบ</strong><small>รับที่ร้านหรือจัดส่ง</small></span></div>
</section>
<section id="menu">
    <div class="section-heading">
        <div>
            <p class="eyebrow">OUR MENU</p>
            <h2>เมนูยอดนิยม</h2>
        </div>
        <span class="muted"><?= count($products) ?> รายการ</span>
    </div>
    <div class="category-list">
        <a class="category-pill <?= $selectedCategory === '' ? 'active' : '' ?>" href="/">ทั้งหมด</a>
        <?php foreach ($categories as $category): ?>
            <a class="category-pill <?= $selectedCategory === $category['slug'] ? 'active' : '' ?>"
               href="/?category=<?= e(rawurlencode($category['slug'])) ?>"><?= e($category['name']) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if ($products === []): ?>
        <div class="panel empty-state">ยังไม่มีเมนูในหมวดนี้</div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <?php
                $illustration = $illustrationKeys[$product['name']] ?? 'pork-belly';
                $isDrink = ($product['category_name'] ?? '') === 'เครื่องดื่ม';
                ?>
                <article class="product-card">
                    <div class="product-art">
                        <svg class="food-illustration" viewBox="0 0 240 160" role="img" aria-label="ภาพประกอบ<?= e($product['name']) ?>">
                            <use href="/assets/menu-illustrations.svg#<?= e($illustration) ?>"></use>
                        </svg>
                        <span class="art-badge"><?= $isDrink ? 'เย็นชื่นใจ' : 'ย่างสดใหม่' ?></span>
                    </div>
                    <div class="product-info">
                        <span class="muted"><?= e($product['category_name'] ?? 'เมนูแนะนำ') ?></span>
                        <h3><?= e($product['name']) ?></h3>
                        <p><?= e($product['description'] ?: 'ย่างสดใหม่ ปรุงรสหม่าล่าสูตรของร้าน') ?></p>
                        <div class="product-bottom">
                            <span class="price">฿<?= e(money($product['price'])) ?></span>
                            <form action="/cart.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                <button class="button small" type="submit">ใส่ตะกร้า</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
