SET NAMES utf8mb4;

UPDATE categories
SET name = CONVERT(CAST(CONVERT(name USING latin1) AS BINARY) USING utf8mb4)
WHERE HEX(name) LIKE 'C3A0C2%';

UPDATE products
SET
    name = CONVERT(CAST(CONVERT(name USING latin1) AS BINARY) USING utf8mb4),
    description = CONVERT(CAST(CONVERT(description USING latin1) AS BINARY) USING utf8mb4)
WHERE HEX(name) LIKE 'C3A0C2%';
