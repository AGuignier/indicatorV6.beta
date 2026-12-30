ALTER TABLE `graphes`
  ADD COLUMN `version` INT NOT NULL DEFAULT 1 AFTER `id`,
  ADD COLUMN `idgraphe_origine` INT NULL DEFAULT NULL AFTER `version`,
  ADD UNIQUE KEY `uniq_graphes_origine_version` (`idgraphe_origine`, `version`);
