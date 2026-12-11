PRAGMA foreign_keys = ON;

-- Таблица магазина
CREATE TABLE shop (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    name    TEXT    NOT NULL,
    address TEXT    NOT NULL
);

-- Таблица покупателя
CREATE TABLE client (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    name  TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE
);

-- Таблица продуктов (каждый продукт привязан к магазину)
CREATE TABLE product (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    shop_id INTEGER NOT NULL,
    name    TEXT    NOT NULL,
    price   REAL    NOT NULL CHECK (price >= 0),
    count   INTEGER NOT NULL CHECK (count >= 0),
    FOREIGN KEY (shop_id) REFERENCES shop (id)
);

-- Таблица заказа (каждый заказ привязан к магазину и покупателю)
CREATE TABLE "order" (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    shop_id    INTEGER NOT NULL,
    client_id  INTEGER NOT NULL,
    created_at TEXT    NOT NULL,               
    FOREIGN KEY (shop_id)   REFERENCES shop (id),
    FOREIGN KEY (client_id) REFERENCES client (id)
);

-- Таблица соответствий продуктов и заказов
-- хранит, какие продукты вошли в какой заказ и с какой ценой
CREATE TABLE order_product (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    price      REAL    NOT NULL CHECK (price >= 0),  
    FOREIGN KEY (order_id)   REFERENCES "order" (id),
    FOREIGN KEY (product_id) REFERENCES product (id)
);

-- Магазины
INSERT INTO shop (name, address) VALUES
    ('ТехноМир',     'ул. Ленина, 15'),
    ('Продукты 24',  'пр. Мира, 42'),
    ('Книжный Дом',  'ул. Садовая, 7'),
    ('СпортЛэнд',    'ул. Спортивная, 3'),
    ('МебельСити',   'ш. Восточное, 100');

-- Покупатели
INSERT INTO client (name, phone) VALUES
    ('Иван Петров',     '+79001234567'),
    ('Мария Смирнова',  '+79012345678'),
    ('Алексей Кузнецов','+79023456789'),
    ('Ольга Иванова',   '+79034567890'),
    ('Дмитрий Орлов',   '+79045678901');

-- Продукты (привязаны к магазинам)
INSERT INTO product (shop_id, name, price, count) VALUES
    (1, 'Смартфон Galaxy A54',        29990.00, 12),
    (1, 'Наушники беспроводные',       4990.00, 30),
    (2, 'Молоко 2.5%',                   89.50, 100),
    (2, 'Хлеб Бородинский',              45.00,  50),
    (3, 'Роман «Мастер и Маргарита»',   650.00,  20),
    (4, 'Футбольный мяч',              2200.00,  15);

-- Заказы (каждый привязан к магазину и покупателю)
INSERT INTO "order" (shop_id, client_id, created_at) VALUES
    (1, 1, '2025-10-01 12:30:00'),
    (1, 2, '2025-10-02 15:45:00'),
    (2, 3, '2025-10-03 09:10:00'),
    (3, 4, '2025-10-04 18:20:00'),
    (4, 5, '2025-10-05 11:00:00');

-- Соответствие заказов и продуктов:
-- какие продукты вошли в какой заказ и по какой цене
INSERT INTO order_product (order_id, product_id, price) VALUES
    (1, 1, 29990.00),
    (1, 2,  4990.00),
    (2, 2,  4990.00),
    (3, 3,    89.50),
    (3, 4,    45.00),
    (4, 5,   650.00),
    (5, 6,  2200.00);


-- Состав заказов: магазин, покупатель, продукты, итоговая сумма
SELECT o.id                  AS order_id,
       s.name                AS shop,
       c.name                AS client,
       o.created_at,
       GROUP_CONCAT(p.name)  AS products,
       SUM(op.price)         AS total
FROM "order" o
JOIN shop s           ON s.id = o.shop_id
JOIN client c         ON c.id = o.client_id
JOIN order_product op ON op.order_id = o.id
JOIN product p        ON p.id = op.product_id
GROUP BY o.id;

-- Остатки продуктов по магазинам
SELECT s.name AS shop, p.name AS product, p.price, p.count
FROM product p
JOIN shop s ON s.id = p.shop_id
ORDER BY s.name, p.name;
