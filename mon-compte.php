<?php
require __DIR__ . '/config.php';
$titre = 'Mon compte'; $actif = '';
$client = client_courant(); if (!$client) redirect('connexion.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annuler'])) {
    csrf_check();
    db()->prepare("UPDATE essai SET statut = 'Annulée' WHERE id_essai = ? AND id_client = ? AND statut IN ('En attente','Approuvée')")->execute([(int)$_POST['annuler'], $client['id_client']]);
    flash('success', 'Votre demande a été annulée.'); redirect('mon-compte.php');
}
$s = db()->prepare("SELECT e.*, m.nom marque, v.modele FROM essai e JOIN voiture v ON v.id_voiture = e.id_voiture JOIN marque m ON m.id_marque = v.id_marque WHERE e.id_client = ? ORDER BY e.date_essai DESC, e.heure_essai DESC");
$s->execute([$client['id_client']]); $essais = $s->fetchAll();
$couleur = ['En attente' => 'secondary', 'Approuvée' => 'success', 'Refusée' => 'danger', 'Effectuée' => 'dark', 'Annulée' => 'light text-dark border'];
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container-xl"><span class="eyebrow" style="color:var(--gold-2)">Espace client</span><h1>Bonjour, <?= e(explode(' ', $client['nom'])[0]) ?></h1></div></section>
<section class="block pt-5"><div class="container-xl"><div class="row g-5">
  <div class="col-lg-8">
    <div class="d-flex justify-content-between align-items-center mb-3"><h3 class="mb-0">Mes demandes d'essai</h3><a class="btn btn-gold btn-sm" href="essai.php">Nouvelle demande</a></div>
    <?php if (!$essais): ?><div class="panel text-muted">Vous n'avez pas encore de demande d'essai.</div><?php else: ?>
    <div class="table-responsive panel p-0"><table class="table align-middle mb-0">
      <thead><tr><th>Véhicule</th><th>Date</th><th>Statut</th><th></th></tr></thead><tbody>
      <?php foreach ($essais as $x): ?><tr>
        <td><?= e($x['marque'] . ' ' . $x['modele']) ?></td>
        <td><?= date('d/m/Y', strtotime($x['date_essai'])) ?> à <?= substr($x['heure_essai'], 0, 5) ?></td>
        <td><span class="badge text-bg-<?= $couleur[$x['statut']] ?>"><?= e($x['statut']) ?></span></td>
        <td class="text-end"><?php if (in_array($x['statut'], ['En attente','Approuvée'])): ?>
          <form method="post" onsubmit="return confirm('Annuler cette demande ?')"><?= csrf_field() ?><button class="btn btn-line btn-sm" name="annuler" value="<?= $x['id_essai'] ?>">Annuler</button></form><?php endif; ?></td>
      </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
  <div class="col-lg-4"><div class="panel"><h3>Mes informations</h3><div class="rule"></div>
    <p class="mb-1"><?= e($client['nom']) ?></p><p class="mb-1 text-muted"><?= e($client['email']) ?></p><p class="text-muted"><?= e($client['telephone'] ?: 'Téléphone non renseigné') ?></p>
    <a class="btn btn-line btn-sm" href="deconnexion.php">Se déconnecter</a></div></div>
</div></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
