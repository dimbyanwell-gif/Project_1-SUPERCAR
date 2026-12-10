<?php
$titre = 'Marques'; $page = 'marques';
require __DIR__ . '/_header.php'; admin_guard('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $nom = trim($_POST['nom'] ?? ''); $pays = trim($_POST['pays'] ?? '') ?: null;
    try {
        if ($act === 'add' || $act === 'edit') {
            if (mb_strlen($nom) < 2) throw new RuntimeException('Nom de marque requis.');
            if ($act === 'add') db()->prepare('INSERT INTO marque (nom, pays) VALUES (?, ?)')->execute([$nom, $pays]);
            else db()->prepare('UPDATE marque SET nom = ?, pays = ? WHERE id_marque = ?')->execute([$nom, $pays, (int)$_POST['id']]);
            flash('success', 'Marque enregistrée.');
        } elseif ($act === 'delete') {
            db()->prepare('DELETE FROM marque WHERE id_marque = ?')->execute([(int)$_POST['id']]); flash('success', 'Marque supprimée.');
        }
    } catch (PDOException $e) { flash('danger', $e->getCode() === '23000' ? 'Action impossible : nom déjà utilisé ou marque liée à des véhicules.' : 'Erreur d\'enregistrement.'); }
    catch (RuntimeException $e) { flash('danger', $e->getMessage()); }
    redirect('marques.php');
}
$rows = db()->query('SELECT m.*, (SELECT COUNT(*) FROM voiture v WHERE v.id_marque = m.id_marque) nb FROM marque m ORDER BY nom')->fetchAll();
?>
<div class="row g-4"><div class="col-lg-8"><div class="card-a p-0"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>Marque</th><th>Pays</th><th>Véhicules</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $m): $f = 'f' . $m['id_marque']; ?><tr>
  <td><form id="<?= $f ?>" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id_marque'] ?>"></form><input form="<?= $f ?>" class="form-control form-control-sm" name="nom" value="<?= e($m['nom']) ?>" required></td>
  <td><input form="<?= $f ?>" class="form-control form-control-sm" name="pays" value="<?= e($m['pays']) ?>"></td><td><?= $m['nb'] ?></td>
  <td class="text-end text-nowrap"><button form="<?= $f ?>" class="btn btn-line btn-sm" name="action" value="edit">Enregistrer</button>
  <button form="<?= $f ?>" class="btn btn-sm btn-outline-danger" name="action" value="delete" <?= $m['nb'] ? 'disabled title="Marque utilisée"' : '' ?> onclick="return confirm('Supprimer cette marque ?')">Supprimer</button></td></tr><?php endforeach; ?>
</tbody></table></div></div></div>
<div class="col-lg-4"><form method="post" class="card-a"><?= csrf_field() ?><input type="hidden" name="action" value="add"><h2>Nouvelle marque</h2>
  <div class="mb-3"><label class="form-label">Nom</label><input class="form-control" name="nom" required></div>
  <div class="mb-3"><label class="form-label">Pays</label><input class="form-control" name="pays"></div><button class="btn btn-gold">Ajouter</button></form></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
