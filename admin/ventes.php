<?php
$titre = 'Ventes & commissions'; $page = 'ventes';
require __DIR__ . '/_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $vendeur = $user['role'] === 'admin' ? (int)$_POST['vendeur'] : $user['id'];   // un vendeur ne peut enregistrer que ses propres ventes
    $prix = (float)$_POST['prix']; $client = trim($_POST['client'] ?? '');
    try {
        if ($client === '' || $prix <= 0) throw new RuntimeException('Client et prix de vente requis.');
        // Procédure stockée : verrouille la voiture, insère la vente ; les triggers calculent la commission et passent la voiture à « Vendue »
        db()->prepare('CALL sp_enregistrer_vente(?, ?, ?, ?)')->execute([(int)$_POST['voiture'], $vendeur, $client, $prix]);
        flash('success', 'Vente enregistrée, commission calculée automatiquement.');
    } catch (RuntimeException $e) { flash('danger', $e->getMessage()); }
    catch (PDOException $e) { flash('danger', str_contains($e->getMessage(), '45000') ? preg_replace('/^.*: \d+ /', '', $e->getMessage()) : 'Enregistrement impossible.'); }
    redirect('ventes.php');
}
$annee = (int)($_GET['annee'] ?? date('Y')); $mois = min(12, max(1, (int)($_GET['mois'] ?? date('n'))));
$q = db()->prepare('CALL sp_commissions_mois(?, ?)'); $q->execute([$annee, $mois]); $comm = $q->fetchAll(); $q->closeCursor();
$where = $user['role'] === 'admin' ? '' : ' WHERE vt.id_vendeur = ' . (int)$user['id'];
$ventes = db()->query("SELECT vt.*, m.nom marque, v.modele, u.nom_complet FROM vente vt JOIN voiture v ON v.id_voiture = vt.id_voiture JOIN marque m ON m.id_marque = v.id_marque JOIN login_admin u ON u.id_utilisateur = vt.id_vendeur$where ORDER BY vt.date_vente DESC, vt.id_vente DESC LIMIT 50")->fetchAll();
$dispo = db()->query("SELECT v.id_voiture, v.prix, v.modele, m.nom marque FROM voiture v JOIN marque m ON m.id_marque = v.id_marque WHERE v.statut <> 'Vendue' ORDER BY m.nom, v.modele")->fetchAll();
$vendeurs = db()->query("SELECT id_utilisateur, nom_complet FROM login_admin WHERE role = 'vendeur' AND actif = 1")->fetchAll();
$noms = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
?>
<div class="row g-4">
<div class="col-xl-8">
  <div class="card-a mb-4"><div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><h2 class="mb-0">Commissions — <?= $noms[$mois] . ' ' . $annee ?></h2>
    <form class="d-flex gap-2" method="get"><select class="form-select form-select-sm" name="mois"><?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= $i === $mois ? 'selected' : '' ?>><?= $noms[$i] ?></option><?php endfor; ?></select>
    <input class="form-control form-control-sm" style="width:90px" type="number" name="annee" value="<?= $annee ?>"><button class="btn btn-line btn-sm">OK</button></form></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Vendeur</th><th>Taux</th><th>Ventes</th><th>Chiffre d'affaires</th><th>Commission</th></tr></thead><tbody>
    <?php foreach ($comm as $c): if ($user['role'] !== 'admin' && (int)$c['id_utilisateur'] !== $user['id']) continue; ?><tr><td><?= e($c['nom_complet']) ?></td><td><?= e($c['taux_commission']) ?> %</td><td><?= $c['nb_ventes'] ?></td><td><?= money($c['chiffre_affaires']) ?></td><td><strong><?= money($c['total_commission']) ?></strong></td></tr><?php endforeach; ?></tbody></table></div></div>
  <div class="card-a p-0"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Date</th><th>Véhicule</th><th>Client</th><th>Vendeur</th><th>Prix</th><th>Commission</th></tr></thead><tbody>
  <?php if (!$ventes): ?><tr><td colspan="6" class="text-muted p-4">Aucune vente enregistrée.</td></tr><?php endif; ?>
  <?php foreach ($ventes as $v): ?><tr><td><?= date('d/m/Y', strtotime($v['date_vente'])) ?></td><td><?= e($v['marque'] . ' ' . $v['modele']) ?></td><td><?= e($v['nom_client']) ?></td><td><?= e($v['nom_complet']) ?></td><td><?= money($v['prix_vente']) ?></td><td><?= money($v['commission']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
</div>
<div class="col-xl-4"><form method="post" class="card-a"><?= csrf_field() ?><h2>Enregistrer une vente</h2>
  <div class="mb-3"><label class="form-label">Véhicule</label><select class="form-select" name="voiture" id="vv" required><option value="">—</option>
    <?php foreach ($dispo as $d): ?><option value="<?= $d['id_voiture'] ?>" data-prix="<?= (float)$d['prix'] ?>"><?= e($d['marque'] . ' ' . $d['modele']) ?></option><?php endforeach; ?></select></div>
  <div class="mb-3"><label class="form-label">Client</label><input class="form-control" name="client" required maxlength="100"></div>
  <div class="mb-3"><label class="form-label">Prix de vente (<?= DEVISE ?>)</label><input class="form-control" type="number" step="0.01" min="1" name="prix" id="vp" required></div>
  <?php if ($user['role'] === 'admin'): ?><div class="mb-3"><label class="form-label">Vendeur</label><select class="form-select" name="vendeur"><?php foreach ($vendeurs as $u): ?><option value="<?= $u['id_utilisateur'] ?>"><?= e($u['nom_complet']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
  <p class="small text-muted">La commission (2 % par défaut) est calculée automatiquement par la base de données.</p>
  <button class="btn btn-gold">Valider la vente</button></form></div></div>
<script>document.getElementById('vv').addEventListener('change',e=>{const o=e.target.selectedOptions[0];document.getElementById('vp').value=o&&o.dataset.prix?o.dataset.prix:'';});</script>
<?php require __DIR__ . '/_footer.php'; ?>
