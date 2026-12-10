<?php
$base = $base ?? '';
$titre = isset($titre) ? $titre . ' — ' . SITE_NOM : SITE_NOM . ' — Automobiles d\'exception';
$actif = $actif ?? '';
$client = client_courant();
$nav = ['index.php'=>['Accueil','accueil'],'voitures.php'=>['Collection','voitures'],'essai.php'=>['Demande d\'essai','essai'],
        'services.php'=>['Services & événements','services'],'contact.php'=>['Contact','contact']];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?></title>
<meta name="description" content="<?= e($desc ?? 'SuperCar, concessionnaire de voitures neuves et reconditionnées de prestige depuis 2009.') ?>">
<meta name="theme-color" content="#111318">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<a class="visually-hidden-focusable" href="#contenu">Aller au contenu</a>
<header class="site-header" id="siteHeader">
  <nav class="navbar navbar-expand-lg navbar-dark container-xl">
    <a class="brand" href="<?= asset('index.php') ?>">SUPER<span>CAR</span></a>
    <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav mx-auto">
        <?php foreach ($nav as $f => [$l, $k]): ?>
          <li class="nav-item"><a class="nav-link<?= $actif === $k ? ' active' : '' ?>" href="<?= asset($f) ?>"><?= e($l) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <button class="icon-btn" id="searchToggle" aria-label="Rechercher un véhicule"><?= icon('search', 20) ?></button>
        <a class="icon-btn position-relative" href="<?= asset('comparer.php') ?>" aria-label="Comparateur"><?= icon('compare', 20) ?><span class="badge-count" id="cmpCount" hidden>0</span></a>
        <?php if ($client): ?>
          <a class="btn btn-outline-gold btn-sm" href="<?= asset('mon-compte.php') ?>"><?= icon('user', 16) ?> <?= e(explode(' ', $client['nom'])[0]) ?></a>
        <?php else: ?>
          <a class="btn btn-outline-gold btn-sm" href="<?= asset('connexion.php') ?>">Espace client</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>
  <div class="quick-search" id="quickSearch" hidden>
    <div class="container-xl position-relative">
      <input type="search" id="qsInput" placeholder="Marque, modèle, carburant…" autocomplete="off" aria-label="Recherche rapide">
      <div id="qsResults" class="qs-results"></div>
    </div>
  </div>
</header>
<main id="contenu">
<?php if (!empty($_SESSION['flash'])): ?><div class="container-xl" style="position:absolute;left:0;right:0;top:5.6rem;z-index:1040"><?= flash_show() ?></div><?php endif; ?>
