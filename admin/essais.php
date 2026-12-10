<?php
$titre = 'Demandes d\'essai'; $page = 'essais';
require __DIR__ . '/_header.php';
$statuts = ['En attente','Approuvée','Refusée','Effectuée','Annulée'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)$_POST['id']; $act = $_POST['action'] ?? '';
    if (in_array($act, $statuts, true)) {
        if ($act === 'Approuvée') {   // sécurité : on n'approuve pas un créneau déjà approuvé pour la même voiture
            $c = db()->prepare("SELECT COUNT(*) FROM essai a JOIN essai b ON b.id_voiture = a.id_voiture AND b.date_essai = a.date_essai AND b.heure_essai = a.heure_essai AND b.id_essai <> a.id_essai AND b.statut = 'Approuvée' WHERE a.id_essai = ?");
            $c->execute([$id]);
            if ($c->fetchColumn()) { flash('danger', 'Ce créneau est déjà approuvé pour ce véhicule.'); redirect('essais.php'); }
        }
        db()->prepare('UPDATE essai SET statut = ? WHERE id_essai = ?')->execute([$act, $id]); flash('success', 'Statut mis à jour : ' . $act . '.');
    } elseif ($act === 'delete' && $user['role'] === 'admin') { db()->prepare('DELETE FROM essai WHERE id_essai = ?')->execute([$id]); flash('success', 'Demande supprimée.'); }
    redirect('essais.php' . (isset($_POST['qs']) ? '?' . preg_replace('/[^\w=&%+.-]/', '', $_POST['qs']) : ''));
}
$st = in_array($_GET['statut'] ?? '', $statuts, true) ? $_GET['statut'] : '';
$sql = "SELECT e.*, m.nom marque, v.modele FROM essai e JOIN voiture v ON v.id_voiture = e.id_voiture JOIN marque m ON m.id_marque = v.id_marque" . ($st ? ' WHERE e.statut = ?' : '') . ' ORDER BY e.date_essai DESC, e.heure_essai DESC';
if (isset($_GET['export'])) {           // export CSV (compatible Excel)
    ob_end_clean();   // retire le gabarit HTML déjà mis en tampon
    $q = db()->prepare($sql); $q->execute($st ? [$st] : []);
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="essais_' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['Date','Heure','Nom','E-mail','Téléphone','Véhicule','Statut'], ';');
    foreach ($q->fetchAll() as $r) fputcsv($o, [$r['date_essai'], substr($r['heure_essai'], 0, 5), $r['nom'], $r['email'], $r['telephone'], $r['marque'] . ' ' . $r['modele'], $r['statut']], ';');
    exit;
}
$q = db()->prepare($sql . ' LIMIT 100'); $q->execute($st ? [$st] : []); $rows = $q->fetchAll();
$coul = ['En attente' => 'secondary', 'Approuvée' => 'success', 'Refusée' => 'danger', 'Effectuée' => 'dark', 'Annulée' => 'light text-dark border'];
$actions = '<a class="btn btn-line btn-sm" href="?export=1' . ($st ? '&statut=' . urlencode($st) : '') . '">Exporter en CSV</a>';
?>
<div class="mb-3 d-flex flex-wrap gap-2"><a class="btn btn-sm <?= !$st ? 'btn-dark-s' : 'btn-line' ?>" href="essais.php">Toutes</a>
<?php foreach ($statuts as $s): ?><a class="btn btn-sm <?= $st === $s ? 'btn-dark-s' : 'btn-line' ?>" href="?statut=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?></div>
<div class="card-a p-0"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>Rendez-vous</th><th>Client</th><th>Véhicule</th><th>Statut</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="5" class="text-muted p-4">Aucune demande.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr>
  <td class="text-nowrap"><?= date('d/m/Y', strtotime($r['date_essai'])) ?><br><small class="text-muted"><?= substr($r['heure_essai'], 0, 5) ?></small></td>
  <td><?= e($r['nom']) ?><br><small><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?= $r['telephone'] ? ' · <a href="tel:' . e($r['telephone']) . '">' . e($r['telephone']) . '</a>' : '' ?></small><?= $r['message'] ? '<br><small class="text-muted">' . e($r['message']) . '</small>' : '' ?></td>
  <td><?= e($r['marque'] . ' ' . $r['modele']) ?></td><td><span class="badge text-bg-<?= $coul[$r['statut']] ?>"><?= e($r['statut']) ?></span></td>
  <td class="text-end"><form method="post" class="d-inline-flex gap-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id_essai'] ?>"><input type="hidden" name="qs" value="<?= $st ? 'statut=' . urlencode($st) : '' ?>">
    <?php if ($r['statut'] === 'En attente'): ?><button class="btn btn-sm btn-gold" name="action" value="Approuvée">Approuver</button><button class="btn btn-sm btn-line" name="action" value="Refusée">Refuser</button>
    <?php elseif ($r['statut'] === 'Approuvée'): ?><button class="btn btn-sm btn-dark-s" name="action" value="Effectuée">Effectué</button><button class="btn btn-sm btn-line" name="action" value="Annulée">Annuler</button><?php endif; ?>
    <?php if ($user['role'] === 'admin'): ?><button class="btn btn-sm btn-outline-danger" name="action" value="delete" onclick="return confirm('Supprimer cette demande ?')">&times;</button><?php endif; ?></form></td>
</tr><?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
