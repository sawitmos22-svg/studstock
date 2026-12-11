ALTER TABLE products
  MODIFY COLUMN diameter_mm DECIMAL(10,4) NULL,
  MODIFY COLUMN length_mm DECIMAL(10,4) NOT NULL,
  ADD COLUMN jde VARCHAR(80) DEFAULT '' AFTER description,
  ADD COLUMN short_description VARCHAR(500) DEFAULT '' AFTER jde,
  ADD COLUMN coating VARCHAR(120) DEFAULT '' AFTER short_description,
  ADD COLUMN shelf_location VARCHAR(80) DEFAULT '' AFTER coating,
  ADD INDEX idx_jde (jde);
