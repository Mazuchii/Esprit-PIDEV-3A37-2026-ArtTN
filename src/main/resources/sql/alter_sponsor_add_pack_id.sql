ALTER TABLE sponsor
ADD COLUMN pack_id INT NULL AFTER status;

ALTER TABLE sponsor
ADD INDEX idx_sponsor_pack_id (pack_id);

ALTER TABLE sponsor
ADD CONSTRAINT fk_sponsor_pack
FOREIGN KEY (pack_id) REFERENCES pack(id)
ON UPDATE CASCADE
ON DELETE SET NULL;
