-- The site adds these columns by itself (app/po_stock.php); this file is for doing it by hand.
ALTER TABLE transactions ADD COLUMN po_no VARCHAR(60) NOT NULL DEFAULT '' AFTER job_ref;
ALTER TABLE stock_requests ADD COLUMN po_no VARCHAR(60) NOT NULL DEFAULT '' AFTER job_ref;
