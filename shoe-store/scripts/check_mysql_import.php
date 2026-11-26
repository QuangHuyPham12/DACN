<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$config = config('database.connections.mysql');
$config['database'] = 'sole_store_test';
config(['database.connections.import_test' => $config]);
$test = DB::connection('import_test');
if ($test->getDatabaseName() !== 'sole_store_test') {
    throw new RuntimeException('Refusing to clear a database outside sole_store_test.');
}
$pdo = $test->getPdo();
foreach (['sole_store_schema.sql', 'sole_store_demo.sql'] as $filename) {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $pdo->exec('DROP TABLE `'.str_replace('`', '``', $table).'`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    $pdo->exec(file_get_contents(__DIR__.'/../database/sql/'.$filename));
    $products = (int) $test->table('products')->count();
    $orders = (int) $test->table('sales_orders')->count();
    $expectedMigrations = array_map(
        fn (string $file) => basename($file, '.php'),
        glob(__DIR__.'/../database/migrations/*.php')
    );
    sort($expectedMigrations);
    $importedMigrations = $test->table('migrations')->orderBy('migration')->pluck('migration')->all();
    if ($importedMigrations !== $expectedMigrations) {
        throw new RuntimeException('Migration history does not match the source migrations.');
    }
    $reservedStockConstraint = $test->selectOne(
        "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'product_variants' AND CONSTRAINT_NAME = 'product_variants_reserved_stock_lte_stock'"
    );
    if ($reservedStockConstraint === null) {
        throw new RuntimeException('Product variant reserved stock constraint is missing.');
    }
    if ($filename === 'sole_store_schema.sql' && $products !== 0) {
        throw new RuntimeException('Schema export unexpectedly includes data.');
    }
    if ($filename === 'sole_store_demo.sql' && ($products !== DB::table('products')->count() || $orders !== DB::table('sales_orders')->count())) {
        throw new RuntimeException('Demo import differs from its source.');
    }
    // Verify the completed catalog as well as transactions, without printing source rows.
    $catalogCounts = [];
    foreach (['categories', 'brands', 'product_images'] as $table) {
        $catalogCounts[$table] = $test->table($table)->count();
        $expected = $filename === 'sole_store_demo.sql' ? DB::table($table)->count() : 0;
        if ($catalogCounts[$table] !== $expected) {
            throw new RuntimeException('Catalog import count differs from source: '.$table);
        }
    }
    if ($filename === 'sole_store_demo.sql') {
        foreach (['products' => ['description', 'category_id', 'material', 'fit_note', 'care_note', 'size_note', 'is_demo'], 'product_images' => ['path', 'sort_order', 'is_illustration']] as $table => $columns) {
            $columns = array_merge(['id'], $columns);
            if ($test->table($table)->orderBy('id')->get($columns)->toJson() !== DB::table($table)->orderBy('id')->get($columns)->toJson()) {
                throw new RuntimeException('Catalog import content differs from source: '.$table);
            }
        }
    }
    $customerCareCounts = [];
    foreach (['product_reviews', 'support_requests', 'order_messages'] as $table) {
        $customerCareCounts[$table] = $test->table($table)->count();
        $expected = $filename === 'sole_store_demo.sql' ? DB::table($table)->count() : 0;
        if ($customerCareCounts[$table] !== $expected) {
            throw new RuntimeException('Customer experience import differs from its source: '.$table);
        }
    }
    if ($test->table('customer_password_reset_tokens')->exists()) {
        throw new RuntimeException('Exports must not include password reset tokens.');
    }
    echo json_encode(['file' => $filename, 'database' => 'sole_store_test', 'products' => $products, 'sales_orders' => $orders, 'catalog' => $catalogCounts, 'customer_care' => $customerCareCounts, 'passed' => true], JSON_UNESCAPED_UNICODE).PHP_EOL;
}
echo 'Verified imports on MySQL '.$test->selectOne('SELECT VERSION() AS version')->version.PHP_EOL;
