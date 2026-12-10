<?php
ob_start();   // permet les redirections après l'affichage du gabarit
require_once __DIR__ . '/../config.php';
$base = '../';
$user = admin_guard();
$page = $page ?? '';
$menu = [['index.php','Tableau de bord','gauge','dash',null],['accueil.php','Page d\'accueil','search','accueil','admin'],['voitures.php','Voitures','key','voitures','admin'],['marques.php','Marques','shield','marques','admin'],
  ['services.php','Services & événements','calendar','services','admin'],['essais.php','Demandes d\'essai','compass','essais',null],
  ['ventes.php','Ventes & commissions','bolt','ventes',null],['messages.php','Messages','phone','messages',null],['clients.php','Clients','user','clients','admin'],['equipe.php','Équipe','user','equipe','admin']];
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($titre ?? 'Administration') ?> — SuperCar Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"><link href="../assets/css/admin.css" rel="stylesheet">
</head><body class="adm">
<button class="adm-burger" onclick="document.querySelector('.adm-side').classList.toggle('open')" aria-label="Menu">&#9776;</button>
<aside class="adm-side">
  <a class="brand" href="index.php">SUPER<span>CAR</span></a>
  <small>Gestion</small>
  <?php foreach ($menu as [$f, $l, $i, $k, $r]): if ($r && $user['role'] !== $r) continue; ?>
    <a class="it<?= $page === $k ? ' on' : '' ?>" href="<?= $f ?>"><?= icon($i, 18) ?> <?= e($l) ?></a>
  <?php endforeach; ?>
  <small>Site</small><a class="it" href="../index.php" target="_blank" rel="noopener"><?= icon('search', 18) ?> Voir le site</a>
  <div class="me"><?= e($user['nom']) ?><br><span style="font-size:.72rem;text-transform:uppercase;letter-spacing:.14em;color:var(--gold-2)"><?= e($user['role']) ?></span><br>
    <a href="logout.php" class="text-muted-2">Se déconnecter</a></div>
</aside>
<div class="adm-main">
<div class="adm-top"><h1><?= e($titre ?? '') ?></h1><!--ACTIONS--></div>
<?= flash_show() ?>
