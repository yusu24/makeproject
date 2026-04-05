<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=needleproject', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS `$table`");
        echo "Dropped table $table\n";
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "Database wiped successfully.\n";
} catch (PDOException $e) {
    echo "Error wiping database: " . $e->getMessage() . "\n";
    exit(1);
}
