ALTER TABLE contact_enquiries
  ADD COLUMN form_source VARCHAR(40) NOT NULL DEFAULT 'contact' AFTER message;
