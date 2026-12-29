USE shipra_seo_website;

-- Safe to import repeatedly. Existing blogs, enquiries, admins and uploads are preserved.
CREATE TABLE IF NOT EXISTS blog_categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_blog_categories_name (name),
  UNIQUE KEY uq_blog_categories_slug (slug)
) ENGINE=InnoDB;

INSERT IGNORE INTO blog_categories(name,slug)
SELECT DISTINCT TRIM(category), LOWER(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(category),' ','-'),'&','and'),'/','-'),'.',''))
FROM blogs WHERE TRIM(category)<>'';

CREATE TABLE IF NOT EXISTS contact_enquiry_reads (
  enquiry_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_enquiry_reads_enquiry FOREIGN KEY (enquiry_id) REFERENCES contact_enquiries(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_settings (
  setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO admin_settings(setting_key,setting_value) VALUES
 ('admin_site_name','Shipra SEO'),
 ('default_blog_author',''),
 ('admin_timezone','Asia/Kolkata');
