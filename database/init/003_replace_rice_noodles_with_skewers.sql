SET NAMES utf8mb4;

UPDATE categories
SET name = 'ลูกชิ้นและของย่าง'
WHERE slug = 'mains';

UPDATE products
SET
    name = 'ลูกชิ้นหมู',
    description = 'ลูกชิ้นหมูย่างร้อน ๆ คลุกผงหม่าล่า',
    price = 10.00
WHERE name = 'ข้าวไก่หม่าล่า';

UPDATE products
SET
    name = 'ลูกชิ้นเนื้อ',
    description = 'ลูกชิ้นเนื้อย่าง หอมกลิ่นเครื่องเทศหม่าล่า',
    price = 12.00
WHERE name = 'บะหมี่หม่าล่า';

UPDATE products
SET description = 'เห็ดออรินจิย่างฉ่ำ ๆ คลุกผงหม่าล่า'
WHERE name = 'เห็ดออรินจิ';

UPDATE products
SET description = 'เต้าหู้ปลาย่าง โรยผงหม่าล่าสูตรร้าน'
WHERE name = 'เต้าหู้ปลา';

INSERT INTO products (category_id, name, description, price)
SELECT c.id, seed.name, seed.description, seed.price
FROM (
    SELECT 'ลูกชิ้นเอ็นหมู' AS name, 'ลูกชิ้นเอ็นหมูเด้งหนึบ ย่างคลุกหม่าล่า' AS description, 12.00 AS price
    UNION ALL SELECT 'ไส้กรอกแดง', 'ไส้กรอกแดงย่าง ทาผงหม่าล่า', 10.00
    UNION ALL SELECT 'ไส้กรอกชีส', 'ไส้กรอกชีสย่าง รสเผ็ดหอม', 12.00
    UNION ALL SELECT 'ปูอัดย่าง', 'ปูอัดย่างคลุกผงหม่าล่า', 12.00
    UNION ALL SELECT 'เบคอนพันเห็ดเข็มทอง', 'เบคอนพันเห็ดเข็มทองย่าง โรยหม่าล่า', 20.00
    UNION ALL SELECT 'เห็ดเข็มทอง', 'เห็ดเข็มทองย่าง คลุกผงหม่าล่า', 10.00
    UNION ALL SELECT 'ข้าวโพดอ่อน', 'ข้าวโพดอ่อนย่าง โรยผงหม่าล่า', 10.00
    UNION ALL SELECT 'บรอกโคลีย่าง', 'บรอกโคลีย่างหอม ๆ คลุกหม่าล่า', 10.00
    UNION ALL SELECT 'กระเจี๊ยบเขียวย่าง', 'กระเจี๊ยบเขียวย่าง โรยผงหม่าล่า', 10.00
    UNION ALL SELECT 'หมึกกรอบย่าง', 'หมึกกรอบย่างคลุกเครื่องเทศหม่าล่า', 15.00
) AS seed
CROSS JOIN categories AS c
WHERE c.slug = 'mains'
  AND NOT EXISTS (
      SELECT 1 FROM products AS existing WHERE existing.name = seed.name
  );
