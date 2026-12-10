<?php
require __DIR__ . '/config.php'; require __DIR__ . '/inc/carte.php';
$titre = 'Comparateur'; $actif = '';
$ids = array_values(array_slice(array_unique(array_filter(array_map('intval', explode(',', $_GET['ids'] ?? '')))), 0, 3));
$vs = [];
if ($ids) { $in = implode(',', array_fill(0, count($ids), '?')); $s = db()->prepare(SQL_VOITURE . " WHERE v.id_voiture IN ($in)"); $s->execute($ids); $vs = $s->fetchAll(); }
$lignes = ['Prix' => fn($v) => money($v['prix']), 'Année' => fn($v) => $v['annee'], 'Kilométrage' => fn($v) => $v['kilometrage'] ? number_format($v['kilometrage'], 0, ',', ' ') . ' km' : 'Neuf',
  'Carburant' => fn($v) => $v['carburant'], 'Boîte' => fn($v) => $v['transmission'], 'Puissance' => fn($v) => $v['puissance_ch'] ? $v['puissance_ch'] . ' ch' : '—',
  'Couleur' => fn($v) => $v['couleur'] ?: '—', 'État' => fn($v) => $v['etat'], 'Origine' => fn($v) => $v['pays_origine'] ?: '—'];
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container-xl"><span class="eyebrow" style="color:var(--gold-2)">Aide au choix</span><h1>Comparateur</h1></div></section>
<section class="block pt-5"><div class="container-xl">
<?php if (!$vs): ?>
  <div class="panel text-center py-5"><h3>Aucun véhicule sélectionné</h3><p class="text-muted">Utilisez le bouton de comparaison sur les fiches ou dans la collection (3 véhicules maximum).</p><a class="btn btn-gold" href="voitures.php">Voir la collection</a></div>
<?php else: ?>
  <div class="table-responsive"><table class="table align-middle" style="min-width:640px">
    <thead><tr><th></th><?php foreach ($vs as $v): ?><th style="width:<?= floor(80 / count($vs)) ?>%"><a href="voiture.php?id=<?= $v['id_voiture'] ?>"><img class="img-fluid mb-2" src="<?= e(img_voiture($v['image'])) ?>" alt=""></a>
      <div class="serif fs-4"><?= e($v['marque'] . ' ' . $v['modele']) ?></div></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($lignes as $l => $fn): ?><tr><th scope="row" class="text-muted fw-normal"><?= $l ?></th><?php foreach ($vs as $v): ?><td><?= e($fn($v)) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
  </table></div>
  <button class="btn btn-line btn-sm mt-3" onclick="localStorage.removeItem('sc_cmp');location.href='comparer.php'">Vider le comparateur</button>
<?php endif; ?>
</div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
