# SUPERCAR-WEB v2

Site dynamique PHP 7.4+ (7.4 à 8.x) / MySQL / Bootstrap 5 — front office, back office, version mobile (responsive).

## Installation locale (XAMPP / WAMP)
1. Copier le dossier dans `htdocs` (ou `www`), par ex. `htdocs/supercar`.
2. phpMyAdmin → créer la base `supercar` → onglet **Importer** → `sql/supercar.sql` (**installation neuve uniquement** : il supprime puis recrée les tables).
   Base **déjà en place** : ne réimportez pas ce fichier. Sauvegardez (Exporter), puis exécutez `sql/03_reparation.sql` dans l'onglet SQL.
3. Copier `config.local.example.php` en `config.local.php` (exemple réglé pour **MAMP** : 127.0.0.1, port 8889, root/root ; XAMPP/WAMP : port 3306, mot de passe vide).
4. Ouvrir `http://localhost/supercar/` — administration : `http://localhost/supercar/admin/`.

## Mise en ligne (AlwaysData)
Transférer tous les fichiers par FileZilla, importer `sql/supercar.sql` via phpMyAdmin, créer `config.local.php` **sur le serveur** avec les accès de la base AlwaysData.
Vérifier que `uploads/` est accessible en écriture.

## Comptes de démonstration (mot de passe : `Supercar@2026`) — À CHANGER
| Identifiant | Rôle | Accès |
|---|---|---|
| ATLAS (ou admin) | admin | tout (mot de passe initial : Supercar@2026) |
| vendeur1, vendeur2 | vendeur | tableau de bord, essais, ventes (les siennes), messages |

## Structure
- `index.php, voitures.php, voiture.php, comparer.php, essai.php, services.php, contact.php` : site public
- `connexion.php, inscription.php, mon-compte.php` : espace client
- `api/` : recherche instantanée et créneaux d'essai (Ajax / JSON)
- `admin/` : back-office (voitures, marques, services & événements, essais, ventes & commissions, messages, clients)
- `inc/` : fonctions, en-tête, pied de page ; `assets/` : CSS, JS, images
- `sql/supercar.sql` : tables, 3 déclencheurs, 3 procédures stockées, données d'exemple

## Guide administrateur (extrait)
- **Ajouter une voiture** : Voitures → « Ajouter » → remplir la fiche, joindre la photo → Enregistrer. Le bouton « Vedette » la met en avant sur l'accueil.
- **Traiter un essai** : Demandes d'essai → Approuver / Refuser ; après le rendez-vous, « Effectué ».
- **Enregistrer une vente** : Ventes & commissions → choisir la voiture ; la commission de 2 % est calculée par la base et la voiture passe en « Vendue ».
