<?php
$titre = 'Voitures'; $page = 'voitures';
require __DIR__ . '/_header.php'; admin_guard('admin');
require_once __DIR__ . '/../inc/carte.php';

/* ---------- Actions (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    try {
        if ($act === 'delete') {
            $id = (int)$_POST['id'];
            $s = db()->prepare('SELECT image FROM voiture WHERE id_voiture = ?'); $s->execute([$id]); $img = $s->fetchColumn();
            db()->prepare('DELETE FROM voiture WHERE id_voiture = ?')->execute([$id]);
            if ($img && str_starts_with($img, 'uploads/')) @unlink(dirname(__DIR__) . '/' . $img);
            flash('success', 'Véhicule supprimé.');
        } elseif ($act === 'vedette') {
            db()->prepare('UPDATE voiture SET en_vedette = 1 - en_vedette WHERE id_voiture = ?')->execute([(int)$_POST['id']]);
        } elseif ($act === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $f = ['id_marque' => (int)$_POST['id_marque'], 'id_entrepot' => (int)$_POST['id_entrepot'] ?: null, 'modele' => trim($_POST['modele']),
              'annee' => (int)$_POST['annee'], 'prix' => (float)$_POST['prix'], 'kilometrage' => max(0, (int)$_POST['kilometrage']),
              'carburant' => $_POST['carburant'], 'transmission' => $_POST['transmission'], 'puissance_ch' => (int)$_POST['puissance_ch'] ?: null,
              'couleur' => trim($_POST['couleur']) ?: null, 'etat' => $_POST['etat'], 'pays_origine' => trim($_POST['pays_origine']) ?: null,
              'description' => trim($_POST['description']) ?: null, 'statut' => $_POST['statut'], 'en_vedette' => isset($_POST['en_vedette']) ? 1 : 0];
            if ($f['modele'] === '' || $f['prix'] <= 0 || $f['annee'] < 1900 || $f['annee'] > (int)date('Y') + 1) throw new RuntimeException('Modèle, année et prix valides requis.');
            if (!in_array($f['carburant'], ['Essence','Diesel','Hybride','Électrique'], true) || !in_array($f['transmission'], ['Automatique','Manuelle'], true)
                || !in_array($f['etat'], ['Neuve','Reconditionnée'], true) || !in_array($f['statut'], ['Disponible','Réservée','Vendue'], true)) throw new RuntimeException('Valeur de liste invalide.');
            $img = upload_image($_FILES['image'] ?? []);
            if ($id) {
                if ($img) $f['image'] = $img;
                $set = implode(',', array_map(fn($k) => "$k = :$k", array_keys($f)));
                db()->prepare("UPDATE voiture SET $set WHERE id_voiture = :id")->execute($f + ['id' => $id]);
                flash('success', 'Véhicule mis à jour.');
            } else {
                $f['image'] = $img;
                db()->prepare('INSERT INTO voiture (' . implode(',', array_keys($f)) . ') VALUES (:' . implode(',:', array_keys($f)) . ')')->execute($f);
                flash('success', 'Véhicule ajouté.');
            }
        }
    } catch (Throwable $e) { flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Erreur lors de l\'enregistrement.'); }
    redirect('voitures.php');
}

$marques = db()->query('SELECT * FROM marque ORDER BY nom')->fetchAll();
$entrepots = db()->query('SELECT * FROM entrepot ORDER BY nom')->fetchAll();

/* ---------- Formulaire ---------- */
if (isset($_GET['new']) || isset($_GET['edit'])) {
    $v = ['id_voiture' => 0, 'id_marque' => '', 'id_entrepot' => '', 'modele' => '', 'annee' => date('Y'), 'prix' => '', 'kilometrage' => 0, 'carburant' => 'Essence', 'transmission' => 'Automatique',
          'puissance_ch' => '', 'couleur' => '', 'etat' => 'Neuve', 'pays_origine' => '', 'description' => '', 'image' => '', 'en_vedette' => 0, 'statut' => 'Disponible'];
    if (isset($_GET['edit'])) { $s = db()->prepare('SELECT * FROM voiture WHERE id_voiture = ?'); $s->execute([(int)$_GET['edit']]); $v = $s->fetch() ?: $v; }
    $opt = fn($list, $cur) => implode('', array_map(fn($x) => '<option' . ($x === $cur ? ' selected' : '') . '>' . e($x) . '</option>', $list));
    ?>
    <form method="post" enctype="multipart/form-data" class="card-a"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $v['id_voiture'] ?>">
      <h2><?= $v['id_voiture'] ? 'Modifier le véhicule' : 'Nouveau véhicule' ?></h2>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Marque</label><select class="form-select" name="id_marque" required><option value="">—</option>
          <?php foreach ($marques as $m): ?><option value="<?= $m['id_marque'] ?>" <?= (int)$v['id_marque'] === (int)$m['id_marque'] ? 'selected' : '' ?>><?= e($m['nom']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-5"><label class="form-label">Modèle</label><input class="form-control" name="modele" value="<?= e($v['modele']) ?>" required maxlength="100"></div>
        <div class="col-md-3"><label class="form-label">Année</label><input class="form-control" type="number" name="annee" value="<?= e($v['annee']) ?>" required></div>
        <div class="col-md-3"><label class="form-label">Prix (<?= DEVISE ?>)</label><input class="form-control" type="number" step="0.01" min="1" name="prix" value="<?= e($v['prix']) ?>" required></div>
        <div class="col-md-3"><label class="form-label">Kilométrage</label><input class="form-control" type="number" min="0" name="kilometrage" value="<?= e($v['kilometrage']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Puissance (ch)</label><input class="form-control" type="number" min="0" name="puissance_ch" value="<?= e($v['puissance_ch']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Couleur</label><input class="form-control" name="couleur" value="<?= e($v['couleur']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Carburant</label><select class="form-select" name="carburant"><?= $opt(['Essence','Diesel','Hybride','Électrique'], $v['carburant']) ?></select></div>
        <div class="col-md-3"><label class="form-label">Boîte</label><select class="form-select" name="transmission"><?= $opt(['Automatique','Manuelle'], $v['transmission']) ?></select></div>
        <div class="col-md-3"><label class="form-label">État</label><select class="form-select" name="etat"><?= $opt(['Neuve','Reconditionnée'], $v['etat']) ?></select></div>
        <div class="col-md-3"><label class="form-label">Statut</label><select class="form-select" name="statut"><?= $opt(['Disponible','Réservée','Vendue'], $v['statut']) ?></select></div>
        <div class="col-md-4"><label class="form-label">Pays d'origine</label><input class="form-control" name="pays_origine" value="<?= e($v['pays_origine']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Entrepôt</label><select class="form-select" name="id_entrepot"><option value="0">—</option>
          <?php foreach ($entrepots as $en): ?><option value="<?= $en['id_entrepot'] ?>" <?= (int)$v['id_entrepot'] === (int)$en['id_entrepot'] ? 'selected' : '' ?>><?= e($en['nom']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="ev" name="en_vedette" <?= $v['en_vedette'] ? 'checked' : '' ?>><label class="form-check-label" for="ev">Mettre en vedette sur l'accueil</label></div></div>
        <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="4"><?= e($v['description']) ?></textarea></div>
        <div class="col-12"><label class="form-label">Photo (JPG, PNG ou WebP, 4 Mo max)</label><input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp">
          <?php if ($v['image']): ?><img class="mt-2 thumb" style="width:120px;height:80px" src="<?= e(img_voiture($v['image'])) ?>" alt=""><?php endif; ?></div>
        <div class="col-12 d-flex gap-2 pt-2"><button class="btn btn-gold">Enregistrer</button><a class="btn btn-line" href="voitures.php">Annuler</a></div>
      </div>
    </form>
    <?php require __DIR__ . '/_footer.php'; exit;
}

/* ---------- Liste ---------- */
$q = trim($_GET['q'] ?? ''); $l = '%' . addcslashes($q, '%_\\') . '%';
$pp = 12; $pg = max(1, (int)($_GET['page'] ?? 1));
$c = db()->prepare('SELECT COUNT(*) FROM voiture v JOIN marque m ON m.id_marque = v.id_marque WHERE m.nom LIKE ? OR v.modele LIKE ?'); $c->execute([$l, $l]); $total = (int)$c->fetchColumn();
$s = db()->prepare(SQL_VOITURE . ' WHERE m.nom LIKE ? OR v.modele LIKE ? ORDER BY v.id_voiture DESC LIMIT ' . $pp . ' OFFSET ' . (($pg - 1) * $pp)); $s->execute([$l, $l]); $rows = $s->fetchAll();
$actions = '<a class="btn btn-gold btn-sm" href="?new=1">+ Ajouter un véhicule</a>';
?>
<form class="mb-3" method="get"><input class="form-control" style="max-width:340px" type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher une marque ou un modèle"></form>
<div class="card-a p-0"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th></th><th>Véhicule</th><th>Année</th><th>Prix</th><th>Statut</th><th>Vedette</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $v): ?><tr>
    <td><img class="thumb" src="<?= e(img_voiture($v['image'])) ?>" alt=""></td>
    <td><strong><?= e($v['marque']) ?></strong> <?= e($v['modele']) ?></td><td><?= e($v['annee']) ?></td><td><?= money($v['prix']) ?></td>
    <td><span class="badge text-bg-<?= ['Disponible' => 'success', 'Réservée' => 'warning', 'Vendue' => 'dark'][$v['statut']] ?>"><?= e($v['statut']) ?></span></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="vedette"><input type="hidden" name="id" value="<?= $v['id_voiture'] ?>"><button class="btn btn-sm <?= $v['en_vedette'] ? 'btn-gold' : 'btn-line' ?>"><?= $v['en_vedette'] ? 'Oui' : 'Non' ?></button></form></td>
    <td class="text-end text-nowrap"><a class="btn btn-line btn-sm" href="?edit=<?= $v['id_voiture'] ?>">Modifier</a>
      <form method="post" class="d-inline" onsubmit="return confirm('Supprimer définitivement ce véhicule ?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $v['id_voiture'] ?>"><button class="btn btn-sm btn-outline-danger">Supprimer</button></form></td>
  </tr><?php endforeach; ?></tbody></table></div></div>
<div class="mt-4"><?= pagination($total, $pg, $pp, $q !== '' ? ['q' => $q] : []) ?></div>
<?php require __DIR__ . '/_footer.php'; ?>
