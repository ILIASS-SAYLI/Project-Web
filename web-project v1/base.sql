-- =====================================================================
--  Projet : Gestion des clubs étudiants et de leurs événements
--  Script de création de la base + données de test
--  SGBD : MySQL 8.0.16+ ou MariaDB 10.4+ (XAMPP)
--  Import : phpMyAdmin > Importer, ou  mysql -u root -p < base.sql
-- =====================================================================

SET NAMES utf8mb4;

-- Importer dans une base neuve. Aucune base existante ne sera supprimée.
CREATE DATABASE clubs_ensam_26 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE clubs_ensam_26;

-- ---------------------------------------------------------------------
-- 1. TABLES
-- ---------------------------------------------------------------------

-- RG1
CREATE TABLE filiere (
    code_filiere  VARCHAR(10)  NOT NULL,
    libelle       VARCHAR(100) NOT NULL,
    CONSTRAINT pk_filiere PRIMARY KEY (code_filiere),
    CONSTRAINT uq_filiere_libelle UNIQUE (libelle)
) ENGINE=InnoDB;

-- RG1 : un étudiant appartient à une seule filière ; e-mail unique
CREATE TABLE etudiant (
    code_etudiant VARCHAR(15)  NOT NULL,
    nom           VARCHAR(50)  NOT NULL,
    prenom        VARCHAR(50)  NOT NULL,
    email         VARCHAR(100) NOT NULL,
    mot_de_passe  VARCHAR(255) NOT NULL,          -- hachage password_hash()
    code_filiere  VARCHAR(10)  NOT NULL,
    CONSTRAINT pk_etudiant PRIMARY KEY (code_etudiant),
    CONSTRAINT uq_etudiant_email UNIQUE (email),
    CONSTRAINT ck_etudiant_email CHECK (email LIKE '%_@_%._%'),
    CONSTRAINT fk_etudiant_filiere FOREIGN KEY (code_filiere)
        REFERENCES filiere (code_filiere) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- RG2
CREATE TABLE categorie (
    code_categorie VARCHAR(10)  NOT NULL,
    libelle        VARCHAR(100)  NOT NULL,
    CONSTRAINT pk_categorie PRIMARY KEY (code_categorie),
    CONSTRAINT uq_categorie_libelle UNIQUE (libelle)
) ENGINE=InnoDB;

-- RG2 + RG3 : un club relève d'une catégorie et est dirigé par un seul
-- étudiant ; un étudiant dirige au plus un club (UNIQUE)
CREATE TABLE club (
    num_club         INT          NOT NULL AUTO_INCREMENT,
    nom              VARCHAR(100) NOT NULL,
    description      TEXT         NULL,
    date_creation    DATE         NOT NULL,
    code_categorie   VARCHAR(10)  NOT NULL,
    code_responsable VARCHAR(15)  NOT NULL,
    CONSTRAINT pk_club PRIMARY KEY (num_club),
    CONSTRAINT uq_club_nom UNIQUE (nom),
    CONSTRAINT uq_club_responsable UNIQUE (code_responsable),
    CONSTRAINT fk_club_categorie FOREIGN KEY (code_categorie)
        REFERENCES categorie (code_categorie) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_club_responsable FOREIGN KEY (code_responsable)
        REFERENCES etudiant (code_etudiant) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- RG4 + RG5 : une seule demande par étudiant et par club (clé composée) ;
-- membre = demande au statut 'acceptee'
CREATE TABLE adhesion (
    code_etudiant VARCHAR(15) NOT NULL,
    num_club      INT         NOT NULL,
    date_demande  DATE        NOT NULL,
    statut        ENUM('en attente','acceptee','refusee') NOT NULL DEFAULT 'en attente',
    CONSTRAINT pk_adhesion PRIMARY KEY (code_etudiant, num_club),
    CONSTRAINT fk_adhesion_etudiant FOREIGN KEY (code_etudiant)
        REFERENCES etudiant (code_etudiant) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_adhesion_club FOREIGN KEY (num_club)
        REFERENCES club (num_club) ON DELETE CASCADE
) ENGINE=InnoDB;

-- RG6
CREATE TABLE salle (
    num_salle INT         NOT NULL AUTO_INCREMENT,
    nom       VARCHAR(50) NOT NULL,
    capacite  INT         NOT NULL,
    CONSTRAINT pk_salle PRIMARY KEY (num_salle),
    CONSTRAINT uq_salle_nom UNIQUE (nom),
    CONSTRAINT ck_salle_capacite CHECK (capacite > 0)
) ENGINE=InnoDB;

-- RG6 : un événement est organisé par un seul club, dans une seule salle
-- RG7 et RG8 : vérifiées par les déclencheurs (section 3)
CREATE TABLE evenement (
    num_evenement  INT          NOT NULL AUTO_INCREMENT,
    titre          VARCHAR(150) NOT NULL,
    date_evenement DATE         NOT NULL,
    heure_debut    TIME         NOT NULL,
    heure_fin      TIME         NOT NULL,
    nb_places      INT          NOT NULL,
    num_club       INT          NOT NULL,
    num_salle      INT          NOT NULL,
    CONSTRAINT pk_evenement PRIMARY KEY (num_evenement),
    CONSTRAINT ck_evenement_heures CHECK (heure_fin > heure_debut),
    CONSTRAINT ck_evenement_places CHECK (nb_places > 0),
    CONSTRAINT fk_evenement_club FOREIGN KEY (num_club)
        REFERENCES club (num_club) ON DELETE CASCADE,
    CONSTRAINT fk_evenement_salle FOREIGN KEY (num_salle)
        REFERENCES salle (num_salle) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- RG9 + RG12 : une seule inscription par étudiant et par événement ;
-- presence : NULL = pas encore notée, 1 = présent, 0 = absent
CREATE TABLE inscription (
    code_etudiant    VARCHAR(15) NOT NULL,
    num_evenement    INT         NOT NULL,
    date_inscription DATE        NOT NULL,
    presence         TINYINT(1)  NULL DEFAULT NULL,
    CONSTRAINT pk_inscription PRIMARY KEY (code_etudiant, num_evenement),
    CONSTRAINT ck_inscription_presence CHECK (presence IN (0, 1)),
    CONSTRAINT fk_inscription_etudiant FOREIGN KEY (code_etudiant)
        REFERENCES etudiant (code_etudiant) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_inscription_evenement FOREIGN KEY (num_evenement)
        REFERENCES evenement (num_evenement) ON DELETE CASCADE
) ENGINE=InnoDB;

-- RG13
CREATE TABLE sponsor (
    num_sponsor INT          NOT NULL AUTO_INCREMENT,
    nom         VARCHAR(100) NOT NULL,
    telephone   VARCHAR(20)  NOT NULL,
    email       VARCHAR(100) NOT NULL,
    CONSTRAINT pk_sponsor PRIMARY KEY (num_sponsor),
    CONSTRAINT uq_sponsor_nom UNIQUE (nom),
    CONSTRAINT ck_sponsor_email CHECK (email LIKE '%_@_%._%')
) ENGINE=InnoDB;

-- RG13 : association porteuse du montant versé
CREATE TABLE financement (
    num_sponsor   INT           NOT NULL,
    num_evenement INT           NOT NULL,
    montant       DECIMAL(10,2) NOT NULL,
    CONSTRAINT pk_financement PRIMARY KEY (num_sponsor, num_evenement),
    CONSTRAINT ck_financement_montant CHECK (montant > 0),
    CONSTRAINT fk_financement_sponsor FOREIGN KEY (num_sponsor)
        REFERENCES sponsor (num_sponsor) ON DELETE RESTRICT,
    CONSTRAINT fk_financement_evenement FOREIGN KEY (num_evenement)
        REFERENCES evenement (num_evenement) ON DELETE CASCADE
) ENGINE=InnoDB;

-- RG15 : compte administrateur séparé
CREATE TABLE administrateur (
    identifiant  VARCHAR(50)  NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    CONSTRAINT pk_administrateur PRIMARY KEY (identifiant)
) ENGINE=InnoDB;

CREATE INDEX idx_evenement_date  ON evenement (date_evenement);
CREATE INDEX idx_evenement_salle ON evenement (num_salle, date_evenement);


-- ---------------------------------------------------------------------
-- 2. DONNÉES DE TEST
--    Les dates sont calculées à partir du jour de l'import (CURDATE())
--    pour qu'il existe toujours un événement passé, à venir et complet.
--
--    Comptes de test :
--      Administrateur      : admin                  / Admin@2026
--      Étudiant            : amine.alaoui@ensam.ma  / Etudiant@2026
--      Responsable de club : sara.bennani@ensam.ma  / Etudiant@2026  (Club Robotique)
--      (tous les étudiants ont le mot de passe Etudiant@2026)
-- ---------------------------------------------------------------------

INSERT INTO administrateur (identifiant, mot_de_passe) VALUES
('admin', '$2y$10$PsTo3yuZ.vijl78HFqbOt.DinWd/VowmyHwaUE7DXHpv3HH66DSI6');

INSERT INTO filiere (code_filiere, libelle) VALUES
('GAIDT', 'IA et technologies des données'),
('GI',    'Génie industriel'),
('GM',    'Génie mécanique'),
('GEM',   'Génie électromécanique');

INSERT INTO etudiant (code_etudiant, nom, prenom, email, mot_de_passe, code_filiere) VALUES
('E2024001', 'Alaoui',   'Amine',   'amine.alaoui@ensam.ma',   '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GAIDT'),
('E2024002', 'Bennani',  'Sara',    'sara.bennani@ensam.ma',   '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GAIDT'),
('E2024003', 'Chraibi',  'Yassine', 'yassine.chraibi@ensam.ma','$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GI'),
('E2024004', 'Doukkali', 'Imane',   'imane.doukkali@ensam.ma', '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GM'),
('E2024005', 'El Fassi', 'Omar',    'omar.elfassi@ensam.ma',   '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GI'),
('E2024006', 'Fikri',    'Salma',   'salma.fikri@ensam.ma',    '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GEM'),
('E2024007', 'Ghazi',    'Mehdi',   'mehdi.ghazi@ensam.ma',    '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GM'),
('E2024008', 'Haddad',   'Nour',    'nour.haddad@ensam.ma',    '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GAIDT'),
('E2024009', 'Idrissi',  'Hamza',   'hamza.idrissi@ensam.ma',  '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GEM'),
('E2024010', 'Jabri',    'Lina',    'lina.jabri@ensam.ma',     '$2y$10$bXYiNJyMQC5YudJAC5YabeX4n2fZ1nYQ6lKSb/8A9OPyKILbTW0.6', 'GI');

INSERT INTO categorie (code_categorie, libelle) VALUES
('SPO', 'Sportif'),
('CUL', 'Culturel'),
('SCI', 'Scientifique'),
('SOC', 'Social');

INSERT INTO club (num_club, nom, description, date_creation, code_categorie, code_responsable) VALUES
(1, 'Club Robotique',   'Conception et programmation de robots, ateliers Arduino et compétitions.', '2019-10-01', 'SCI', 'E2024002'),
(2, 'Club Théâtre',     'Improvisation, mise en scène et spectacle de fin d''année.',              '2018-11-15', 'CUL', 'E2024005'),
(3, 'Club Football',    'Entraînements hebdomadaires et tournois inter-écoles.',                   '2017-09-20', 'SPO', 'E2024007'),
(4, 'Club Solidarité',  'Actions sociales, collectes et soutien scolaire.',                        '2020-02-10', 'SOC', 'E2024009');

-- Demandes d'adhésion dans chacun des trois statuts
INSERT INTO adhesion (code_etudiant, num_club, date_demande, statut) VALUES
('E2024001', 1, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'acceptee'),
('E2024001', 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'refusee'),
('E2024001', 3, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  'en attente'),
('E2024003', 1, DATE_SUB(CURDATE(), INTERVAL 50 DAY), 'acceptee'),
('E2024004', 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY),  'en attente'),
('E2024006', 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  'en attente'),
('E2024008', 1, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'refusee'),
('E2024004', 2, DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'acceptee'),
('E2024010', 2, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'acceptee'),
('E2024003', 3, DATE_SUB(CURDATE(), INTERVAL 70 DAY), 'acceptee'),
('E2024006', 3, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'acceptee'),
('E2024008', 4, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'acceptee'),
('E2024010', 4, DATE_SUB(CURDATE(), INTERVAL 4 DAY),  'en attente');

INSERT INTO salle (num_salle, nom, capacite) VALUES
(1, 'Amphi A',   120),
(2, 'Salle B12',  40),
(3, 'Salle C03',  25),
(4, 'Gymnase',   200);

INSERT INTO evenement (num_evenement, titre, date_evenement, heure_debut, heure_fin, nb_places, num_club, num_salle) VALUES
-- événements passés
(1, 'Atelier Arduino pour débutants',      DATE_SUB(CURDATE(), INTERVAL 10 DAY), '14:00', '17:00', 30,  1, 2),
(2, 'Collecte de fournitures scolaires',   DATE_SUB(CURDATE(), INTERVAL 25 DAY), '10:00', '13:00', 80,  4, 1),
-- événements à venir
(3, 'Soirée d''improvisation',             DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '18:00', '20:30',  5,  2, 3),  -- complet
(4, 'Compétition de robots suiveurs',      DATE_ADD(CURDATE(), INTERVAL 12 DAY), '09:00', '16:00', 100, 1, 1),
(5, 'Tournoi de football inter-filières',  DATE_ADD(CURDATE(), INTERVAL 20 DAY), '15:00', '19:00', 150, 3, 4),
(6, 'Hackathon IoT',                       DATE_ADD(CURDATE(), INTERVAL 30 DAY), '09:00', '18:00', 40,  1, 2),
(7, 'Conférence : bénévolat et engagement',DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '16:00', '18:00', 60,  4, 1);

INSERT INTO inscription (code_etudiant, num_evenement, date_inscription, presence) VALUES
-- événement passé n°1 : présences notées
('E2024001', 1, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 1),
('E2024003', 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 1),
('E2024004', 1, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 0),
('E2024008', 1, DATE_SUB(CURDATE(), INTERVAL 12 DAY), NULL),
-- événement passé n°2
('E2024008', 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 1),
('E2024010', 2, DATE_SUB(CURDATE(), INTERVAL 29 DAY), 1),
('E2024006', 2, DATE_SUB(CURDATE(), INTERVAL 28 DAY), 0),
-- événement n°3 : complet (5 places, 5 inscrits)
('E2024003', 3, DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL),
('E2024004', 3, DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL),
('E2024006', 3, DATE_SUB(CURDATE(), INTERVAL 5 DAY), NULL),
('E2024008', 3, DATE_SUB(CURDATE(), INTERVAL 4 DAY), NULL),
('E2024010', 3, DATE_SUB(CURDATE(), INTERVAL 3 DAY), NULL),
-- événements à venir
('E2024001', 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), NULL),
('E2024003', 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), NULL),
('E2024009', 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL),
('E2024001', 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL),
('E2024006', 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL),
('E2024007', 5, CURDATE(), NULL);

INSERT INTO sponsor (num_sponsor, nom, telephone, email) VALUES
(1, 'TechAtlas SARL',        '0535-401020', 'contact@techatlas.ma'),
(2, 'Imprimerie Zitoune',    '0535-778899', 'commandes@zitoune.ma'),
(3, 'Meknès Invest Banque',  '0522-334455', 'partenariats@mibanque.ma');

INSERT INTO financement (num_sponsor, num_evenement, montant) VALUES
(1, 1, 3000.00),
(1, 4, 8000.00),
(3, 4, 5000.00),
(2, 2, 1500.00),
(3, 2, 2500.00),
(2, 3, 800.00),
(1, 6, 6000.00);


-- ---------------------------------------------------------------------
-- 3. DÉCLENCHEURS (règles impossibles à exprimer par une simple contrainte)
--    Créés après les données de test : celles-ci contiennent des
--    inscriptions à des événements déjà passés (historique).
-- ---------------------------------------------------------------------

DELIMITER $$

-- RG7 + RG8 à l'ajout d'un événement
CREATE TRIGGER trg_evenement_bi BEFORE INSERT ON evenement
FOR EACH ROW
BEGIN
    DECLARE v_capacite INT;
    SELECT capacite INTO v_capacite FROM salle WHERE num_salle = NEW.num_salle FOR UPDATE;
    IF NEW.nb_places > v_capacite THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'RG7 : le nombre de places dépasse la capacité de la salle.';
    END IF;
    IF EXISTS (SELECT 1 FROM evenement e
               WHERE e.num_salle = NEW.num_salle
                 AND e.date_evenement = NEW.date_evenement
                 AND NEW.heure_debut < e.heure_fin
                 AND NEW.heure_fin > e.heure_debut) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'RG8 : la salle accueille déjà un événement sur ce créneau.';
    END IF;
END$$

-- RG7 + RG8 à la modification d'un événement
CREATE TRIGGER trg_evenement_bu BEFORE UPDATE ON evenement
FOR EACH ROW
BEGIN
    DECLARE v_capacite INT;
    SELECT capacite INTO v_capacite FROM salle WHERE num_salle = NEW.num_salle FOR UPDATE;
    IF NEW.nb_places < (SELECT COUNT(*) FROM inscription WHERE num_evenement = OLD.num_evenement) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Il y a déjà plus d’inscrits que de places.';
    END IF;
    IF TIMESTAMP(NEW.date_evenement, NEW.heure_fin) > NOW() AND EXISTS (
        SELECT 1 FROM inscription WHERE num_evenement = OLD.num_evenement AND presence IS NOT NULL
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Les présences sont déjà enregistrées pour cet événement.';
    END IF;
    IF NEW.nb_places > v_capacite THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'RG7 : le nombre de places dépasse la capacité de la salle.';
    END IF;
    IF EXISTS (SELECT 1 FROM evenement e
               WHERE e.num_salle = NEW.num_salle
                 AND e.date_evenement = NEW.date_evenement
                 AND e.num_evenement <> NEW.num_evenement
                 AND NEW.heure_debut < e.heure_fin
                 AND NEW.heure_fin > e.heure_debut) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'RG8 : la salle accueille déjà un événement sur ce créneau.';
    END IF;
END$$

-- RG7 : on ne réduit pas la capacité d'une salle sous les places d'un événement
CREATE TRIGGER trg_salle_bu BEFORE UPDATE ON salle
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM evenement
               WHERE num_salle = NEW.num_salle AND nb_places > NEW.capacite) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'RG7 : un événement de cette salle a plus de places que la nouvelle capacité.';
    END IF;
END$$

-- RG10 : pas d'inscription à un événement complet ou déjà passé
CREATE TRIGGER trg_inscription_bi BEFORE INSERT ON inscription
FOR EACH ROW
BEGIN
    DECLARE v_places INT;
    DECLARE v_debut DATETIME;
    DECLARE v_inscrits INT;
    SELECT nb_places, TIMESTAMP(date_evenement, heure_debut)
      INTO v_places, v_debut
      FROM evenement WHERE num_evenement = NEW.num_evenement FOR UPDATE;
    IF v_debut <= NOW() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'RG10 : cet événement est déjà passé.';
    END IF;
    SELECT COUNT(*) INTO v_inscrits FROM inscription WHERE num_evenement = NEW.num_evenement;
    IF v_inscrits >= v_places THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'RG10 : cet événement est complet.';
    END IF;
END$$

-- RG11 et RG12 : contrôles supplémentaires, même en dehors des formulaires.
CREATE TRIGGER controle_annulation BEFORE DELETE ON inscription
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM evenement WHERE num_evenement = OLD.num_evenement
               AND date_evenement <= CURDATE()) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Annulation possible uniquement avant le jour de l’événement.';
    END IF;
END$$

CREATE TRIGGER controle_presence BEFORE UPDATE ON inscription
FOR EACH ROW
BEGIN
    IF NEW.presence IS NOT NULL AND EXISTS (
        SELECT 1 FROM evenement WHERE num_evenement = NEW.num_evenement
        AND TIMESTAMP(date_evenement, heure_fin) > NOW()
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendez la fin de l’événement.';
    END IF;
END$$

DELIMITER ;
