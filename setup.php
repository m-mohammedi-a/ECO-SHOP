<?php
// eco/setup.php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'eco_shop';

try {
    // Connect without selecting a database first
    $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read the schema.sql file
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    
    // Execute multiple statements
    $pdo->exec($schema);
    
    echo "<h2>Setup successful!</h2>";
    echo "<p>Database and tables created.</p>";
    echo "<p>Admin user created with email: <strong>admin@ecoshop.com</strong> and password: <strong>admin123</strong></p>";
    echo "<a href='login.php'>Go to Login Page</a>";

} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}
?>
