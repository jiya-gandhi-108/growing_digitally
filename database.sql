SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ─── USERS ───────────────────────────────────────────────
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(200) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','team','client') NOT NULL DEFAULT 'client',
  `avatar` varchar(255) DEFAULT NULL,
  `profile_label` varchar(150) DEFAULT NULL,
  `profile_bio` text,
  `profile_skills` text,
  `remember_token` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin user (password: Admin@123)
INSERT INTO `users` (`name`,`email`,`password`,`role`) VALUES
('Aditya Kumar','admin@growingdigitally.in','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
('Shruti Rao','shruti@growingdigitally.in','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','team'),
('Demo Client','client@brand.in','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','client');

-- ─── SERVICES ────────────────────────────────────────────
CREATE TABLE `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) DEFAULT NULL,
  `description` text,
  `icon` varchar(10) DEFAULT '🚀',
  `features` text COMMENT 'JSON array of feature strings',
  `sort_order` int(11) DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `services` (`title`,`description`,`icon`,`features`,`sort_order`) VALUES
('Website Design & Development','Conversion-focused websites built on modern tech stacks.','🌐','["Custom design from scratch","Mobile-first responsive build","Up to 8 pages included","Speed & Core Web Vitals optimised","CMS integration (WordPress/custom)","1 month post-launch support"]',1),
('Social Media Marketing','Full-service social presence management across every major platform.','📱','["Dedicated content team","Platform-specific strategy","Stories, Reels & Shorts","Community management","Monthly analytics reports","Paid social integration"]',2),
('Paid Advertising (PPC)','High-ROI ad campaigns across Google, Meta, and beyond.','📈','["Google Search & Display Ads","Meta (Facebook & Instagram) Ads","Campaign strategy & setup","Creative production included","Conversion tracking & pixels","Weekly optimisation & reporting"]',3),
('SEO & Content Marketing','Sustainable organic growth through technical SEO and content that ranks.','🔍','["Full technical SEO audit","On-page & off-page SEO","4-8 blog articles/month","Link building programme","Google Search Console management","Local SEO & Google Business Profile"]',4),
('E-Commerce Solutions','End-to-end e-commerce setup, optimisation, and growth.','🛒','["Shopify / WooCommerce build","Product catalogue setup","Payment gateway integration","Conversion rate optimisation","Abandoned cart recovery","Performance analytics dashboard"]',5),
('Brand Strategy & Identity','Build a brand that stands for something and is impossible to forget.','✨','["Brand positioning & messaging","Logo & visual identity system","Brand guidelines document","Tone of voice & copywriting","Collateral design","Social media visual kit"]',6);

-- ─── PRICING PLANS ──────────────────────────────────────
CREATE TABLE `pricing_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `price_monthly` int(11) NOT NULL,
  `price_annual` int(11) NOT NULL,
  `description` text,
  `features` text COMMENT 'JSON array',
  `highlighted` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `pricing_plans` (`title`,`price_monthly`,`price_annual`,`description`,`features`,`highlighted`,`sort_order`) VALUES
('Starter',15000,12000,'Perfect for small businesses and startups looking to establish their digital presence.','["1 Website or Landing Page (up to 5 pages)","Social media management — 2 platforms","8 designed posts per month","Basic on-page SEO setup","Google Business Profile optimisation","Monthly performance report","Email support (48hr response)"]',0,1),
('Growth',35000,28000,'For growing businesses ready to invest seriously in digital and see compound results.','["Custom website — up to 8 pages","Social media — 4 platforms managed","20 posts + Stories & Reels/Shorts","Google Ads & Meta Ads managed (up to ₹20k budget)","Full SEO: technical + 4 blog articles/month","Weekly reports + dedicated account manager","Priority WhatsApp support (4hr response)","Monthly strategy video call"]',1,2),
('Scale',75000,60000,'For established brands and high-growth companies that need a full dedicated team.','["Full custom website or web application","All social platforms managed","Unlimited content creation","Multi-platform ad campaigns (unlimited budget)","Advanced SEO + PR & link building","CRO programme with A/B testing","Email marketing automation","Dedicated team of 4 + 24/7 support","Quarterly in-person strategy sessions"]',0,3);

-- ─── CONTACT LEADS ──────────────────────────────────────
CREATE TABLE `add_on_services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(180) NOT NULL,
  `description` text,
  `price` varchar(80) DEFAULT NULL,
  `billing_unit` varchar(80) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `add_on_services` (`name`,`description`,`price`,`billing_unit`,`sort_order`) VALUES
('Extra Blog Articles','SEO-optimised, 1000+ words','Rs. 3,000','/each',1),
('Video Reel Production','Script + edit + captions','Rs. 5,000','/each',2),
('Email Marketing Setup','Full automation + sequences','Rs. 12,000','/mo',3),
('Landing Page Design','High-converting, A/B ready','Rs. 8,000','/each',4),
('WhatsApp Marketing','Campaigns + broadcast setup','Rs. 6,000','/mo',5),
('Influencer Campaign','Research, outreach & coordination','Rs. 15,000','/campaign',6);

CREATE TABLE `managed_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_name` varchar(220) NOT NULL,
  `client_name` varchar(180) NOT NULL,
  `client_email` varchar(200) DEFAULT NULL,
  `client_phone` varchar(40) DEFAULT NULL,
  `category` varchar(140) DEFAULT NULL,
  `price` decimal(12,2) DEFAULT NULL,
  `description` text,
  `status` enum('planning','in_progress','review','completed','on_hold','cancelled') NOT NULL DEFAULT 'planning',
  `start_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `contact_leads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(200) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `company` varchar(200) DEFAULT NULL,
  `service` varchar(200) DEFAULT NULL,
  `budget` varchar(100) DEFAULT NULL,
  `message` text,
  `status` enum('new','contacted','qualified','closed','lost') NOT NULL DEFAULT 'new',
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── BANNERS ─────────────────────────────────────────────
CREATE TABLE `banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(500) DEFAULT NULL,
  `bg_color` varchar(50) DEFAULT '#7c3aed',
  `text_color` varchar(50) DEFAULT '#ffffff',
  `button_text` varchar(100) DEFAULT NULL,
  `button_link` varchar(500) DEFAULT NULL,
  `button_color` varchar(50) DEFAULT '#ffffff',
  `image` varchar(500) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `banners` (`title`,`subtitle`,`bg_color`,`button_text`,`button_link`,`active`) VALUES
('🎉 Free Digital Audit — Worth ₹15,000 — Limited Slots This Month!','Get a comprehensive review of your website, ads & social presence at zero cost.','linear-gradient(135deg,#7c3aed,#06b6d4)','Claim Free Audit →','contact.php',1);

-- ─── TESTIMONIALS ────────────────────────────────────────
CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_name` varchar(150) NOT NULL,
  `company` varchar(200) DEFAULT NULL,
  `review` text NOT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 5,
  `avatar_initials` varchar(5) DEFAULT NULL,
  `avatar_color` varchar(50) DEFAULT '#7c3aed',
  `sort_order` int(11) DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `testimonials` (`client_name`,`company`,`review`,`rating`,`avatar_initials`,`avatar_color`,`sort_order`) VALUES
('Riya Malhotra','UrbanThreads Fashion','Growing Digitally completely transformed our online presence. In 90 days, our Instagram following grew from 4k to 22k and our website traffic tripled. The team is incredibly responsive and the results speak for themselves.',5,'RM','#7c3aed',1),
('Deepak Agarwal','AgroTech Solutions','I was sceptical about digital marketing ROI, but after 6 months with Growing Digitally, our Google Ads are generating a consistent 4.2× return. Their transparency with reporting is something no other agency I worked with could match.',5,'DA','#06b6d4',2),
('Priya Nair','DrNair Wellness Clinic','The website they built for us has become our best sales tool. Enquiries through the site went up 8× in the first month post-launch. Their understanding of the healthcare market specifically was impressive.',5,'PN','#22c55e',3);

-- ─── PROJECTS ────────────────────────────────────────────
CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` int(11) NOT NULL,
  `title` varchar(300) NOT NULL,
  `description` text,
  `progress` tinyint(3) NOT NULL DEFAULT 0,
  `status` enum('planning','in_progress','review','completed','on_hold') NOT NULL DEFAULT 'planning',
  `start_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── BLOG POSTS ──────────────────────────────────────────
CREATE TABLE `blog_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(500) NOT NULL,
  `slug` varchar(500) NOT NULL,
  `excerpt` text,
  `content` longtext,
  `featured_image` varchar(500) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── SITE SETTINGS ───────────────────────────────────────
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES
('site_name','Growing Digitally'),
('site_tagline','Digital Growth Agency'),
('contact_email','hello@growingdigitally.in'),
('contact_phone','+91 99999 99999'),
('contact_address','New Delhi, India'),
('hero_headline','Grow Faster. <span class=\"grad\">Smarter.</span> Digitally.'),
('hero_subtext','We are a full-service digital growth agency helping Indian brands scale through web design, performance marketing, and social media. Strategy-led. Results-driven.'),
('hero_cta_primary','Book Free Strategy Call →'),
('hero_cta_secondary','See How We Work'),
('footer_about','A full-service digital marketing agency helping Indian brands grow smarter and faster through web design, performance marketing, and social media.'),
('smtp_host','smtp.hostinger.com'),
('smtp_port','465'),
('smtp_user','hello@growingdigitally.in'),
('smtp_pass',''),
('smtp_from','hello@growingdigitally.in'),
('smtp_from_name','Growing Digitally'),
('social_linkedin','#'),
('social_facebook','#'),
('social_instagram','#'),
('social_youtube','#'),
('seo_title','Growing Digitally — Digital Growth Agency'),
('seo_description','Full-service digital marketing agency in New Delhi. Web design, SEO, social media, and paid advertising for Indian brands.'),
('ga_tracking_id',''),
('meta_pixel_id','');

-- ─── PASSWORD RESETS ─────────────────────────────────────
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(200) NOT NULL,
  `token` varchar(100) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- CHATBOT SESSIONS
CREATE TABLE IF NOT EXISTS `chatbot_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_token` varchar(64) NOT NULL,
  `visitor_name` varchar(150) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `company_name` varchar(200) DEFAULT NULL,
  `services_needed` varchar(255) DEFAULT NULL,
  `budget` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('new','reviewed','qualified','closed','spam') NOT NULL DEFAULT 'new',
  `ip_address` varchar(50) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_token` (`session_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `chatbot_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `sender` enum('visitor','bot','admin') NOT NULL,
  `message` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `session_id` (`session_id`),
  CONSTRAINT `fk_chatbot_messages_session` FOREIGN KEY (`session_id`) REFERENCES `chatbot_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `chatbot_context` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` enum('faq','article','pdf','note') NOT NULL DEFAULT 'faq',
  `title` varchar(255) NOT NULL,
  `keywords` varchar(255) DEFAULT NULL,
  `content` mediumtext NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
