# Corrections de la version 2.1

## Bugs corrigés dans le code
- **Compatibilité PHP 7.4 (MAMP)** : `str_contains`, `str_starts_with` et le type `never` (PHP 8) provoquaient des erreurs fatales, notamment à l'ouverture de l'admin sans être connecté. Ajout de fonctions de repli.
- **Admin** : les boutons du titre (« Ajouter un véhicule », « Exporter en CSV ») ne s'affichaient jamais.
- **Essai** : la date du jour était acceptée alors qu'elle doit être au minimum demain.
- **Essai** : deux visiteurs pouvant réserver le même créneau en même temps → blocage aussi côté base (déclencheur) avec message clair.
- **Comparateur** : erreur SQL quand le même véhicule était sélectionné deux fois.
- **uploads/.htaccess** : la directive `php_flag` provoquait une erreur 500 sur les hébergements où PHP n'est pas un module Apache (AlwaysData).
- Anciennes images en URL (http…) correctement affichées ; page d'accueil pilotée par `contenu_accueil`.

## Ajouts
- Page **Équipe** (admin) : créer des vendeurs/admins, activer/désactiver, modifier le taux de commission, changer les mots de passe (dont le vôtre).
- Page **Page d'accueil** (admin) : édition de `contenu_accueil`.
- Base : tables `vente`, `journal_essai`, `newsletter` ; déclencheurs `trg_vente_commission`, `trg_vente_statut`, `trg_essai_no_doublon`, `trg_vente_log`, `trg_voiture_delete` ; procédures corrigées/adaptées.

## Mise à jour d'une installation existante
1. Remplacer les fichiers du projet (garder votre `config.local.php`).
2. phpMyAdmin > SQL : exécuter `sql/03_reparation.sql` (une seule fois ; le script est rejouable sans danger).
3. Vous connecter à l'admin (ATLAS / Supercar@2026) puis **Équipe > Mon mot de passe**.
