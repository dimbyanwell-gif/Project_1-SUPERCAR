<?php
require __DIR__ . '/config.php'; require __DIR__ . '/inc/carte.php';
$titre = 'Collection'; $actif = 'voitures';
$desc = 'Parcourez la collection SuperCar : voitures neuves et reconditionnées de prestige.';

/* ---- Filtres (tous passés en paramètres préparés) ---- */
$f = ['q' => trim($_GET['q'] ?? ''), 'marque' => $_GET['marque'] ?? '', 'carburant' => $_GET['carburant'] ?? '',
      'etat' => $_GET['etat'] ?? '', 'prix_max' => (int)($_GET['prix_max'] ?? 0), 'tri' => $_GET['tri'] ?? 'recent'];
$w = ["v.statut <> 'Vendue'"]; $p = [];
if ($f['q'] !== '') { $w[] = '(m.nom LIKE ? OR v.modele LIKE ?)'; $l = '%' . addcslashes($f['q'], '%_\\') . '%'; array_push($p, $l, $l); }
if ($f['marque'] !== '')    { $w[] = 'm.nom = ?'; $p[] = $f['marque']; }
if (in_array($f['carburant'], ['Essence','Diesel','Hybride','Électrique'], true)) { $w[] = 'v.carburant = ?'; $p[] = $f['carburant']; }
if (in_array($f['etat'], ['Neuve','Reconditionnée'], true)) { $w[] = 'v.etat = ?'; $p[] = $f['etat']; }
if ($f['prix_max'] > 0)     { $w[] = 'v.prix <= ?'; $p[] = $f['prix_max']; }
$ordre = ['recent' => 'v.created_at DESC, v.id_voiture DESC', 'prix_asc' => 'v.prix ASC', 'prix_desc' => 'v.prix DESC', 'annee' => 'v.annee DESC'][$f['tri']] ?? 'v.id_voiture DESC';
$where = ' WHERE ' . implode(' AND ', $w);

$c = db()->prepare('SELECT COUNT(*) FROM voiture v JOIN marque m ON m.id_marque = v.id_marque' . $where); $c->execute($p);
$total = (int)$c->fetchColumn();
$page = max(1, (int)($_GET['page'] ?? 1)); $page = min($page, max(1, (int)ceil($total / PAR_PAGE)));
$s = db()->prepare(SQL_VOITURE . $where . " ORDER BY $ordre LIMIT " . PAR_PAGE . ' OFFSET ' . (($page - 1) * PAR_PAGE));
$s->execute($p); $voitures = $s->fetchAll();
$marques = db()->query('SELECT nom FROM marque ORDER BY nom')->fetchAll(PDO::FETCH_COLUMN);
$params = array_filter($f, fn($v) => $v !== '' && $v !== 0 && $v !== 'recent');
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container-xl"><span class="eyebrow" style="color:var(--gold-2)">La collection</span>
  <h1>Nos véhicules</h1><p class="mb-0"><?= $total ?> véhicule<?= $total > 1 ? 's' : '' ?> disponible<?= $total > 1 ? 's' : '' ?></p></div></section>
<section class="block pt-5"><div class="container-xl"><div class="row g-4 g-xl-5">
  <aside class="col-lg-3">
    <form class="filters sticky-filters" method="get">
      <div class="mb-3"><label class="form-label" for="q">Recherche</label><input class="form-control" id="q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Marque ou modèle"></div>
      <div class="mb-3"><label class="form-label" for="m">Marque</label><select class="form-select" id="m" name="marque"><option value="">Toutes</option>
        <?php foreach ($marques as $m): ?><option <?= $f['marque'] === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label" for="c">Carburant</label><select class="form-select" id="c" name="carburant"><option value="">Tous</option>
        <?php foreach (['Essence','Diesel','Hybride','Électrique'] as $x): ?><option <?= $f['carburant'] === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label" for="e">État</label><select class="form-select" id="e" name="etat"><option value="">Tous</option>
        <?php foreach (['Neuve','Reconditionnée'] as $x): ?><option <?= $f['etat'] === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label" for="pm">Budget max (<?= DEVISE ?>)</label><input class="form-control" id="pm" type="number" min="0" step="1000" name="prix_max" value="<?= $f['prix_max'] ?: '' ?>"></div>
      <div class="mb-4"><label class="form-label" for="t">Trier par</label><select class="form-select" id="t" name="tri">
        <?php foreach (['recent'=>'Nouveautés','prix_asc'=>'Prix croissant','prix_desc'=>'Prix décroissant','annee'=>'Année'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['tri'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <button class="btn btn-dark-s w-100 mb-2">Appliquer</button>
      <a class="btn btn-line btn-sm w-100" href="voitures.php">Réinitialiser</a>
    </form>
  </aside>
  <div class="col-lg-9">
    <?php if (!$voitures): ?>
      <div class="panel text-center py-5"><h3>Aucun véhicule ne correspond</h3><p class="text-muted">Modifiez vos critères ou <a href="contact.php">contactez-nous</a> : nous pouvons rechercher le modèle pour vous.</p></div>
    <?php else: ?>
      <div class="row g-4"><?php foreach ($voitures as $v): ?><div class="col-md-6 col-xl-4"><?= carte_voiture($v) ?></div><?php endforeach; ?></div>
      <div class="mt-5"><?= pagination($total, $page, PAR_PAGE, $params) ?></div>
    <?php endif; ?>
  </div>
</div></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
