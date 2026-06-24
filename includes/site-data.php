<?php

function ensure_site_tables(PDO $pdo) {
    try { $pdo->exec("
        CREATE TABLE IF NOT EXISTS add_on_services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(180) NOT NULL,
            description TEXT,
            price VARCHAR(80) DEFAULT NULL,
            billing_unit VARCHAR(80) DEFAULT NULL,
            sort_order INT DEFAULT 0,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "); } catch (Throwable $e) {}

    try { $pdo->exec("
        CREATE TABLE IF NOT EXISTS managed_projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_name VARCHAR(220) NOT NULL,
            client_name VARCHAR(180) NOT NULL,
            client_email VARCHAR(200) DEFAULT NULL,
            client_phone VARCHAR(40) DEFAULT NULL,
            category VARCHAR(140) DEFAULT NULL,
            price DECIMAL(12,2) DEFAULT NULL,
            description TEXT,
            status ENUM('planning','in_progress','review','completed','on_hold','cancelled') NOT NULL DEFAULT 'planning',
            start_date DATE DEFAULT NULL,
            due_date DATE DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "); } catch (Throwable $e) {}

    try { $pdo->exec("ALTER TABLE services ADD COLUMN slug VARCHAR(220) DEFAULT NULL"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE services ADD UNIQUE KEY slug_unique (slug)"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN profile_label VARCHAR(150) DEFAULT NULL"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN profile_bio TEXT"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN profile_skills TEXT"); } catch (Throwable $e) {}

    try { seed_add_on_services($pdo); } catch (Throwable $e) {}
    try { backfill_service_slugs($pdo); } catch (Throwable $e) {}
}

function seed_add_on_services(PDO $pdo) {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM add_on_services")->fetchColumn();
    if ($count > 0) return;
    $rows = [
        ['Extra Blog Articles','SEO-optimised, 1000+ words','Rs. 3,000','/each',1],
        ['Video Reel Production','Script + edit + captions','Rs. 5,000','/each',2],
        ['Email Marketing Setup','Full automation + sequences','Rs. 12,000','/mo',3],
        ['Landing Page Design','High-converting, A/B ready','Rs. 8,000','/each',4],
        ['WhatsApp Marketing','Campaigns + broadcast setup','Rs. 6,000','/mo',5],
        ['Influencer Campaign','Research, outreach & coordination','Rs. 15,000','/campaign',6],
    ];
    $stmt = $pdo->prepare("INSERT INTO add_on_services(name,description,price,billing_unit,sort_order) VALUES(?,?,?,?,?)");
    foreach ($rows as $row) $stmt->execute($row);
}

function make_slug(string $title): string {
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
    return $slug ?: 'service';
}

function unique_service_slug(PDO $pdo, string $title, int $ignore_id = 0): string {
    $base = make_slug($title);
    $slug = $base;
    $i = 2;
    while (true) {
        $stmt = $pdo->prepare("SELECT id FROM services WHERE slug=? AND id<>?");
        $stmt->execute([$slug, $ignore_id]);
        if (!$stmt->fetch()) return $slug;
        $slug = $base . '-' . $i++;
    }
}

function backfill_service_slugs(PDO $pdo) {
    $rows = $pdo->query("SELECT id,title,slug FROM services")->fetchAll();
    foreach ($rows as $row) {
        if (!empty($row['slug'])) continue;
        $slug = unique_service_slug($pdo, $row['title'], (int)$row['id']);
        $stmt = $pdo->prepare("UPDATE services SET slug=? WHERE id=?");
        $stmt->execute([$slug, (int)$row['id']]);
        generate_service_page($slug);
    }
}

function generate_service_page(string $slug) {
    $safe = make_slug($slug);
    $path = __DIR__ . '/../service-' . $safe . '.php';
    $code = "<?php\n\$service_slug = '" . addslashes($safe) . "';\nrequire __DIR__ . '/service-detail.php';\n";
    @file_put_contents($path, $code);
}

function delete_service_page($slug) {
    if (!$slug) return;
    $path = __DIR__ . '/../service-' . make_slug($slug) . '.php';
    if (is_file($path)) @unlink($path);
}
