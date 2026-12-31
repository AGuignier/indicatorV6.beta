ALTER TABLE `flux`
    ADD COLUMN `jdbc_driver` VARCHAR(20) NOT NULL DEFAULT 'auto' AFTER `jdbc_url`;
