ALTER TABLE website_inquiries
  ADD COLUMN address VARCHAR(255) NOT NULL DEFAULT '' AFTER phone;
