<?php
// ajax/admin-ajax.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-ui.php';
require_once __DIR__ . '/../includes/site-data.php';
header('Content-Type: application/json');
require_admin('/admin/login.php');
ensure_site_tables($pdo);

$action = $_POST['action'] ?? '';
$role   = current_role();

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success'=>false,'message'=>'Invalid security token.']); exit;
}

function resp(bool $ok, string $msg): void {
    echo json_encode(['success'=>$ok,'message'=>$msg]); exit;
}

switch ($action) {
  case 'mark_seen':
    $section = preg_replace('/[^a-z0-9_]/', '', strtolower($_POST['section'] ?? ''));
    if (!$section) resp(false, 'Invalid section.');
    admin_mark_seen($section);
    resp(true, 'Section marked as viewed.');

  // ── LEAD STATUS ──
  case 'update_lead_status':
    $id  = (int)($_POST['id']??0);
    $status = $_POST['status']??'';
    $valid = ['new','contacted','qualified','closed','lost'];
    if (!$id || !in_array($status,$valid)) resp(false,'Invalid data.');
    $pdo->prepare("UPDATE contact_leads SET status=? WHERE id=?")->execute([$status,$id]);
    resp(true, 'Lead status updated.');

  // ── BANNER ──
  case 'save_lead':
    $id = (int)($_POST['id'] ?? 0);
    $first = sanitize($_POST['first_name'] ?? '');
    $last = sanitize($_POST['last_name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $phone = sanitize($_POST['phone'] ?? '');
    $company = sanitize($_POST['company'] ?? '');
    $service = sanitize($_POST['service'] ?? '');
    $budget = sanitize($_POST['budget'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $status = in_array($_POST['status'] ?? '', ['new','contacted','qualified','closed','lost']) ? $_POST['status'] : 'new';
    if (!$id) resp(false, 'Invalid lead.');
    if (!$first || !$email) resp(false, 'First name and valid email are required.');
    $pdo->prepare("UPDATE contact_leads SET first_name=?,last_name=?,email=?,phone=?,company=?,service=?,budget=?,message=?,status=? WHERE id=?")
        ->execute([$first,$last,$email,$phone,$company,$service,$budget,$message,$status,$id]);
    resp(true, 'Lead updated.');

  case 'delete_lead':
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) resp(false, 'Invalid lead.');
    $pdo->prepare("DELETE FROM contact_leads WHERE id=?")->execute([$id]);
    resp(true, 'Lead deleted.');

  case 'save_banner':
    $title    = sanitize($_POST['title']??'');
    $subtitle = sanitize($_POST['subtitle']??'');
    $bg       = sanitize($_POST['bg_color']??'#7c3aed');
    $textcol  = sanitize($_POST['text_color']??'#ffffff');
    $btn_text = sanitize($_POST['button_text']??'');
    $btn_link = sanitize($_POST['button_link']??'');
    if (!$title) resp(false,'Title is required.');
    // Deactivate all first if active
    $pdo->prepare("UPDATE banners SET active=0")->execute();
    $pdo->prepare("INSERT INTO banners(title,subtitle,bg_color,text_color,button_text,button_link,active) VALUES(?,?,?,?,?,?,1)")
        ->execute([$title,$subtitle,$bg,$textcol,$btn_text,$btn_link]);
    resp(true, 'Banner created and activated.');

  case 'toggle_banner':
    $id     = (int)($_POST['id']??0);
    $active = (int)($_POST['active']??0);
    if (!$id) resp(false,'Invalid ID.');
    if ($active) $pdo->prepare("UPDATE banners SET active=0")->execute(); // only one active
    $pdo->prepare("UPDATE banners SET active=? WHERE id=?")->execute([$active,$id]);
    resp(true, 'Banner updated.');

  case 'delete_banner':
    $id = (int)($_POST['id']??0);
    if (!$id) resp(false,'Invalid ID.');
    $pdo->prepare("DELETE FROM banners WHERE id=?")->execute([$id]);
    resp(true, 'Banner deleted.');

  // ── SETTINGS / CONTENT ──
  case 'save_settings':
    $settings = $_POST['settings'] ?? [];
    if (!is_array($settings)) resp(false,'Invalid data.');
    $stmt = $pdo->prepare("INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    foreach ($settings as $key => $val) {
        $key = preg_replace('/[^a-z0-9_]/', '', $key);
        if ($key) $stmt->execute([$key, $val]);
    }
    resp(true, 'Settings saved.');

  case 'save_addon':
    $id = (int)($_POST['id']??0);
    $name = sanitize($_POST['name']??'');
    $desc = sanitize($_POST['description']??'');
    $price = sanitize($_POST['price']??'');
    $unit = sanitize($_POST['billing_unit']??'');
    $sort = (int)($_POST['sort_order']??0);
    $status = in_array($_POST['status']??'', ['active','inactive']) ? $_POST['status'] : 'active';
    if (!$name) resp(false,'Add-on name is required.');
    if ($id) {
        $pdo->prepare("UPDATE add_on_services SET name=?,description=?,price=?,billing_unit=?,sort_order=?,status=? WHERE id=?")
            ->execute([$name,$desc,$price,$unit,$sort,$status,$id]);
        resp(true, 'Add-on service updated.');
    }
    $pdo->prepare("INSERT INTO add_on_services(name,description,price,billing_unit,sort_order,status) VALUES(?,?,?,?,?,?)")
        ->execute([$name,$desc,$price,$unit,$sort,$status]);
    resp(true, 'Add-on service added.');

  case 'delete_addon':
    $id = (int)($_POST['id']??0);
    if (!$id) resp(false,'Invalid ID.');
    $pdo->prepare("DELETE FROM add_on_services WHERE id=?")->execute([$id]);
    resp(true, 'Add-on service deleted.');

  case 'save_project':
    $id = (int)($_POST['id']??0);
    $project = sanitize($_POST['project_name']??'');
    $client = sanitize($_POST['client_name']??'');
    $email = filter_var(trim($_POST['client_email']??''), FILTER_VALIDATE_EMAIL) ?: null;
    $phone = sanitize($_POST['client_phone']??'');
    $category = sanitize($_POST['category']??'');
    $price = ($_POST['price'] ?? '') === '' ? null : (float)($_POST['price']??0);
    $desc = sanitize($_POST['description']??'');
    $status = in_array($_POST['status']??'', ['planning','in_progress','review','completed','on_hold','cancelled']) ? $_POST['status'] : 'planning';
    $start = $_POST['start_date'] ?: null;
    $due = $_POST['due_date'] ?: null;
    if (!$project || !$client) resp(false,'Project and client name are required.');
    if ($id) {
        $pdo->prepare("UPDATE managed_projects SET project_name=?,client_name=?,client_email=?,client_phone=?,category=?,price=?,description=?,status=?,start_date=?,due_date=? WHERE id=?")
            ->execute([$project,$client,$email,$phone,$category,$price,$desc,$status,$start,$due,$id]);
        resp(true, 'Project updated.');
    }
    $pdo->prepare("INSERT INTO managed_projects(project_name,client_name,client_email,client_phone,category,price,description,status,start_date,due_date) VALUES(?,?,?,?,?,?,?,?,?,?)")
        ->execute([$project,$client,$email,$phone,$category,$price,$desc,$status,$start,$due]);
    resp(true, 'Project added.');

  case 'update_project_status':
    $id = (int)($_POST['id']??0);
    $status = $_POST['status']??'';
    if (!$id || !in_array($status, ['planning','in_progress','review','completed','on_hold','cancelled'])) resp(false,'Invalid data.');
    $pdo->prepare("UPDATE managed_projects SET status=? WHERE id=?")->execute([$status,$id]);
    resp(true, 'Project status updated.');

  case 'delete_project':
    $id = (int)($_POST['id']??0);
    if (!$id) resp(false,'Invalid ID.');
    $pdo->prepare("DELETE FROM managed_projects WHERE id=?")->execute([$id]);
    resp(true, 'Project deleted.');

  case 'save_service':
    $id    = (int)($_POST['id']??0);
    $title = sanitize($_POST['title']??'');
    $icon  = sanitize($_POST['icon']??'');
    $desc  = sanitize($_POST['description']??'');
    $feats = $_POST['features']??'[]';
    $status= in_array($_POST['status']??'',['active','inactive']) ? $_POST['status'] : 'active';
    if (!$title) resp(false,'Title required.');
    $old_slug = null;
    if ($id) {
        $old = $pdo->prepare("SELECT slug FROM services WHERE id=?");
        $old->execute([$id]);
        $old_slug = $old->fetchColumn() ?: null;
        $slug = unique_service_slug($pdo, $title, $id);
        $pdo->prepare("UPDATE services SET title=?,icon=?,description=?,features=?,status=?,slug=? WHERE id=?")
            ->execute([$title,$icon,$desc,$feats,$status,$slug,$id]);
    } else {
        $slug = unique_service_slug($pdo, $title, 0);
        $pdo->prepare("INSERT INTO services(title,icon,description,features,status,slug) VALUES(?,?,?,?,?,?)")
            ->execute([$title,$icon,$desc,$feats,$status,$slug]);
    }
    generate_service_page($slug);
    if ($old_slug && $old_slug !== $slug) delete_service_page($old_slug);
    resp(true, 'Service saved and page updated.');

  case 'delete_service':
    $id = (int)($_POST['id']??0);
    if (!$id) resp(false,'Invalid ID.');
    $stmt = $pdo->prepare("SELECT slug FROM services WHERE id=?");
    $stmt->execute([$id]);
    $slug = $stmt->fetchColumn();
    $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]);
    delete_service_page($slug ?: null);
    resp(true, 'Service deleted and page removed.');

  // ── SERVICE ──
  case 'save_service':
    $id    = (int)($_POST['id']??0);
    $title = sanitize($_POST['title']??'');
    $icon  = sanitize($_POST['icon']??'🚀');
    $desc  = sanitize($_POST['description']??'');
    $feats = $_POST['features']??'[]'; // already JSON from JS
    $status= in_array($_POST['status']??'',['active','inactive']) ? $_POST['status'] : 'active';
    if (!$title) resp(false,'Title required.');
    if ($id) {
        $pdo->prepare("UPDATE services SET title=?,icon=?,description=?,features=?,status=? WHERE id=?")
            ->execute([$title,$icon,$desc,$feats,$status,$id]);
    } else {
        $pdo->prepare("INSERT INTO services(title,icon,description,features,status) VALUES(?,?,?,?,?)")
            ->execute([$title,$icon,$desc,$feats,$status]);
    }
    resp(true, 'Service saved.');

  case 'delete_service':
    $id = (int)($_POST['id']??0);
    if (!$id) resp(false,'Invalid ID.');
    $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]);
    resp(true, 'Service deleted.');

  // ── USER ──
  case 'save_user':
    if ($role !== 'admin') resp(false,'Insufficient permissions.');
    $id     = (int)($_POST['id']??0);
    $name   = sanitize($_POST['name']??'');
    $email  = filter_var(trim($_POST['email']??''), FILTER_VALIDATE_EMAIL);
    $pass   = $_POST['password']??'';
    $urole  = in_array($_POST['role']??'',['admin','team','client']) ? $_POST['role'] : 'client';
    $status = in_array($_POST['status']??'',['active','inactive']) ? $_POST['status'] : 'active';
    if (!$name || !$email) resp(false,'Name and email required.');
    if ($id) {
        if ($pass && strlen($pass) >= 8) {
            $pdo->prepare("UPDATE users SET name=?,email=?,password=?,role=?,status=? WHERE id=?")
                ->execute([$name,$email,password_hash($pass,PASSWORD_BCRYPT,['cost'=>12]),$urole,$status,$id]);
        } else {
            $pdo->prepare("UPDATE users SET name=?,email=?,role=?,status=? WHERE id=?")
                ->execute([$name,$email,$urole,$status,$id]);
        }
    } else {
        if (strlen($pass)<8) resp(false,'Password must be at least 8 characters.');
        $check = $pdo->prepare("SELECT id FROM users WHERE email=?"); $check->execute([$email]);
        if ($check->fetch()) resp(false,'Email already exists.');
        $pdo->prepare("INSERT INTO users(name,email,password,role,status) VALUES(?,?,?,?,?)")
            ->execute([$name,$email,password_hash($pass,PASSWORD_BCRYPT,['cost'=>12]),$urole,$status]);
    }
    resp(true, 'User saved.');

  case 'delete_user':
    if ($role !== 'admin') resp(false,'Insufficient permissions.');
    $id = (int)($_POST['id']??0);
    if (!$id || $id == $_SESSION['user_id']) resp(false,'Cannot delete this user.');
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    resp(true, 'User deleted.');

  // ── BLOG ──
  case 'save_blog':
    $id      = (int)($_POST['id']??0);
    $title   = sanitize($_POST['title']??'');
    $excerpt = sanitize($_POST['excerpt']??'');
    $content = $_POST['content']??''; // allow HTML
    $status  = in_array($_POST['status']??'',['draft','published']) ? $_POST['status'] : 'draft';
    if (!$title) resp(false,'Title required.');
    $slug = preg_replace('/[^a-z0-9-]+/','-',strtolower($title));
    $slug = trim($slug,'-');
    if ($id) {
        $pdo->prepare("UPDATE blog_posts SET title=?,excerpt=?,content=?,status=?,updated_at=NOW() WHERE id=?")
            ->execute([$title,$excerpt,$content,$status,$id]);
    } else {
        // ensure unique slug
        $base=$slug; $i=1;
        while ($pdo->prepare("SELECT id FROM blog_posts WHERE slug=?")->execute([$slug]) && $pdo->query("SELECT FOUND_ROWS()")->fetchColumn()) {
            $slug=$base.'-'.$i++; if($i>99) break;
        }
        $pdo->prepare("INSERT INTO blog_posts(title,slug,excerpt,content,status,author_id) VALUES(?,?,?,?,?,?)")
            ->execute([$title,$slug,$excerpt,$content,$status,$_SESSION['user_id']]);
    }
    resp(true, 'Post saved.');

  case 'delete_blog':
    $id = (int)($_POST['id']??0);
    if (!$id) resp(false,'Invalid ID.');
    $pdo->prepare("DELETE FROM blog_posts WHERE id=?")->execute([$id]);
    resp(true, 'Post deleted.');

  case 'delete_testi':
    $id = (int)($_POST['id']??0);
    if (!$id) resp(false,'Invalid ID.');
    $pdo->prepare("DELETE FROM testimonials WHERE id=?")->execute([$id]);
    resp(true, 'Testimonial deleted.');

  case 'save_testi':
    $id     = (int)($_POST['id']??0);
    $name   = sanitize($_POST['client_name']??'');
    $co     = sanitize($_POST['company']??'');
    $review = sanitize($_POST['review']??'');
    $rating = max(1, min(5, (int)($_POST['rating']??5)));
    $inits  = sanitize($_POST['avatar_initials']??'');
    $color  = sanitize($_POST['avatar_color']??'#7c3aed');
    $status = in_array($_POST['status']??'', ['active','inactive']) ? $_POST['status'] : 'active';
    if (!$name || !$review) resp(false,'Name and review are required.');
    if ($id) {
      $pdo->prepare("UPDATE testimonials SET client_name=?,company=?,review=?,rating=?,avatar_initials=?,avatar_color=?,status=? WHERE id=?")
          ->execute([$name,$co,$review,$rating,$inits,$color,$status,$id]);
      resp(true,'Testimonial updated.');
    } else {
      $pdo->prepare("INSERT INTO testimonials (client_name,company,review,rating,avatar_initials,avatar_color,status,sort_order) VALUES (?,?,?,?,?,?,?,0)")
          ->execute([$name,$co,$review,$rating,$inits,$color,$status]);
      resp(true,'Testimonial added.');
    }

  case 'save_plan':
    $id     = (int)($_POST['id']??0);
    $title  = sanitize($_POST['title']??'');
    $pm     = (int)($_POST['price_monthly']??0);
    $pa     = (int)($_POST['price_annual']??0);
    $desc   = sanitize($_POST['description']??'');
    $feats  = $_POST['features']??'[]';
    $hi     = (int)($_POST['highlighted']??0);
    $status = in_array($_POST['status']??'', ['active','inactive']) ? $_POST['status'] : 'active';
    if (!$title) resp(false,'Plan name is required.');
    // Validate features JSON
    $feats_arr = json_decode($feats, true);
    if (!is_array($feats_arr)) $feats_arr = [];
    $feats_json = json_encode($feats_arr);
    if ($id) {
      $pdo->prepare("UPDATE pricing_plans SET title=?,price_monthly=?,price_annual=?,description=?,features=?,highlighted=?,status=? WHERE id=?")
          ->execute([$title,$pm,$pa,$desc,$feats_json,$hi,$status,$id]);
      resp(true,'Plan updated.');
    } else {
      $pdo->prepare("INSERT INTO pricing_plans (title,price_monthly,price_annual,description,features,highlighted,status,sort_order) VALUES (?,?,?,?,?,?,?,0)")
          ->execute([$title,$pm,$pa,$desc,$feats_json,$hi,$status]);
      resp(true,'Plan created.');
    }

  default:
    resp(false, 'Unknown action.');
}
