-- Migration "niveau client" à exécuter une seule fois après sauvegarde de la base.
-- Adapte les noms de colonnes à ton schéma réel avec SHOW COLUMNS FROM utilisateurs / graphes.

CREATE TABLE `clients` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom` VARCHAR(150) NOT NULL,
  `date_creation` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `utilisateurs`
  ADD COLUMN `client_id` INT NULL,
  ADD INDEX `idx_utilisateurs_client_id` (`client_id`);

ALTER TABLE `graphes`
  ADD COLUMN `client_id` INT NULL,
  ADD COLUMN `utilisateur_id` INT NULL,
  ADD INDEX `idx_graphes_client_id` (`client_id`),
  ADD INDEX `idx_graphes_utilisateur_id` (`utilisateur_id`);

-- À faire après backfill des données existantes, si nécessaire :
-- ALTER TABLE `utilisateurs` ADD CONSTRAINT `fk_utilisateurs_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`);
-- ALTER TABLE `graphes` ADD CONSTRAINT `fk_graphes_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`);
-- ALTER TABLE `graphes` ADD CONSTRAINT `fk_graphes_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`);
