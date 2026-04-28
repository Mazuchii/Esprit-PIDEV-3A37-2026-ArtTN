ALTER TABLE pack
ADD COLUMN id_evenement INT NULL AFTER avantages;

ALTER TABLE pack
ADD INDEX idx_pack_id_evenement (id_evenement);

ALTER TABLE pack
ADD CONSTRAINT fk_pack_evenement
FOREIGN KEY (id_evenement) REFERENCES evenement(id)
ON UPDATE CASCADE
ON DELETE SET NULL;
