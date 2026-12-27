-- À exécuter une seule fois sur la base MySQL/MariaDB avant d'utiliser traitement.php.
-- Si une colonne existe déjà, exécuter seulement l'ALTER correspondant à la colonne manquante.

ALTER TABLE `graphes`
  ADD COLUMN `requete` TEXT NULL COMMENT 'Requête SQL SQLite exécutée pour préparer les valeurs' AFTER `lien_imagegraph`;

ALTER TABLE `graphes`
  ADD COLUMN `valeurs` MEDIUMTEXT NULL COMMENT 'Résultats JSON de la requête SQL' AFTER `requete`;
