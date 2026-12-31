/*
SQLyog Ultimate v8.71 
MySQL - 5.5.5-10.4.32-MariaDB : Database - indicator
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`indicator` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `indicator`;

/*Table structure for table `actions` */

CREATE TABLE `actions` (
  `Nom` text DEFAULT NULL,
  `Programme` text DEFAULT NULL,
  `Pays` text DEFAULT NULL,
  `Rédacteur` text DEFAULT NULL,
  `Priorité` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Table structure for table `donnees_graphes` */

CREATE TABLE `donnees_graphes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_graphe` int(11) NOT NULL COMMENT 'Référence à l''ID du graphe dans la table `graphes`',
  `date` date NOT NULL COMMENT 'Date associée à la donnée (ex: mois pour un graphe mensuel)',
  `valeur` float NOT NULL COMMENT 'Valeur numérique de la donnée',
  `description` text DEFAULT NULL COMMENT 'Description optionnelle de la donnée',
  `date_ajout` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_graphe` (`id_graphe`),
  KEY `date` (`date`),
  CONSTRAINT `donnees_graphes_ibfk_1` FOREIGN KEY (`id_graphe`) REFERENCES `graphes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `graphes` */

CREATE TABLE `graphes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type_graphe` varchar(50) NOT NULL COMMENT 'Type de graphe : bar-chart, line-chart, area-chart, pie-chart, etc.',
  `lien_donnees` varchar(255) DEFAULT NULL COMMENT 'Lien vers la page des données associées',
  `lien_execution` varchar(255) DEFAULT NULL COMMENT 'Lien pour exécuter le graphe',
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `lien_imagegraph` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `type_graphe` (`type_graphe`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `ma_table` */

CREATE TABLE `ma_table` (
  `code_commune_INSEE` varchar(255) DEFAULT NULL,
  `nom_commune_postal` varchar(255) DEFAULT NULL,
  `code_postal` varchar(255) DEFAULT NULL,
  `libelle_acheminement` varchar(255) DEFAULT NULL,
  `ligne_5` varchar(255) DEFAULT NULL,
  `latitude` varchar(255) DEFAULT NULL,
  `longitude` varchar(255) DEFAULT NULL,
  `code_commune` varchar(255) DEFAULT NULL,
  `article` varchar(255) DEFAULT NULL,
  `nom_commune` varchar(255) DEFAULT NULL,
  `nom_commune_complet` varchar(255) DEFAULT NULL,
  `code_departement` varchar(255) DEFAULT NULL,
  `nom_departement` varchar(255) DEFAULT NULL,
  `code_region` varchar(255) DEFAULT NULL,
  `nom_region` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Table structure for table `page_garde` */

CREATE TABLE `page_garde` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_presentation` int(11) DEFAULT NULL,
  `partie` int(11) DEFAULT NULL,
  `titre` text DEFAULT NULL,
  `sous_titre` text DEFAULT NULL,
  `auteur` text DEFAULT NULL,
  `date` date DEFAULT NULL,
  `image_url` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Table structure for table `presentations` */

CREATE TABLE `presentations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` text DEFAULT NULL,
  `date_creation` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Table structure for table `slides` */

CREATE TABLE `slides` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `idpresentation` int(11) DEFAULT NULL,
  `idgraphe` int(11) DEFAULT NULL,
  `titre` text DEFAULT NULL,
  `ordre` int(11) DEFAULT NULL,
  `commentaire` text DEFAULT NULL,
  `partie` int(11) DEFAULT NULL,
  `id_analyse` int(10) unsigned DEFAULT NULL,
  `contenu_html` longtext DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Table structure for table `utilisateur_presentation` */

CREATE TABLE `utilisateur_presentation` (
  `id_utilisateur` int(11) NOT NULL,
  `id_presentation` int(11) NOT NULL,
  PRIMARY KEY (`id_utilisateur`,`id_presentation`),
  KEY `id_presentation` (`id_presentation`),
  CONSTRAINT `utilisateur_presentation_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id`),
  CONSTRAINT `utilisateur_presentation_ibfk_2` FOREIGN KEY (`id_presentation`) REFERENCES `presentations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Table structure for table `analyses` */

CREATE TABLE `analyses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `idutilisateur` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `question` text NOT NULL,
  `donnees` longtext NOT NULL,
  `requete` text DEFAULT NULL,
  `resultats` longtext DEFAULT NULL,
  `contenu_html` longtext NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_modification` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_analyses_utilisateur` (`idutilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `utilisateurs` */

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `date_inscription` datetime DEFAULT current_timestamp(),
  `prenom` varchar(100) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
