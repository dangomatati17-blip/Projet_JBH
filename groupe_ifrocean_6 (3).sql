-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : lun. 21 déc. 2026 à 17:27
-- Version du serveur : 10.11.14-MariaDB-0ubuntu0.24.04.1
-- Version de PHP : 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `groupe_ifrocean_6`
--

-- --------------------------------------------------------

--
-- Structure de la table `Collecte_des_donnes`
--

CREATE TABLE `Collecte_des_donnes` (
  `id_collecte` int(11) NOT NULL,
  `date_collecte` date NOT NULL,
  `id_plage` int(11) NOT NULL,
  `id_etude` int(11) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `id_utilisateur` int(11) DEFAULT NULL,
  `nombre_personnes` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `Collecte_des_donnes`
--

INSERT INTO `Collecte_des_donnes` (`id_collecte`, `date_collecte`, `id_plage`, `id_etude`, `latitude`, `longitude`, `id_utilisateur`, `nombre_personnes`) VALUES
(2, '2026-11-21', 1, 2, 12.0000000, 13.0000000, NULL, NULL),
(3, '2026-11-12', 1, 2, 12.0000000, 34.0000000, NULL, NULL),
(4, '2026-11-12', 1, 2, 12.0000000, 34.0000000, NULL, NULL),
(6, '2026-12-25', 3, 4, 35.0000000, 45.0000000, NULL, NULL),
(7, '2026-12-25', 3, 4, 35.0000000, 45.0000000, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `Comptage_espece`
--

CREATE TABLE `Comptage_espece` (
  `id_collecte` int(11) NOT NULL,
  `id_espece` int(11) NOT NULL,
  `nombre_individus` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `Comptage_espece`
--

INSERT INTO `Comptage_espece` (`id_collecte`, `id_espece`, `nombre_individus`) VALUES
(2, 1, 12),
(3, 1, 9),
(4, 1, 12),
(6, 1, 5);

-- --------------------------------------------------------

--
-- Structure de la table `Comptage_zone`
--

CREATE TABLE `Comptage_zone` (
  `id_zone` int(11) NOT NULL,
  `id_espece` int(11) NOT NULL,
  `nombre_individus` int(11) NOT NULL DEFAULT 0
) ;

--
-- Déchargement des données de la table `Comptage_zone`
--

INSERT INTO `Comptage_zone` (`id_zone`, `id_espece`, `nombre_individus`) VALUES
(5, 1, 5);

-- --------------------------------------------------------

--
-- Structure de la table `Espece`
--

CREATE TABLE `Espece` (
  `id_espece` int(11) NOT NULL,
  `nom_espece` varchar(255) NOT NULL,
  `nom_commun` varchar(255) DEFAULT NULL,
  `classe` varchar(100) DEFAULT NULL,
  `embranchement` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `Espece`
--

INSERT INTO `Espece` (`id_espece`, `nom_espece`, `nom_commun`, `classe`, `embranchement`) VALUES
(1, 'Arenicola marina', 'Arénicole', 'Polychaeta', 'Annelida'),
(2, 'Hediste diversicolor', 'Néreide', 'Polychaeta', 'Annelida'),
(3, 'Nephtys hombergii', 'Néphthys', 'Polychaeta', 'Annelida'),
(4, 'Scoloplos armiger', 'Scoloplos', 'Polychaeta', 'Annelida'),
(5, 'Lanice conchilega', 'Lanice', 'Polychaeta', 'Annelida');

-- --------------------------------------------------------

--
-- Structure de la table `Etudes`
--

CREATE TABLE `Etudes` (
  `id_etude` int(11) NOT NULL,
  `nom_etude` varchar(255) NOT NULL,
  `code_etude` varchar(50) DEFAULT NULL,
  `date_lancement` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `id_utilisateur` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `Etudes`
--

INSERT INTO `Etudes` (`id_etude`, `nom_etude`, `code_etude`, `date_lancement`, `description`, `id_utilisateur`) VALUES
(2, 'Étude de la biodiversité', NULL, NULL, NULL, NULL),
(3, 'Étude de protection marine', NULL, NULL, NULL, NULL),
(4, 'espresse', '242', '2026-12-18', 'teste', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `etude_plage`
--

CREATE TABLE `etude_plage` (
  `id_etude` int(11) NOT NULL,
  `id_plage` int(11) NOT NULL,
  `superficie` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `etude_plage`
--

INSERT INTO `etude_plage` (`id_etude`, `id_plage`, `superficie`) VALUES
(2, 1, 0.00),
(4, 3, 0.00);

-- --------------------------------------------------------

--
-- Structure de la table `Historique`
--

CREATE TABLE `Historique` (
  `id_historique` int(11) NOT NULL,
  `date` date NOT NULL,
  `id_etude` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `journal_modif`
--

CREATE TABLE `journal_modif` (
  `id_modif` int(11) NOT NULL,
  `id_utilisateur` int(11) NOT NULL,
  `action` varchar(10) NOT NULL,
  `nom_table` varchar(50) NOT NULL,
  `id_element` int(11) NOT NULL,
  `date_modif` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `Plage`
--

CREATE TABLE `Plage` (
  `id_plage` int(11) NOT NULL,
  `nom_plage` varchar(255) NOT NULL,
  `commune` varchar(100) DEFAULT NULL,
  `departement` varchar(100) DEFAULT NULL,
  `superficie_estran` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `Plage`
--

INSERT INTO `Plage` (`id_plage`, `nom_plage`, `commune`, `departement`, `superficie_estran`) VALUES
(1, 'Plage de la Baule', NULL, NULL, NULL),
(3, 'Plage test', 'Nantes', 'Loire Atlantique', 1238.00),
(4, 'Plage de Pentrez', 'Saint-Nic', 'Finistère', 1238.00);

-- --------------------------------------------------------

--
-- Structure de la table `sommet`
--

CREATE TABLE `sommet` (
  `id_zone` int(11) NOT NULL,
  `rang` int(11) NOT NULL CHECK (`rang` between 1 and 4),
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `sommet`
--

INSERT INTO `sommet` (`id_zone`, `rang`, `latitude`, `longitude`) VALUES
(1, 1, 48.1864389, -4.2982528),
(1, 2, 48.1863083, -4.2981750),
(1, 3, 48.1859417, -4.3000722),
(1, 4, 48.1861111, -4.3001639),
(2, 1, 48.1810451, -4.2951089),
(2, 2, 48.1809349, -4.2950720),
(2, 3, 48.1806476, -4.2969358),
(2, 4, 48.1808033, -4.2970655),
(3, 1, 48.7172000, -4.0305000),
(3, 2, 48.7173946, -4.0304377),
(3, 3, 48.7171314, -4.0285732),
(3, 4, 48.7169368, -4.0286355),
(4, 1, 48.1864389, -4.2982528),
(4, 2, 48.1863083, -4.2981750),
(4, 3, 48.1859417, -4.3000722),
(4, 4, 48.1861111, -4.3001639),
(5, 1, 47.2180000, -1.5530000),
(5, 2, 47.2180000, -1.5528000),
(5, 3, 47.2182000, -1.5528000),
(5, 4, 47.2182000, -1.5530000);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `login` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `role` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `login`, `mot_de_passe`, `nom`, `prenom`, `role`) VALUES
(1, 'admin@ifrocean.fr', '$2y$10$mOoBRQzPZrHPs3KF2XDl.ev0MwiwZnFUoPu7vGy2YlofE4Lli4KNa', 'GOMA', 'DAN', 'admin'),
(2, 'preleveur@ifrocean.fr', '$2y$10$zqikd1WDJ9TtunRwEPz9vuzt9moZntbn2c4nAtqAp8UtiIKQBsFpG', 'TATI', 'JORDAN', 'preleveur');

-- --------------------------------------------------------

--
-- Structure de la table `zone`
--

CREATE TABLE `zone` (
  `id_zone` int(11) NOT NULL,
  `nom_zone` varchar(30) NOT NULL,
  `surface_m2` decimal(12,2) NOT NULL CHECK (`surface_m2` > 0),
  `id_collecte` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `zone`
--

INSERT INTO `zone` (`id_zone`, `nom_zone`, `surface_m2`, `id_collecte`) VALUES
(1, 'Zone A', 2585.48, 2),
(2, 'Zone C', 2265.25, 2),
(3, 'Zone 1', 3079.82, 3),
(4, 'Zone A', 2585.48, 4),
(5, 'zone test', 335.92, 6);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `Collecte_des_donnes`
--
ALTER TABLE `Collecte_des_donnes`
  ADD PRIMARY KEY (`id_collecte`),
  ADD KEY `id_plage` (`id_plage`),
  ADD KEY `id_etude` (`id_etude`),
  ADD KEY `fk_collecte_etude_plage` (`id_etude`,`id_plage`),
  ADD KEY `id_utilisateur` (`id_utilisateur`),
  ADD KEY `idx_collecte_date` (`date_collecte`);

--
-- Index pour la table `Comptage_espece`
--
ALTER TABLE `Comptage_espece`
  ADD PRIMARY KEY (`id_collecte`,`id_espece`),
  ADD KEY `id_espece` (`id_espece`);

--
-- Index pour la table `Comptage_zone`
--
ALTER TABLE `Comptage_zone`
  ADD PRIMARY KEY (`id_zone`,`id_espece`),
  ADD KEY `fk_comptage_zone_espece` (`id_espece`);

--
-- Index pour la table `Espece`
--
ALTER TABLE `Espece`
  ADD PRIMARY KEY (`id_espece`);

--
-- Index pour la table `Etudes`
--
ALTER TABLE `Etudes`
  ADD PRIMARY KEY (`id_etude`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `etude_plage`
--
ALTER TABLE `etude_plage`
  ADD PRIMARY KEY (`id_etude`,`id_plage`),
  ADD KEY `id_plage` (`id_plage`);

--
-- Index pour la table `Historique`
--
ALTER TABLE `Historique`
  ADD PRIMARY KEY (`id_historique`),
  ADD KEY `id_etude` (`id_etude`);

--
-- Index pour la table `journal_modif`
--
ALTER TABLE `journal_modif`
  ADD PRIMARY KEY (`id_modif`),
  ADD KEY `journal_modif_ibfk_1` (`id_utilisateur`);

--
-- Index pour la table `Plage`
--
ALTER TABLE `Plage`
  ADD PRIMARY KEY (`id_plage`);

--
-- Index pour la table `sommet`
--
ALTER TABLE `sommet`
  ADD PRIMARY KEY (`id_zone`,`rang`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `login` (`login`);

--
-- Index pour la table `zone`
--
ALTER TABLE `zone`
  ADD PRIMARY KEY (`id_zone`),
  ADD KEY `id_collecte` (`id_collecte`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `Collecte_des_donnes`
--
ALTER TABLE `Collecte_des_donnes`
  MODIFY `id_collecte` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `Espece`
--
ALTER TABLE `Espece`
  MODIFY `id_espece` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `Etudes`
--
ALTER TABLE `Etudes`
  MODIFY `id_etude` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `journal_modif`
--
ALTER TABLE `journal_modif`
  MODIFY `id_modif` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `Plage`
--
ALTER TABLE `Plage`
  MODIFY `id_plage` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `zone`
--
ALTER TABLE `zone`
  MODIFY `id_zone` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `Collecte_des_donnes`
--
ALTER TABLE `Collecte_des_donnes`
  ADD CONSTRAINT `Collecte_des_donnes_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id`),
  ADD CONSTRAINT `collecte_des_donnes_ibfk_2` FOREIGN KEY (`id_plage`) REFERENCES `Plage` (`id_plage`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `collecte_des_donnes_ibfk_3` FOREIGN KEY (`id_etude`) REFERENCES `Etudes` (`id_etude`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_collecte_etude_plage` FOREIGN KEY (`id_etude`,`id_plage`) REFERENCES `etude_plage` (`id_etude`, `id_plage`);

--
-- Contraintes pour la table `Comptage_espece`
--
ALTER TABLE `Comptage_espece`
  ADD CONSTRAINT `comptage_espece_ibfk_1` FOREIGN KEY (`id_espece`) REFERENCES `Espece` (`id_espece`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_comptage_collecte` FOREIGN KEY (`id_collecte`) REFERENCES `Collecte_des_donnes` (`id_collecte`);

--
-- Contraintes pour la table `Comptage_zone`
--
ALTER TABLE `Comptage_zone`
  ADD CONSTRAINT `fk_comptage_zone_espece` FOREIGN KEY (`id_espece`) REFERENCES `Espece` (`id_espece`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_comptage_zone_zone` FOREIGN KEY (`id_zone`) REFERENCES `zone` (`id_zone`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `Etudes`
--
ALTER TABLE `Etudes`
  ADD CONSTRAINT `Etudes_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id`);

--
-- Contraintes pour la table `etude_plage`
--
ALTER TABLE `etude_plage`
  ADD CONSTRAINT `fk_etude_plage_etudes` FOREIGN KEY (`id_etude`) REFERENCES `Etudes` (`id_etude`),
  ADD CONSTRAINT `fk_etude_plage_plage` FOREIGN KEY (`id_plage`) REFERENCES `Plage` (`id_plage`);

--
-- Contraintes pour la table `Historique`
--
ALTER TABLE `Historique`
  ADD CONSTRAINT `historique_ibfk_1` FOREIGN KEY (`id_etude`) REFERENCES `Etudes` (`id_etude`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Contraintes pour la table `journal_modif`
--
ALTER TABLE `journal_modif`
  ADD CONSTRAINT `journal_modif_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id`);

--
-- Contraintes pour la table `sommet`
--
ALTER TABLE `sommet`
  ADD CONSTRAINT `sommet_ibfk_1` FOREIGN KEY (`id_zone`) REFERENCES `zone` (`id_zone`);

--
-- Contraintes pour la table `zone`
--
ALTER TABLE `zone`
  ADD CONSTRAINT `zone_ibfk_1` FOREIGN KEY (`id_collecte`) REFERENCES `Collecte_des_donnes` (`id_collecte`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
