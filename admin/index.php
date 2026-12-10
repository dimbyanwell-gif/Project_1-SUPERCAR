<?php
$titre = 'Tableau de bord'; $page = 'dash';
require __DIR__ . '/_header.php';
$q = db()->query('CALL sp_stats_dashboard()'); $st = $q->fetch(); $q->closeCursor();   // closeCursor obligatoire après un CALL
$prochains = db()->query("SELECT e.*, m.nom marque, v.modele FROM essai e JOIN voiture v ON v.id_voiture = e.id_voiture JOIN marque m ON m.id_marque = v.id_marque
   WHERE e.statut IN ('En attente','Approuvée') AND e.date_essai >= CURDATE() ORDER BY e.date_essai, e.heure_essai LIMIT 8")->fetchAll();
$parMarque = db()->query("SELECT m.nom, COUNT(*) n FROM voiture v JOIN marque m ON m.id_marque = v.id_marque WHERE v.statut <> 'Vendue' GROUP BY m.nom ORDER BY n DESC")->fetchAll();
$max = max(1, ...array_column($parMarque ?: [['n' => 1]], 'n'));
$kpis = [['voitures_dispo','Voitures disponibles',false,'voitures.php'],['essais_attente','Essais à traiter',true,'essais.php?statut=En+attente'],['messages_nouveaux','Nouveaux messages',true,'messages.php'],
         ['nb_clients','Clients inscrits',false,'clients.php'],['ca_mois','Ventes du mois',false,'ventes.php'],['commissions_mois','Commissions du mois',false,'ventes.php']];
?>
<div class="row g-3 mb-4">
<?php foreach ($kpis as [$k, $l, $al, $href]): $val = in_array($k, ['ca_mois','commissions_mois']) ? money($st[$k]) : $st[$k]; ?>
  <div class="col-6 col-xl-2"><a href="<?= $href ?>" class="text-reset"><div class="kpi<?= $al && $st[$k] > 0 ? ' alert-k' : '' ?>"><div class="n"><?= e($val) ?></div><div class="l"><?= $l ?></div></div></a></div>
<?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-xl-7"><div class="card-a"><h2>Prochains essais</h2>
    <?php if (!$prochains): ?><p class="text-muted mb-0">Aucun essai à venir.</p><?php else: ?>
    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Date</th><th>Client</th><th>Véhicule</th><th>Statut</th></tr></thead><tbody>
    <?php foreach ($prochains as $x): ?><tr><td><?= date('d/m', strtotime($x['date_essai'])) ?> · <?= substr($x['heure_essai'], 0, 5) ?></td><td><?= e($x['nom']) ?></td><td><?= e($x['marque'] . ' ' . $x['modele']) ?></td>
      <td><span class="badge text-bg-<?= $x['statut'] === 'Approuvée' ? 'success' : 'secondary' ?>"><?= e($x['statut']) ?></span></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></div></div>
  <div class="col-xl-5"><div class="card-a"><h2>Stock par marque</h2>
    <?php foreach ($parMarque as $m): ?><div class="d-flex align-items-center gap-3 mb-2"><span style="width:120px" class="small"><?= e($m['nom']) ?></span>
      <div class="flex-fill"><div class="bar" style="width:<?= round($m['n'] / $max * 100) ?>%"></div></div><strong class="small"><?= $m['n'] ?></strong></div><?php endforeach; ?></div></div>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
