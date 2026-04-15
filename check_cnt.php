<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=eco_shop', 'root', '');
    $cnt = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    echo "Count: " . $cnt;
} catch(Exception $e) { echo $e->getMessage(); }
