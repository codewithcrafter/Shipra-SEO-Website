-- Add website response fields to the existing enquiries table.
ALTER TABLE contact_enquiries
  ADD COLUMN IF NOT EXISTS has_website TINYINT(1) NULL DEFAULT NULL AFTER phone,
  ADD COLUMN IF NOT EXISTS website_url VARCHAR(500) NOT NULL DEFAULT '' AFTER has_website;
