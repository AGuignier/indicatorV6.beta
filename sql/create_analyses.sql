CREATE TABLE IF NOT EXISTS `analyses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `idutilisateur` INT NOT NULL,
    `nom` VARCHAR(255) NOT NULL,
    `question` TEXT NOT NULL,
    `donnees` LONGTEXT NOT NULL,
    `requete` TEXT DEFAULT NULL,
    `resultats` LONGTEXT DEFAULT NULL,
    `contenu_html` LONGTEXT NOT NULL,
    `date_creation` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `date_modification` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_analyses_utilisateur` (`idutilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
