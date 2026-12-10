# SUPERCAR-WEB — Mise au point complète (état des lieux → v2)

## 1. Ce qui a été trouvé dans l'existant

### Sécurité (critique)
| Constat | Où | Correction v2 |
|---|---|---|
| Identifiants réels de la base AlwaysData écrits en clair dans le code | `Admin/bdconnect.php` et 6 autres fichiers | `config.local.php` hors dépôt. **Changez ce mot de passe dès maintenant** (il figure dans l'archive transmise). |
| Le back-office n'est protégé par aucune session : `dashboard.html`, `voituresupp.php`, `supprimer_service.php`… s'ouvrent sans connexion | tout `Admin/` | Garde `admin_guard()` sur chaque page, rôles admin / vendeur |
| Injection SQL (identifiant saisi directement dans la requête) | `login.php`, `connexion.php`, `inscription.php`, `demandeessai.php`, `Approuver.php`, `Refuser.php` | Requêtes préparées PDO partout |
| Mots de passe stockés en clair | tables `login_admin`, `inscription` | `password_hash` (bcrypt) |
| Suppressions par simple lien GET | admin | POST + jeton CSRF + confirmation |
| Après connexion client, redirection vers `index2.html` accessible à tous | `connexion.php` | vraie session, `session_regenerate_id` |
| Envoi de fichier sans contrôle | `ajouter_service.php` | type MIME réel, 4 Mo max, nom aléatoire, `.htaccess` anti-exécution |
| Message « Connexion réussie à MySQL » affiché | `bdconnect.php` | aucun détail technique exposé |
| Pas de limite de tentatives de connexion | login | 5 essais / 10 min |

### Conformité au cahier des charges
| Exigence | Avant | Après |
|---|---|---|
| Framework CSS (Bootstrap…) | Non : CSS maison dupliqué (~15 Ko par page) | Bootstrap 5.3 + une seule feuille de style |
| Galerie avec **pagination dynamique** | Absente | `voitures.php` : filtres, tri, pagination |
| **Procédure stockée** et **trigger** (exigence SP1) | Absents | 3 procédures + 3 déclencheurs (`sql/supercar.sql`) |
| Marques dynamiques | Simple regroupement | Table `marque` + gestion admin |
| Demande d'essai liée à une voiture | 3 modèles codés en dur, images Unsplash | liste issue de la base, créneaux, anti-doublon |
| Commission de 2 % par vente | Non gérée | Table `vente`, calcul automatique par trigger |
| 4 entrepôts | Non gérés | Table `entrepot`, affectation par voiture |
| Contrôle des formulaires | Partiel | HTML5 + JS + validation serveur |
| Outil d'administration intuitif | Pages isolées sans lien commun | Menu latéral, listes déroulantes, contrôles |
| Documentation d'administration | Absente | `README.md` (à compléter en guide PDF pour la formation) |

### Qualité du code
Pages dupliquées (`index2`, `service2`, `voiture2`, `savoir2`, `contact2`) à maintenir en double ; colonnes avec accents (`modèle`, `libellé`) ; lien vers `accueil.html` inexistant ; deux connexions BDD différentes ; images distantes.

## 2. Nouveau design
Refonte « Ivoire & Or » : fond ivoire, noir graphite, accent or ; titres en Cormorant Garamond, texte Inter ; boutons à angles droits en capitales espacées ; suppression des dégradés rouges, effets de lueur, boutons « pilule », animations de dérive et **emojis** (remplacés par des icônes au trait fin). Images optimisées (3,2 Mo au total, au lieu de ~4,5 Mo).

## 3. Fonctionnalités ajoutées
**Public** : filtres + tri + recherche · pagination · recherche instantanée (Ajax) · fiche technique complète · simulateur de financement · comparateur (3 véhicules) · favoris · créneaux d'essai en temps réel, fermés le dimanche · espace client (historique, annulation) · FAQ · lettre d'information · protections anti-spam.
**Back-office** : tableau de bord (indicateurs, prochains essais, stock par marque) · CRUD voitures avec photo · marques · services **et** événements · essais (approuver / refuser / effectué, filtres, export CSV) · ventes & commissions par vendeur et par mois · messages (nouveau / lu / traité) · clients · rôles.

## 4. Limites à connaître
- Le code **n'a pas pu être exécuté** ici (pas de PHP/MySQL dans mon environnement) : seule une vérification statique des délimiteurs a été faite. Faites un test complet en local avant mise en ligne.
- La structure de votre base actuelle ne m'a pas été fournie : le schéma est **nouveau**. Les données d'exemple (modèles, prix, puissances) sont indicatives ; les anciennes données sont à migrer (`modèle`→`modele`, `libellé`→`libelle`).
- Coordonnées du site (`config.php`) à renseigner ; prix en € comme l'existant (`DEVISE`).
- Bootstrap et polices sont chargés par CDN : internet requis, y compris en local.
- Idées pour la suite : plusieurs photos par véhicule, e-mails de confirmation (SMTP), gestion de stock par entrepôt, version anglaise, journal d'activité admin.
