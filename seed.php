<?php
require_once 'includes/config.php';
require_once 'includes/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    // Reset tables so this script is safely re-runnable (truncate or ignore mapping existences)
    $db->exec("SET FOREIGN_KEY_CHECKS = 0; TRUNCATE TABLE products; TRUNCATE TABLE product_images; TRUNCATE TABLE categories; SET FOREIGN_KEY_CHECKS = 1;");

    // Create Categories (including multiple subcategory-like entries)
    $categories = [
        ['Electronics', 'All electronic devices'],
        ['Electronics - Laptops', 'High performance and ultraportable laptops'],
        ['Electronics - Audio', 'Headphones, speakers and audio gear'],
        ['Electronics - Cameras', 'Digital and instant cameras'],
        ['Mobile', 'Smartphones and accessories'],
        ['Wearables', 'Smartwatches and fitness trackers'],
        ['Wearables - Smartwatches', 'Smartwatch models and straps'],
        ['Fashion', 'Clothing and accessories'],
        ['Fashion - Footwear', 'Shoes, sneakers and boots'],
        ['Home & Kitchen', 'Appliances and home gadgets'],
        ['Photography - Lenses', 'Lenses and camera accessories']
    ];

    $cat_ids = [];
    foreach ($categories as $cat) {
        $stmt = $db->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->execute([$cat[0], $cat[1]]);
        $cat_ids[$cat[0]] = $db->lastInsertId();
    }

    // Helper to get id by name
    $c = function ($name) use ($cat_ids) {
        return $cat_ids[$name] ?? null;
    };

    // Create ~20 Products (re-using available uploaded images)
    $products = [
        ['category' => 'Electronics - Laptops', 'name' => 'Quantum Pro Laptop X1', 'description' => 'Machined aluminum chassis, 14" retina display, 16GB RAM, 1TB SSD — built for professionals.', 'price' => 1299.99, 'stock' => 15, 'image' => 'uploads/products/laptop.jpg'],
        ['category' => 'Electronics - Audio', 'name' => 'Aero Wireless HD Headphones', 'description' => 'Active noise-canceling over-ear headphones with 40h battery and high-fidelity drivers.', 'price' => 249.50, 'stock' => 50, 'image' => 'uploads/products/headphones.jpg'],
        ['category' => 'Electronics - Cameras', 'name' => 'Polaroid Vintage Camera', 'description' => 'Instant vintage-style camera with rapid printing technology and classic looks.', 'price' => 190.00, 'stock' => 10, 'image' => 'uploads/products/camera.jpg'],
        ['category' => 'Wearables - Smartwatches', 'name' => 'Nebula Smart Watch Series 5', 'description' => 'Heart rate, GPS, swim-tracking, and notifications with premium ceramic finish.', 'price' => 299.00, 'stock' => 25, 'image' => 'uploads/products/watch.jpg'],
        ['category' => 'Fashion - Footwear', 'name' => 'Urban Runner Sneakers', 'description' => 'Memory-foam sneakers ideal for running and streetwear, breathable knit upper.', 'price' => 120.00, 'stock' => 40, 'image' => 'uploads/products/shoes.jpg'],
        ['category' => 'Fashion - Footwear', 'name' => 'Premium Leather Classic Boots', 'description' => 'Handcrafted leather boots with weatherproof treatment and cork insole.', 'price' => 210.00, 'stock' => 18, 'image' => 'uploads/products/boots.jpg'],
        ['category' => 'Electronics - Laptops', 'name' => 'Atlas UltraBook S3', 'description' => '13.3" ultra portablility with 11th-gen CPU, OLED display option and 20h battery.', 'price' => 1099.00, 'stock' => 22, 'image' => 'uploads/products/prod_69dbddde9ed0b.jpg'],
        ['category' => 'Electronics - Audio', 'name' => 'StudioMix Pro Monitors', 'description' => 'Nearfield monitors delivering studio-grade clarity for producers and audiophiles.', 'price' => 499.00, 'stock' => 8, 'image' => 'uploads/products/prod_69dbc039c661f.png'],
        ['category' => 'Photography - Lenses', 'name' => 'MacroPrime 60mm Lens', 'description' => 'Sharp macro lens for detailed close-ups and crisp bokeh rendering.', 'price' => 349.00, 'stock' => 12, 'image' => 'uploads/products/prod_69dbc0a4f0788.jpg'],
        ['category' => 'Mobile', 'name' => 'ZenPhone 12', 'description' => 'Flagship smartphone with 120Hz display, 128GB storage and fast charge.', 'price' => 899.00, 'stock' => 30, 'image' => 'uploads/products/prod_69dbda5b39c94.jpg'],
        ['category' => 'Home & Kitchen', 'name' => 'AeroBlend Pro Mixer', 'description' => 'High-torque blender for smoothies, soups and nut butters with durable blades.', 'price' => 129.00, 'stock' => 35, 'image' => 'uploads/products/prod_69dc07f62e8fe.jpg'],
        ['category' => 'Electronics - Cameras', 'name' => 'MirrorX DSLR', 'description' => '24MP full-frame DSLR body for enthusiasts and professionals.', 'price' => 1199.00, 'stock' => 6, 'image' => 'uploads/products/prod_69dc0baec7db4.jpg'],
        ['category' => 'Electronics - Audio', 'name' => 'Pocket Bluetooth Speaker', 'description' => 'Rugged portable speaker with rich bass and IP67 water resistance.', 'price' => 89.99, 'stock' => 70, 'image' => 'uploads/products/prod_69dc0e49e1f9e.jpg'],
        ['category' => 'Fashion', 'name' => 'Canvas Traveler Backpack', 'description' => 'Premium canvas backpack with laptop compartment and anti-theft pocket.', 'price' => 79.00, 'stock' => 45, 'image' => 'uploads/products/prod_69dc163379013.jpg'],
        ['category' => 'Mobile', 'name' => 'ClearGuard Screen Protector (Pack of 3)', 'description' => 'Tempered glass protectors compatible with most popular phones.', 'price' => 14.99, 'stock' => 200, 'image' => 'uploads/products/prod_69dc163379013.jpg'],
        ['category' => 'Photography - Lenses', 'name' => 'Traveler 18-55mm Kit Lens', 'description' => 'Versatile everyday zoom lens with fast autofocus.', 'price' => 129.00, 'stock' => 24, 'image' => 'uploads/products/prod_69dc0baec7db4.jpg'],
        ['category' => 'Electronics - Laptops', 'name' => 'WorkMate Business 15', 'description' => 'Business laptop with robust security features and extended warranty.', 'price' => 999.00, 'stock' => 14, 'image' => 'uploads/products/prod_69dc07f62e8fe.jpg'],
        ['category' => 'Wearables', 'name' => 'FitBand Pro', 'description' => 'Slim fitness band with step counter, sleep tracking and 7-day battery.', 'price' => 49.99, 'stock' => 120, 'image' => 'uploads/products/watch.jpg'],
        ['category' => 'Fashion - Footwear', 'name' => 'TrailMaster Hiking Boots', 'description' => 'Durable hiking boots with grippy outsole and waterproof membrane.', 'price' => 159.00, 'stock' => 26, 'image' => 'uploads/products/boots.jpg'],
        ['category' => 'Electronics - Audio', 'name' => 'Studio Comfort Headphones', 'description' => 'Open-back reference headphones for mixing and long listening sessions.', 'price' => 179.00, 'stock' => 20, 'image' => 'uploads/products/headphones.jpg']
    ];

    $inserted = 0;
    foreach ($products as $p) {
        $cat_id = $c($p['category']);
        // fallback to first category if missing
        if (!$cat_id) $cat_id = reset($cat_ids);

        $stmt = $db->prepare("INSERT INTO products (category_id, name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$cat_id, $p['name'], $p['description'], $p['price'], $p['stock'], $p['image']]);
        $product_id = $db->lastInsertId();

        // Setup gallery images (use main image as a single gallery image)
        $stmt2 = $db->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
        $stmt2->execute([$product_id, $p['image']]);
        $inserted++;
    }

    echo "Seed successful: {$inserted} items added to DB.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
