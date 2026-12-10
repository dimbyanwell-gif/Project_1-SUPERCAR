<?php
$titre = 'Services & événements'; $page = 'services';
require __DIR__ . '/_header.php'; admin_guard('admin');
$icones = ['key','truck','compass','shield','calendar','wrench','bolt','gauge'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'delete') { db()->prepare('DELETE FROM service WHERE id_service = ?')->execute([(int)$_POST['id']]); flash('success', 'Élément supprimé.'); }
    elseif ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0); $type = $_POST['type'] === 'Événement' ? 'Événement' : 'Service';
        $lib = trim($_POST['libelle']); $dt = $_POST['date_evenement'] ?: null; $ic = in_array($_POST['icone'], $icones, true) ? $_POST['icone'] : 'wrench';
        if ($lib === '' || ($dt && !DateTime::createFromFormat('Y-m-d', $dt))) flash('danger', 'Libellé requis et date valide.');
        else {
            $d = [$type, $lib, trim($_POST['description']) ?: null, $ic, $type === 'Événement' ? $dt : null, isset($_POST['actif']) ? 1 : 0];
            if ($id) db()->prepare('UPDATE service SET type=?, libelle=?, description=?, icone=?, date_evenement=?, actif=? WHERE id_service=?')->execute([...$d, $id]);
            else db()->prepare('INSERT INTO service (type, libelle, description, icone, date_evenement, actif) VALUES (?,?,?,?,?,?)')->execute($d);
            flash('success', 'Enregistré.');
        }
    }
    redirect('services.php');
}
$e = ['id_service' => 0, 'type' => 'Service', 'libelle' => '', 'description' => '', 'icone' => 'wrench', 'date_evenement' => '', 'actif' => 1];
if (isset($_GET['edit'])) { $s = db()->prepare('SELECT * FROM service WHERE id_service = ?'); $s->execute([(int)$_GET['edit']]); $e = $s->fetch() ?: $e; }
$rows = db()->query('SELECT * FROM service ORDER BY type, date_evenement, id_service')->fetchAll();
?>
<div class="row g-4"><div class="col-lg-7"><div class="card-a p-0"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>Type</th><th>Libellé</th><th>Date</th><th>Visible</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['type']) ?></td><td><?= e($r['libelle']) ?></td><td><?= $r['date_evenement'] ? date('d/m/Y', strtotime($r['date_evenement'])) : '—' ?></td><td><?= $r['actif'] ? 'Oui' : 'Non' ?></td>
<td class="text-end text-nowrap"><a class="btn btn-line btn-sm" href="?edit=<?= $r['id_service'] ?>">Modifier</a>
<form method="post" class="d-inline" onsubmit="return confirm('Supprimer ?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id_service'] ?>"><button class="btn btn-sm btn-outline-danger">Supprimer</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div></div>
<div class="col-lg-5"><form method="post" class="card-a"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $e['id_service'] ?>">
  <h2><?= $e['id_service'] ? 'Modifier' : 'Ajouter' ?></h2>
  <div class="mb-3"><label class="form-label">Type</label><select class="form-select" name="type"><?php foreach (['Service','Événement'] as $t): ?><option <?= $e['type'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
  <div class="mb-3"><label class="form-label">Libellé</label><input class="form-control" name="libelle" value="<?= e($e['libelle']) ?>" required maxlength="120"></div>
  <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="4"><?= e($e['description']) ?></textarea></div>
  <div class="row g-3 mb-3"><div class="col-6"><label class="form-label">Icône</label><select class="form-select" name="icone"><?php foreach ($icones as $i): ?><option <?= $e['icone'] === $i ? 'selected' : '' ?>><?= $i ?></option><?php endforeach; ?></select></div>
  <div class="col-6"><label class="form-label">Date (événement)</label><input class="form-control" type="date" name="date_evenement" value="<?= e($e['date_evenement']) ?>"></div></div>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="ac" name="actif" <?= $e['actif'] ? 'checked' : '' ?>><label class="form-check-label" for="ac">Visible sur le site</label></div>
  <button class="btn btn-gold">Enregistrer</button> <?php if ($e['id_service']): ?><a class="btn btn-line" href="services.php">Annuler</a><?php endif; ?></form></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
