# Growing Digitally — Full-Stack PHP + MySQL System
**Version:** 1.0  |  **Stack:** PHP 8+ · MySQL · HTML5 · CSS3 · Vanilla JS · AJAX  
**Hosting:** Hostinger Shared Hosting Compatible

---

## 📁 Project Structure

```
growing-digitally/
├── index.php               ← Homepage
├── about.php               ← About page
├── services.php            ← Services page
├── process.php             ← Our Process page
├── pricing.php             ← Pricing page
├── contact.php             ← Contact page
├── login.php               ← User login
├── signup.php              ← User registration
├── logout.php              ← Session logout
├── forgot-password.php     ← Password reset request
├── reset-password.php      ← Password reset form
├── database.sql            ← Full MySQL schema + seed data
│
├── includes/
│   ├── config.php          ← DB credentials + constants
│   ├── db.php              ← PDO connection
│   ├── auth.php            ← Auth functions, CSRF, session
│   ├── header.php          ← Shared navigation
│   └── footer.php          ← Shared footer
│
├── admin/
│   ├── index.php           ← Admin dashboard (all panels)
│   ├── login.php           ← Admin login
│   └── logout.php          ← Admin logout
│
├── ajax/
│   ├── contact-form.php    ← Contact form submission
│   └── admin-ajax.php      ← All admin CRUD operations
│
└── assets/
    ├── css/
    │   ├── main.css        ← Public website styles
    │   └── admin.css       ← Admin dashboard styles
    ├── js/
    │   └── main.js         ← Website JS (counters, FAQ, forms)
    ├── images/             ← Static images
    └── uploads/            ← User-uploaded files (create manually)
```

---

## 🚀 Deployment on Hostinger

### Step 1: Upload Files
Upload the entire `growing-digitally/` folder contents to your `public_html/` directory (or a subdirectory like `public_html/agency/`).

### Step 2: Create MySQL Database
1. Go to **Hostinger Control Panel → MySQL Databases**
2. Create a new database (e.g., `u123456_growdig`)
3. Create a database user with a strong password
4. Assign the user to the database with **All Privileges**

### Step 3: Import Database
1. Go to **phpMyAdmin** from Hostinger panel
2. Select your database
3. Click **Import** → Choose `database.sql`
4. Click **Go**

### Step 4: Configure Connection
Edit `includes/config.php`:

```php
define('DB_HOST', 'localhost');          // Usually 'localhost' on Hostinger
define('DB_NAME', 'u123456_growdig');   // Your database name
define('DB_USER', 'u123456_admin');     // Your database username
define('DB_PASS', 'YourStrongPass!');   // Your database password
define('SITE_URL', 'https://yourdomain.com'); // No trailing slash
```

### Step 5: Create Uploads Directory
Via Hostinger File Manager or FTP:
```
public_html/assets/uploads/   ← Create this folder, set permissions to 755
```

### Step 6: Change Default Passwords
Log into admin panel and immediately change passwords for all demo users:

| Email | Default Password | Role |
|-------|-----------------|------|
| admin@growingdigitally.in | `password` | Admin |
| shruti@growingdigitally.in | `password` | Team |
| client@brand.in | `password` | Client |

---

## 🔐 User Roles

| Role | Dashboard Access | Capabilities |
|------|----------------|--------------|
| **Admin** | Full access | All modules including User Management |
| **Team** | Limited | Leads, Content, Banners, Blog |
| **Client** | Basic | View assigned projects only |

---

## ⚙️ Admin Dashboard Modules

Access at: `yourdomain.com/admin/`

| Module | What it does |
|--------|-------------|
| **Overview** | Metrics, recent leads, quick actions |
| **Client Leads** | View/filter/update all contact form submissions |
| **Banners** | Create/activate/deactivate announcement bars |
| **Content Editor** | Edit hero text, CTAs, contact info dynamically |
| **Services** | Add/edit/delete service cards shown on website |
| **Pricing Plans** | Manage pricing tiers with features |
| **Testimonials** | Add/edit/delete client reviews |
| **Blog Posts** | Write, draft, publish blog articles |
| **Users** | *(Admin only)* Full user CRUD with role assignment |
| **Settings** | Social links, SEO meta, Google Analytics, Meta Pixel |

---

## 📧 Email Configuration

By default, the system uses PHP's `mail()` function. For reliable email delivery on Hostinger:

1. Go to your domain's **Email Accounts** in Hostinger panel
2. Create a sending email (e.g., `noreply@yourdomain.com`)
3. Edit `includes/auth.php` — update `send_email()` function to use PHPMailer with SMTP

For PHPMailer (recommended):
- Download from: https://github.com/PHPMailer/PHPMailer/releases
- Upload `src/` folder to `includes/phpmailer/`
- Update `send_email()` in `auth.php` to use SMTP credentials

---

## 🔒 Security Features

- ✅ PDO Prepared Statements (SQL Injection prevention)
- ✅ CSRF tokens on all forms
- ✅ `password_hash()` with bcrypt (cost 12)
- ✅ XSS protection via `htmlspecialchars()`
- ✅ Input sanitization on all user data
- ✅ Session regeneration on login
- ✅ Role-based access control
- ✅ Admin routes protected with `require_admin()`

---

## 🎨 Design System

**Fonts:** Cabinet Grotesk (headings) + Instrument Sans (body) — loaded from Google Fonts

**Colors:**
```css
--violet:    #7c3aed  /* Primary purple */
--cyan:      #06b6d4  /* Accent cyan */
--bg:        #0a0a0f  /* Main background */
--bg2:       #0f0f18  /* Card background */
--bg3:       #13131e  /* Elevated surface */
```

---

## 🛠 Common Issues & Fixes

**Blank page on Hostinger?**
- Ensure PHP 8.0+ is set in Hostinger's PHP Configuration
- Check error logs: `public_html/error_log`

**Database connection failed?**
- Verify DB_HOST is `localhost` (not `127.0.0.1`) on Hostinger
- Confirm DB_NAME, DB_USER, DB_PASS in `config.php`

**Emails not sending?**
- Hostinger blocks port 25; use port 587 or 465 via SMTP
- Set up Hostinger email account and use their SMTP settings

**Uploads not working?**
- Create `assets/uploads/` directory via File Manager
- Set folder permissions to `755`

---

## 📞 Contact Form → Lead Flow

1. Visitor fills contact form on website
2. AJAX submits to `ajax/contact-form.php`
3. Lead saved to `contact_leads` table in MySQL
4. Email notification sent to admin
5. Admin can view/update lead status in Dashboard → Client Leads

---

*Built with ♥ for Growing Digitally — Delhi NCR's Digital Growth Agency*
