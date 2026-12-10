-- =====================================================================
--  RÉPARATION / MISE EN CONFORMITÉ de la base SuperCar existante
--  À exécuter UNE fois dans phpMyAdmin > onglet SQL (sauvegardez avant : Exporter).
--  Ne supprime AUCUNE donnée utile : voir les commentaires de chaque étape.
-- =====================================================================
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';

-- 1) Tables manquantes (nécessaires aux essais, ventes et commissions)
CREATE TABLE IF NOT EXISTS journal_essai (
  id_journal INT AUTO_INCREMENT PRIMARY KEY,
  id_essai INT NOT NULL,
  ancien_statut VARCHAR(20), nouveau_statut VARCHAR(20),
  date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS vente (
  id_vente   INT AUTO_INCREMENT PRIMARY KEY,
  id_voiture INT NOT NULL UNIQUE,
  id_vendeur INT NOT NULL,
  nom_client VARCHAR(100) NOT NULL,
  prix_vente DECIMAL(10,2) NOT NULL,
  commission DECIMAL(10,2) NOT NULL DEFAULT 0,
  date_vente DATE NOT NULL,
  CONSTRAINT fk_vt_voiture FOREIGN KEY (id_voiture) REFERENCES voiture(id_voiture),
  CONSTRAINT fk_vt_vendeur FOREIGN KEY (id_vendeur) REFERENCES login_admin(id_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS newsletter (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 2) Table en double `utilisateur` : on garde les vendeurs de démonstration dans `login_admin`, puis on la supprime
INSERT IGNORE INTO login_admin (nom_utilisateur, nom_complet, mot_de_passe, role, taux_commission, actif)
SELECT nom_utilisateur, nom_complet, mot_de_passe, role, taux_commission, actif FROM utilisateur WHERE role = 'vendeur';
DROP TABLE IF EXISTS utilisateur;

-- 3) Clients de l'ancien système (`inscription`, mots de passe en clair) -> `client`
--    Le mot de passe devient une empreinte SHA-256, convertie en bcrypt à la 1re connexion du client.
--    (les e-mails en double, ex. kenny@gmail.com, ne sont importés qu'une fois ; la table `inscription` est conservée)
INSERT IGNORE INTO client (nom, email, mot_de_passe)
SELECT nom, email, CONCAT('sha256:', SHA2(`password`, 256)) FROM inscription;
-- Facultatif, une fois la migration vérifiée : effacer les mots de passe en clair de l'ancienne table
-- UPDATE inscription SET `password` = '';

DELIMITER $$

-- 4) Déclencheurs de vente (calcul de la commission + passage en « Vendue »), basés sur `login_admin`
DROP TRIGGER IF EXISTS trg_vente_commission$$
CREATE TRIGGER trg_vente_commission BEFORE INSERT ON vente
FOR EACH ROW
BEGIN
  DECLARE v_taux DECIMAL(4,2);
  SELECT taux_commission INTO v_taux FROM login_admin WHERE id_utilisateur = NEW.id_vendeur;
  SET NEW.commission = ROUND(NEW.prix_vente * IFNULL(v_taux, 2) / 100, 2);
END$$

DROP TRIGGER IF EXISTS trg_vente_statut$$
CREATE TRIGGER trg_vente_statut AFTER INSERT ON vente
FOR EACH ROW
BEGIN
  UPDATE voiture SET statut = 'Vendue' WHERE id_voiture = NEW.id_voiture;
END$$

-- 5) Procédure des commissions : elle pointait vers l'ancienne table `utilisateur`
DROP PROCEDURE IF EXISTS sp_commissions_mois$$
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

-- 6) Vos procédures existantes, adaptées à la nouvelle structure (elles utilisaient essai.id, contact 'non lu', etc.)
DROP PROCEDURE IF EXISTS approuver_essai$$
CREATE PROCEDURE approuver_essai (IN p_id INT)
BEGIN
  UPDATE essai SET statut = 'Approuvée' WHERE id_essai = p_id;
  SELECT CONCAT('Demande #', p_id, ' approuvée.') AS message;
END$$

DROP PROCEDURE IF EXISTS refuser_essai$$
CREATE PROCEDURE refuser_essai (IN p_id INT)
BEGIN
  UPDATE essai SET statut = 'Refusée' WHERE id_essai = p_id;
  SELECT CONCAT('Demande #', p_id, ' refusée.') AS message;
END$$

DROP PROCEDURE IF EXISTS dashboard_admin$$
CREATE PROCEDURE dashboard_admin ()
BEGIN
  SELECT
    (SELECT COUNT(*) FROM voiture)                         AS nb_voitures,
    (SELECT COUNT(*) FROM client)                          AS nb_clients,
    (SELECT COUNT(*) FROM essai WHERE statut='En attente') AS essais_en_attente,
    (SELECT COUNT(*) FROM contact WHERE statut='Nouveau')  AS messages_non_lus,
    (SELECT COUNT(*) FROM service)                         AS nb_services;
END$$

DROP PROCEDURE IF EXISTS essais_par_marque$$
CREATE PROCEDURE essais_par_marque ()
BEGIN
  SELECT m.nom AS marque, COUNT(*) AS nb_demandes, SUM(e.statut = 'Approuvée') AS approuvees
  FROM essai e
  JOIN voiture v ON v.id_voiture = e.id_voiture
  JOIN marque m  ON m.id_marque  = v.id_marque
  GROUP BY m.nom
  ORDER BY nb_demandes DESC;
END$$

DROP PROCEDURE IF EXISTS liste_clients$$
CREATE PROCEDURE liste_clients ()
BEGIN
  SELECT id_client AS idclient, nom, email FROM client ORDER BY nom ASC;
END$$

DROP PROCEDURE IF EXISTS marquer_tous_lus$$
CREATE PROCEDURE marquer_tous_lus ()
BEGIN
  UPDATE contact SET statut = 'Lu' WHERE statut = 'Nouveau';
  SELECT ROW_COUNT() AS messages_mis_a_jour;
END$$

DROP PROCEDURE IF EXISTS nettoyer_essai$$
CREATE PROCEDURE nettoyer_essai ()
BEGIN
  DELETE FROM essai WHERE nom = '' OR email = '';
  SELECT ROW_COUNT() AS lignes_supprimees;
END$$

DROP PROCEDURE IF EXISTS stats_contact$$
CREATE PROCEDURE stats_contact ()
BEGIN
  SELECT COUNT(*) AS total_messages, SUM(statut = 'Nouveau') AS non_lus, SUM(statut = 'Lu') AS lus FROM contact;
END$$


-- 7) Anti-doublon de créneau directement dans la base (filet de sécurité en cas de réservations simultanées)
DROP TRIGGER IF EXISTS trg_essai_no_doublon$$
CREATE TRIGGER trg_essai_no_doublon BEFORE INSERT ON essai
FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM essai WHERE id_voiture = NEW.id_voiture AND date_essai = NEW.date_essai
             AND heure_essai = NEW.heure_essai AND statut IN ('En attente','Approuvée')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce créneau est déjà réservé pour cette voiture.';
  END IF;
END$$

-- 8) Journal d'activité (table log_activite déjà utilisée par vos déclencheurs `inscription`)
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
DELIMITER ;

-- 9) Contrôle : vous devez lire 3 sur 3 (tables) et 6 sur 6 (déclencheurs)
SELECT (SELECT COUNT(*) FROM client) AS clients, (SELECT COUNT(*) FROM inscription) AS anciens_comptes,
       (SELECT COUNT(*) FROM login_admin) AS comptes_admin,
       (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('vente','journal_essai','newsletter')) AS tables_creees_sur_3,
       (SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND trigger_name IN ('trg_essai_journal','trg_vente_commission','trg_vente_statut','trg_essai_no_doublon','trg_vente_log','trg_voiture_delete')) AS triggers_sur_6;
