-- =====================================================================
--  SUPERCAR-WEB v2 : schéma, procédures stockées, déclencheurs, données
--  SGBD : MySQL 5.7+ / MariaDB 10.3+   |   Encodage : utf8mb4
--  Import : phpMyAdmin > Importer (ou : mysql -u user -p base < supercar.sql)
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ATTENTION : les tables ci-dessous sont supprimées puis recréées. Exportez une sauvegarde avant si elles contiennent des données.
-- `login_admin` n'est JAMAIS supprimée (voir sql/01_migration_login_admin.sql).
DROP TABLE IF EXISTS contenu_accueil, log_activite, journal_essai, newsletter, vente, essai, contact, service, voiture, entrepot, marque, client, utilisateur;
DROP PROCEDURE IF EXISTS sp_enregistrer_vente;
DROP PROCEDURE IF EXISTS sp_commissions_mois;
DROP PROCEDURE IF EXISTS sp_stats_dashboard;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS login_admin (            -- comptes du back-office
  id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur VARCHAR(50)  NOT NULL UNIQUE,
  nom_complet     VARCHAR(100) NOT NULL,
  mot_de_passe    VARCHAR(255) NOT NULL,            -- hash bcrypt
  role            ENUM('admin','vendeur') NOT NULL DEFAULT 'vendeur',
  taux_commission DECIMAL(4,2) NOT NULL DEFAULT 2.00, -- 2 % par voiture vendue (cahier des charges)
  actif           TINYINT(1) NOT NULL DEFAULT 1,
  derniere_connexion DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE client (                 -- comptes des internautes
  id_client INT AUTO_INCREMENT PRIMARY KEY,
  nom       VARCHAR(100) NOT NULL,
  email     VARCHAR(150) NOT NULL UNIQUE,
  telephone VARCHAR(30)  NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE marque (
  id_marque INT AUTO_INCREMENT PRIMARY KEY,
  nom  VARCHAR(60) NOT NULL UNIQUE,
  pays VARCHAR(60) NULL
) ENGINE=InnoDB;

CREATE TABLE entrepot (               -- 4 entrepôts (cahier des charges)
  id_entrepot INT AUTO_INCREMENT PRIMARY KEY,
  nom   VARCHAR(80) NOT NULL,
  ville VARCHAR(80) NULL
) ENGINE=InnoDB;

CREATE TABLE voiture (
  id_voiture  INT AUTO_INCREMENT PRIMARY KEY,
  id_marque   INT NOT NULL,
  id_entrepot INT NULL,
  modele      VARCHAR(100) NOT NULL,
  annee       SMALLINT NULL,
  prix        DECIMAL(10,2) NOT NULL,
  kilometrage INT NOT NULL DEFAULT 0,
  carburant   ENUM('Essence','Diesel','Hybride','Électrique') NOT NULL DEFAULT 'Essence',
  transmission ENUM('Automatique','Manuelle') NOT NULL DEFAULT 'Automatique',
  puissance_ch SMALLINT NULL,
  couleur     VARCHAR(40) NULL,
  etat        ENUM('Neuve','Reconditionnée') NOT NULL DEFAULT 'Neuve',
  pays_origine VARCHAR(60) NULL,
  description TEXT NULL,
  image       VARCHAR(255) NULL,
  en_vedette  TINYINT(1) NOT NULL DEFAULT 0,
  statut      ENUM('Disponible','Réservée','Vendue') NOT NULL DEFAULT 'Disponible',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_v_marque   FOREIGN KEY (id_marque)   REFERENCES marque(id_marque),
  CONSTRAINT fk_v_entrepot FOREIGN KEY (id_entrepot) REFERENCES entrepot(id_entrepot) ON DELETE SET NULL,
  INDEX idx_statut (statut), INDEX idx_prix (prix)
) ENGINE=InnoDB;

CREATE TABLE service (                -- services OU événements
  id_service INT AUTO_INCREMENT PRIMARY KEY,
  type       ENUM('Service','Événement') NOT NULL DEFAULT 'Service',
  libelle    VARCHAR(120) NOT NULL,
  description TEXT NULL,
  icone      VARCHAR(30) NOT NULL DEFAULT 'wrench',
  date_evenement DATE NULL,
  actif      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE essai (
  id_essai   INT AUTO_INCREMENT PRIMARY KEY,
  id_voiture INT NOT NULL,
  id_client  INT NULL,
  nom        VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  telephone  VARCHAR(30)  NULL,
  date_essai DATE NOT NULL,
  heure_essai TIME NOT NULL,
  message    VARCHAR(500) NULL,
  statut     ENUM('En attente','Approuvée','Refusée','Effectuée','Annulée') NOT NULL DEFAULT 'En attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_e_voiture FOREIGN KEY (id_voiture) REFERENCES voiture(id_voiture) ON DELETE CASCADE,
  CONSTRAINT fk_e_client  FOREIGN KEY (id_client)  REFERENCES client(id_client)  ON DELETE SET NULL,
  INDEX idx_date (date_essai, heure_essai)
) ENGINE=InnoDB;

CREATE TABLE journal_essai (          -- alimenté par un déclencheur
  id_journal INT AUTO_INCREMENT PRIMARY KEY,
  id_essai INT NOT NULL,
  ancien_statut VARCHAR(20), nouveau_statut VARCHAR(20),
  date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vente (
  id_vente   INT AUTO_INCREMENT PRIMARY KEY,
  id_voiture INT NOT NULL UNIQUE,
  id_vendeur INT NOT NULL,
  nom_client VARCHAR(100) NOT NULL,
  prix_vente DECIMAL(10,2) NOT NULL,
  commission DECIMAL(10,2) NOT NULL DEFAULT 0,
  date_vente DATE NOT NULL,
  CONSTRAINT fk_vt_voiture FOREIGN KEY (id_voiture) REFERENCES voiture(id_voiture),
  CONSTRAINT fk_vt_vendeur FOREIGN KEY (id_vendeur) REFERENCES login_admin(id_utilisateur)
) ENGINE=InnoDB;

CREATE TABLE log_activite (
  id INT AUTO_INCREMENT PRIMARY KEY,
  table_cible VARCHAR(50) NOT NULL, action VARCHAR(10) NOT NULL, id_cible INT NULL, detail TEXT NULL,
  fait_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE contenu_accueil (        -- contenu éditable de la page d'accueil
  id INT NOT NULL DEFAULT 1 PRIMARY KEY,
  titre_principal TEXT NOT NULL, image_hero VARCHAR(255) NULL,
  section_titre VARCHAR(255) NOT NULL, section_description TEXT NOT NULL, section_mission TEXT NOT NULL,
  image_showroom VARCHAR(255) NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE contact (
  id_contact INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL,
  objet VARCHAR(150) NOT NULL, message TEXT NOT NULL,
  statut ENUM('Nouveau','Lu','Traité') NOT NULL DEFAULT 'Nouveau',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE newsletter (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  DÉCLENCHEURS (TRIGGERS)
-- ---------------------------------------------------------------------
DELIMITER $$

-- 1) Calcule automatiquement la commission du vendeur (taux propre à chaque vendeur, 2 % par défaut)
CREATE TRIGGER trg_vente_commission BEFORE INSERT ON vente
FOR EACH ROW
BEGIN
  DECLARE v_taux DECIMAL(4,2);
  SELECT taux_commission INTO v_taux FROM login_admin WHERE id_utilisateur = NEW.id_vendeur;
  SET NEW.commission = ROUND(NEW.prix_vente * IFNULL(v_taux, 2) / 100, 2);
END$$

-- 2) Passe la voiture à « Vendue » dès qu'une vente est enregistrée
CREATE TRIGGER trg_vente_statut AFTER INSERT ON vente
FOR EACH ROW
BEGIN
  UPDATE voiture SET statut = 'Vendue' WHERE id_voiture = NEW.id_voiture;
END$$

-- 3) Historise chaque changement de statut d'une demande d'essai
CREATE TRIGGER trg_essai_journal AFTER UPDATE ON essai
FOR EACH ROW
BEGIN
  IF OLD.statut <> NEW.statut THEN
    INSERT INTO journal_essai (id_essai, ancien_statut, nouveau_statut)
    VALUES (NEW.id_essai, OLD.statut, NEW.statut);
  END IF;
END$$


-- Anti-doublon de créneau directement dans la base (filet de sécurité en cas de réservations simultanées)
DROP TRIGGER IF EXISTS trg_essai_no_doublon$$
CREATE TRIGGER trg_essai_no_doublon BEFORE INSERT ON essai
FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM essai WHERE id_voiture = NEW.id_voiture AND date_essai = NEW.date_essai
             AND heure_essai = NEW.heure_essai AND statut IN ('En attente','Approuvée')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce créneau est déjà réservé pour cette voiture.';
  END IF;
END$$

-- Journal d'activité (table log_activite déjà utilisée par vos déclencheurs `inscription`)
DROP TRIGGER IF EXISTS trg_vente_log$$
CREATE TRIGGER trg_vente_log AFTER INSERT ON vente
FOR EACH ROW
BEGIN
  INSERT INTO log_activite (table_cible, action, id_cible, detail)
  VALUES ('vente', 'INSERT', NEW.id_vente, CONCAT('Vente voiture #', NEW.id_voiture, ' à ', NEW.nom_client, ' : ', NEW.prix_vente, ' (commission ', NEW.commission, ')'));
END$$

DROP TRIGGER IF EXISTS trg_voiture_delete$$
CREATE TRIGGER trg_voiture_delete BEFORE DELETE ON voiture
FOR EACH ROW
BEGIN
  INSERT INTO log_activite (table_cible, action, id_cible, detail)
  VALUES ('voiture', 'DELETE', OLD.id_voiture, CONCAT('Suppression voiture : ', OLD.modele));
END$$

-- ---------------------------------------------------------------------
--  PROCÉDURES STOCKÉES
-- ---------------------------------------------------------------------
-- Enregistre une vente de façon atomique (le trigger fait le reste)
CREATE PROCEDURE sp_enregistrer_vente (IN p_voiture INT, IN p_vendeur INT, IN p_client VARCHAR(100), IN p_prix DECIMAL(10,2))
BEGIN
  DECLARE v_statut VARCHAR(20);
  SELECT statut INTO v_statut FROM voiture WHERE id_voiture = p_voiture FOR UPDATE;
  IF v_statut IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Voiture introuvable';
  ELSEIF v_statut = 'Vendue' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette voiture est déjà vendue';
  END IF;
  INSERT INTO vente (id_voiture, id_vendeur, nom_client, prix_vente, date_vente)
  VALUES (p_voiture, p_vendeur, p_client, p_prix, CURDATE());
END$$

-- Commissions par vendeur pour un mois donné
CREATE PROCEDURE sp_commissions_mois (IN p_annee INT, IN p_mois INT)
BEGIN
  SELECT u.id_utilisateur, u.nom_complet, u.taux_commission,
         COUNT(v.id_vente) AS nb_ventes,
         IFNULL(SUM(v.prix_vente),0) AS chiffre_affaires,
         IFNULL(SUM(v.commission),0) AS total_commission
  FROM login_admin u
  LEFT JOIN vente v ON v.id_vendeur = u.id_utilisateur
       AND YEAR(v.date_vente) = p_annee AND MONTH(v.date_vente) = p_mois
  WHERE u.role = 'vendeur'
  GROUP BY u.id_utilisateur, u.nom_complet, u.taux_commission
  ORDER BY total_commission DESC;
END$$

-- Indicateurs du tableau de bord
CREATE PROCEDURE sp_stats_dashboard ()
BEGIN
  SELECT
    (SELECT COUNT(*) FROM voiture WHERE statut = 'Disponible')          AS voitures_dispo,
    (SELECT COUNT(*) FROM essai   WHERE statut = 'En attente')          AS essais_attente,
    (SELECT COUNT(*) FROM contact WHERE statut = 'Nouveau')             AS messages_nouveaux,
    (SELECT COUNT(*) FROM client)                                       AS nb_clients,
    (SELECT IFNULL(SUM(prix_vente),0) FROM vente
        WHERE YEAR(date_vente)=YEAR(CURDATE()) AND MONTH(date_vente)=MONTH(CURDATE())) AS ca_mois,
    (SELECT IFNULL(SUM(commission),0) FROM vente
        WHERE YEAR(date_vente)=YEAR(CURDATE()) AND MONTH(date_vente)=MONTH(CURDATE())) AS commissions_mois;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
--  DONNÉES D'EXEMPLE (à remplacer par les vraies données du concessionnaire)
--  Comptes : ATLAS (ou admin) / vendeur1 / vendeur2   |   mot de passe initial : Supercar@2026
-- ---------------------------------------------------------------------
INSERT IGNORE INTO login_admin (nom_utilisateur, nom_complet, mot_de_passe, role) VALUES
('vendeur1', 'Vendeur Un',   '$2b$12$mO3OQ/1KdQrzGj36GSi10OVLdOkgCTlMVD5Qcj8O8ncrCY4iXwDsu', 'vendeur'),
('vendeur2', 'Vendeur Deux', '$2b$12$mO3OQ/1KdQrzGj36GSi10OVLdOkgCTlMVD5Qcj8O8ncrCY4iXwDsu', 'vendeur');
-- Installation neuve uniquement (aucun admin existant) : crée le compte « admin »
INSERT INTO login_admin (nom_utilisateur, nom_complet, mot_de_passe, role)
SELECT 'admin', 'Administrateur SuperCar', '$2b$12$mO3OQ/1KdQrzGj36GSi10OVLdOkgCTlMVD5Qcj8O8ncrCY4iXwDsu', 'admin' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM login_admin WHERE role = 'admin');

INSERT INTO entrepot (nom, ville) VALUES
('Entrepôt Nord','Nord'),('Entrepôt Sud','Sud'),('Entrepôt Est','Est'),('Entrepôt Ouest','Ouest');

INSERT INTO marque (nom, pays) VALUES
('BMW','Allemagne'),('Audi','Allemagne'),('Mercedes-Benz','Allemagne'),('Peugeot','France'),('Toyota','Japon');

INSERT INTO voiture (id_marque,id_entrepot,modele,annee,prix,kilometrage,carburant,transmission,puissance_ch,couleur,etat,pays_origine,description,image,en_vedette) VALUES
(1,1,'M3 Competition',2023,98000,0,'Essence','Automatique',510,'Noir saphir','Neuve','Allemagne','Berline sportive à six cylindres en ligne, châssis affûté et finition intérieure soignée.','assets/img/cars/bmw-m3.jpg',1),
(1,2,'i8 Coupé',2018,89000,32000,'Hybride','Automatique',374,'Gris métal','Reconditionnée','Allemagne','Supercar hybride rechargeable aux portes papillon, silhouette inimitable.','assets/img/cars/bmw-i8.jpg',1),
(1,3,'X5 xDrive30d',2022,72000,18000,'Diesel','Automatique',298,'Bleu nuit','Reconditionnée','Allemagne','SUV premium spacieux, confort routier et transmission intégrale.','assets/img/cars/bmw-x5.jpg',0),
(1,4,'Série 2 Coupé',2018,29500,54000,'Essence','Manuelle',184,'Blanc alpin','Reconditionnée','Allemagne','Coupé compact et dynamique, propulsion et comportement routier vif.','assets/img/cars/bmw-serie-2.jpg',0),
(2,1,'A3 Sportback',2022,31000,21000,'Essence','Automatique',150,'Rouge Tango','Reconditionnée','Allemagne','Compacte premium bien équipée, idéale en ville comme sur route.','assets/img/cars/audi-a3.jpg',0),
(2,2,'A4 Avant',2017,23500,78000,'Diesel','Automatique',190,'Gris Daytona','Reconditionnée','Allemagne','Break élégant et économique, grand coffre et finition irréprochable.','assets/img/cars/audi-a4.jpg',0),
(2,3,'A6 Avant',2019,41000,49000,'Diesel','Automatique',231,'Noir Mythos','Reconditionnée','Allemagne','Routière haut de gamme, silence de roulement et technologie embarquée.','assets/img/cars/audi-a6.jpg',0),
(2,4,'R8 V10',2024,215000,0,'Essence','Automatique',620,'Gris Nardo','Neuve','Allemagne','Moteur V10 atmosphérique à position centrale arrière, transmission quattro.','assets/img/cars/audi-r8.jpg',1),
(2,1,'e-tron GT',2023,142000,0,'Électrique','Automatique',476,'Gris Daytona','Neuve','Allemagne','Grand tourisme 100 % électrique, recharge rapide et performances remarquables.','assets/img/cars/audi-etron-gt.jpg',1),
(3,2,'Classe A 200',2022,33500,15000,'Essence','Automatique',163,'Noir obsidienne','Reconditionnée','Allemagne','Compacte moderne, habitacle numérique et excellent niveau de confort.','assets/img/cars/mercedes-classe-a.jpg',0),
(3,3,'300 SL Papillon',1955,1250000,41000,'Essence','Manuelle',215,'Argent','Reconditionnée','Allemagne','Pièce de collection mythique aux portes papillon, restaurée dans les règles de l''art.','assets/img/cars/mercedes-300sl.jpg',1),
(3,4,'GLB 220 d',2021,46000,29000,'Diesel','Automatique',190,'Gris montagne','Reconditionnée','Allemagne','SUV compact sept places, polyvalent et très bien équipé.','assets/img/cars/mercedes-glb.jpg',0),
(3,1,'AMG C 63 Coupé',2020,89500,36000,'Essence','Automatique',476,'Noir','Reconditionnée','Allemagne','V8 biturbo signé AMG, sonorité et caractère à la hauteur de sa réputation.','assets/img/cars/mercedes-amg-c63.jpg',1),
(4,2,'308',2021,21500,38000,'Essence','Automatique',130,'Rouge Elixir','Reconditionnée','France','Compacte au design affirmé, i-Cockpit et consommations maîtrisées.','assets/img/cars/peugeot-308.jpg',0),
(4,3,'E-3008',2024,48500,0,'Électrique','Automatique',210,'Gris Selenium','Neuve','France','SUV coupé 100 % électrique, grande autonomie et planche de bord immersive.','assets/img/cars/peugeot-e3008.jpg',0),
(4,4,'E-5008',2024,54000,0,'Électrique','Automatique',210,'Gris Artense','Neuve','France','SUV électrique sept places, modularité et confort pour toute la famille.','assets/img/cars/peugeot-e5008.jpg',0),
(5,1,'RAV4 Hybride',2021,38500,26000,'Hybride','Automatique',222,'Rouge Ruby','Reconditionnée','Japon','SUV hybride fiable et sobre, transmission intégrale électrique.','assets/img/cars/toyota-rav4.jpg',0);

INSERT INTO contenu_accueil (id, titre_principal, section_titre, section_description, section_mission) VALUES
(1, 'Achetez votre voiture <span>chez nous !</span>', 'À propos de SuperCar',
 'Depuis sa création en 2009, SuperCar est devenue la référence dans la vente de voitures neuves et reconditionnées. Nous proposons une gamme prestigieuse venant du monde entier.',
 'Notre mission : offrir des véhicules d''exception, adaptés aux besoins de nos clients, tout en garantissant une expérience premium.');

INSERT INTO service (type, libelle, description, icone, date_evenement) VALUES
('Service','Essai à notre siège','Chaque modèle dispose d''une voiture d''essai au siège social. Choisissez votre créneau en ligne, nous vous accueillons sur rendez-vous.','key',NULL),
('Service','Livraison à domicile','Une fois votre choix validé, un véhicule identique issu de l''un de nos entrepôts vous est livré directement chez vous.','truck',NULL),
('Service','Conseil personnalisé','Nos conseillers vous accompagnent dans le choix du modèle, de la motorisation et du financement qui vous correspondent.','compass',NULL),
('Service','Reprise et reconditionnement','Nos véhicules reconditionnés sont contrôlés avant mise en vente afin de garantir un achat en toute confiance.','shield',NULL),
('Événement','Journée portes ouvertes','Découvrez en avant-première les nouveautés de la gamme et rencontrez nos conseillers au siège social.','calendar','2026-03-14');
