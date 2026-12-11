<?php

declare(strict_types=1);

interface DatabaseWrapper
{
    public function insert(array $tableColumns, array $values): array;

    public function update(int $id, array $values): array;

    public function find(int $id): array;

    public function delete(int $id): bool;
}

abstract class AbstractRepository implements DatabaseWrapper
{
    public function __construct(protected PDO $pdo)
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    abstract protected function tableName(): string;
/
    abstract protected function allowedColumns(): array;

    private function quote(string $identifier): string
    {
        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    private function filterValues(array $values): array
    {
        $filtered = array_intersect_key($values, array_flip($this->allowedColumns()));

        if ($filtered === []) {
            throw new InvalidArgumentException(sprintf(
                'Для таблицы "%s" не передано ни одного допустимого поля. Доступны: %s',
                $this->tableName(),
                implode(', ', $this->allowedColumns())
            ));
        }

        return $filtered;
    }

    private function filterColumns(array $columns): array
    {
        $unknown = array_diff($columns, $this->allowedColumns());

        if ($unknown !== []) {
            throw new InvalidArgumentException(
                'Неизвестные колонки: ' . implode(', ', $unknown)
            );
        }

        return $columns;
    }

    public function insert(array $tableColumns, array $values): array
    {
        $columns = $this->filterColumns($tableColumns);

        if (count($columns) !== count($values)) {
            throw new InvalidArgumentException('Количество колонок и значений не совпадает');
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quote($this->tableName()),
            implode(', ', array_map([$this, 'quote'], $columns)),
            implode(', ', array_fill(0, count($columns), '?'))
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($values));

        return $this->find((int) $this->pdo->lastInsertId());
    }

    public function update(int $id, array $values): array
    {
        $values = $this->filterValues($values);

        $assignments = implode(', ', array_map(
            fn (string $column): string => $this->quote($column) . ' = ?',
            array_keys($values)
        ));

        $sql  = sprintf('UPDATE %s SET %s WHERE id = ?', $this->quote($this->tableName()), $assignments);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([...array_values($values), $id]);

        return $this->find($id);
    }

    public function find(int $id): array
    {
        $sql  = sprintf('SELECT * FROM %s WHERE id = :id', $this->quote($this->tableName()));
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? [] : $row;
    }

    public function delete(int $id): bool
    {
        $sql  = sprintf('DELETE FROM %s WHERE id = :id', $this->quote($this->tableName()));
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}

final class ShopRepository extends AbstractRepository
{
    protected function tableName(): string
    {
        return 'shop';
    }

    protected function allowedColumns(): array
    {
        return ['name', 'address'];
    }
}

final class ProductRepository extends AbstractRepository
{
    protected function tableName(): string
    {
        return 'product';
    }

    protected function allowedColumns(): array
    {
        return ['shop_id', 'name', 'price', 'count'];
    }
}

final class OrderRepository extends AbstractRepository
{
    protected function tableName(): string
    {
        return 'order';
    }

    protected function allowedColumns(): array
    {
        return ['shop_id', 'client_id', 'created_at'];
    }
}

final class OrderProductRepository extends AbstractRepository
{
    protected function tableName(): string
    {
        return 'order_product';
    }

    protected function allowedColumns(): array
    {
        return ['order_id', 'product_id', 'price'];
    }
}

final class ClientRepository extends AbstractRepository
{
    protected function tableName(): string
    {
        return 'client';
    }

    protected function allowedColumns(): array
    {
        return ['name', 'phone'];
    }
}

function createSchema(PDO $pdo): void
{
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS shop (
            id      INTEGER PRIMARY KEY AUTOINCREMENT,
            name    TEXT NOT NULL,
            address TEXT NOT NULL
        )
    ');

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS client (
            id    INTEGER PRIMARY KEY AUTOINCREMENT,
            name  TEXT NOT NULL,
            phone TEXT NOT NULL UNIQUE
        )
    ');

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS product (
            id      INTEGER PRIMARY KEY AUTOINCREMENT,
            shop_id INTEGER NOT NULL,
            name    TEXT    NOT NULL,
            price   REAL    NOT NULL CHECK (price >= 0),
            count   INTEGER NOT NULL CHECK (count >= 0),
            FOREIGN KEY (shop_id) REFERENCES shop (id)
        )
    ');

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS "order" (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            shop_id    INTEGER NOT NULL,
            client_id  INTEGER NOT NULL,
            created_at TEXT    NOT NULL,
            FOREIGN KEY (shop_id)   REFERENCES shop (id),
            FOREIGN KEY (client_id) REFERENCES client (id)
        )
    ');

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS order_product (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id   INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            price      REAL    NOT NULL CHECK (price >= 0),
            FOREIGN KEY (order_id)   REFERENCES "order" (id),
            FOREIGN KEY (product_id) REFERENCES product (id)
        )
    ');
}

function dump(string $title, mixed $data): void
{
    echo PHP_EOL, "=== {$title} ===", PHP_EOL;
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
}


$dbFile = __DIR__ . '/shop.db';
if (file_exists($dbFile)) {
    unlink($dbFile);
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->exec('PRAGMA foreign_keys = ON'); 

createSchema($pdo);

$shops         = new ShopRepository($pdo);
$clients       = new ClientRepository($pdo);
$products      = new ProductRepository($pdo);
$orders        = new OrderRepository($pdo);
$orderProducts = new OrderProductRepository($pdo);


$shop = $shops->insert(['name', 'address'], ['ТехноМир', 'ул. Ленина, 15']);
dump('INSERT shop', $shop);

$client = $clients->insert(['name', 'phone'], ['Иван Петров', '+79001234567']);
dump('INSERT client', $client);

$product = $products->insert(
    ['shop_id', 'name', 'price', 'count'],
    [$shop['id'], 'Смартфон Galaxy A54', 29990.00, 12]
);
dump('INSERT product', $product);

$order = $orders->insert(
    ['shop_id', 'client_id', 'created_at'],
    [$shop['id'], $client['id'], '2025-10-01 12:30:00']
);
dump('INSERT order', $order);

$op = $orderProducts->insert(
    ['order_id', 'product_id', 'price'],
    [$order['id'], $product['id'], 29990.00]
);
dump('INSERT order_product', $op);


$updated = $products->update($product['id'], ['price' => 27990.00, 'count' => 10]);
dump('UPDATE product (цена и остаток изменены)', $updated);


dump('FIND order по id', $orders->find($order['id']));
dump('FIND несуществующий id (пустой массив)', $orders->find(999));

dump('DELETE order_product', $orderProducts->delete($op['id']));
dump('DELETE order', $orders->delete($order['id']));
dump('DELETE несуществующий id (false)', $orders->delete(999));

try {
    $products->insert(['shop_id', 'name', 'price', 'count'], [999, 'Товар-призрак', 1.00, 1]);
} catch (PDOException $e) {
    echo PHP_EOL, '=== FOREIGN KEY сработал: вставка товара с несуществующим shop_id заблокирована ===', PHP_EOL;
    echo $e->getMessage(), PHP_EOL;
}

echo PHP_EOL, 'Готово. Файл базы: ', $dbFile, PHP_EOL;
