<?php
$titre = 'Équipe & mot de passe'; $page = 'equipe';
require __DIR__ . '/_header.php'; admin_guard('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($act === 'add') {
            $u = trim($_POST['nom_utilisateur']); $role = $_POST['role'] === 'admin' ? 'admin' : 'vendeur'; $taux = (float)$_POST['taux'];
            if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $u) || mb_strlen(trim($_POST['nom_complet'])) < 2) throw new RuntimeException('Identifiant (3 à 50 caractères, sans espace) et nom complet requis.');
            if (!mdp_valide($_POST['password'])) throw new RuntimeException('Mot de passe : 8 caractères minimum avec lettres et chiffres.');
            if ($taux < 0 || $taux > 20) throw new RuntimeException('Taux de commission entre 0 et 20 %.');
            db()->prepare('INSERT INTO login_admin (nom_utilisateur, nom_complet, mot_de_passe, role, taux_commission) VALUES (?,?,?,?,?)')
              ->execute([$u, trim($_POST['nom_complet']), password_hash($_POST['password'], PASSWORD_DEFAULT), $role, $taux]);
            flash('success', 'Compte créé.');
        } elseif ($act === 'toggle') {
            if ($id === $user['id']) throw new RuntimeException('Vous ne pouvez pas désactiver votre propre compte.');
            db()->prepare('UPDATE login_admin SET actif = 1 - actif WHERE id_utilisateur = ?')->execute([$id]); flash('success', 'Compte mis à jour.');
        } elseif ($act === 'taux') {
            $t = (float)$_POST['taux']; if ($t < 0 || $t > 20) throw new RuntimeException('Taux de commission entre 0 et 20 %.');
            db()->prepare('UPDATE login_admin SET taux_commission = ? WHERE id_utilisateur = ?')->execute([$t, $id]); flash('success', 'Taux mis à jour (appliqué aux prochaines ventes).');
        } elseif ($act === 'reset') {
            if (!mdp_valide($_POST['password'])) throw new RuntimeException('Mot de passe : 8 caractères minimum avec lettres et chiffres.');
            db()->prepare('UPDATE login_admin SET mot_de_passe = ? WHERE id_utilisateur = ?')->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $id]); flash('success', 'Mot de passe modifié.');
        } elseif ($act === 'mypass') {
            $s = db()->prepare('SELECT mot_de_passe FROM login_admin WHERE id_utilisateur = ?'); $s->execute([$user['id']]);
            if (!password_verify($_POST['actuel'] ?? '', (string)$s->fetchColumn())) throw new RuntimeException('Mot de passe actuel incorrect.');
            if (!mdp_valide($_POST['nouveau'] ?? '') || $_POST['nouveau'] !== ($_POST['confirm'] ?? '')) throw new RuntimeException('Nouveau mot de passe invalide (8 caractères, lettres et chiffres) ou confirmation différente.');
            db()->prepare('UPDATE login_admin SET mot_de_passe = ? WHERE id_utilisateur = ?')->execute([password_hash($_POST['nouveau'], PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true); flash('success', 'Votre mot de passe a été changé.');
        }
    } catch (RuntimeException $e) { flash('danger', $e->getMessage()); }
    catch (PDOException $e) { flash('danger', $e->getCode() === '23000' ? 'Cet identifiant existe déjà.' : 'Erreur d\'enregistrement.'); }
    redirect('equipe.php');
}
$rows = db()->query('SELECT * FROM login_admin ORDER BY role, nom_utilisateur')->fetchAll();
?>
<div class="row g-4">
<div class="col-xl-8"><div class="card-a p-0"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>Compte</th><th>Rôle</th><th>Commission</th><th>Dernière connexion</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr<?= $r['actif'] ? '' : ' class="text-muted"' ?>>
  <td><strong><?= e($r['nom_utilisateur']) ?></strong><br><small><?= e($r['nom_complet']) ?></small></td><td><?= e($r['role']) ?></td>
  <td><?php if ($r['role'] === 'vendeur'): ?><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="taux"><input type="hidden" name="id" value="<?= $r['id_utilisateur'] ?>">
      <input class="form-control form-control-sm" style="width:80px" type="number" step="0.1" min="0" max="20" name="taux" value="<?= e($r['taux_commission']) ?>"><button class="btn btn-line btn-sm">%</button></form><?php else: ?>—<?php endif; ?></td>
  <td class="small"><?= $r['derniere_connexion'] ? date('d/m/Y H:i', strtotime($r['derniere_connexion'])) : 'Jamais' ?></td>
  <td><form method="post" class="d-flex gap-1 flex-wrap"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id_utilisateur'] ?>">
    <input class="form-control form-control-sm" style="width:150px" type="password" name="password" placeholder="Nouveau mot de passe" autocomplete="new-password">
    <button class="btn btn-line btn-sm" name="action" value="reset">Changer</button>
    <?php if ((int)$r['id_utilisateur'] !== $user['id']): ?><button class="btn btn-sm <?= $r['actif'] ? 'btn-outline-danger' : 'btn-gold' ?>" name="action" value="toggle"><?= $r['actif'] ? 'Désactiver' : 'Activer' ?></button><?php endif; ?></form></td>
</tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="col-xl-4">
  <form method="post" class="card-a mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="mypass"><h2>Mon mot de passe</h2>
    <div class="mb-3"><label class="form-label">Actuel</label><input class="form-control" type="password" name="actuel" required autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label">Nouveau</label><input class="form-control" type="password" name="nouveau" required minlength="8" autocomplete="new-password"></div>
    <div class="mb-3"><label class="form-label">Confirmation</label><input class="form-control" type="password" name="confirm" required autocomplete="new-password"></div><button class="btn btn-gold">Modifier</button></form>
  <form method="post" class="card-a"><?= csrf_field() ?><input type="hidden" name="action" value="add"><h2>Nouveau compte</h2>
    <div class="mb-3"><label class="form-label">Identifiant</label><input class="form-control" name="nom_utilisateur" required maxlength="50"></div>
    <div class="mb-3"><label class="form-label">Nom complet</label><input class="form-control" name="nom_complet" required maxlength="100"></div>
    <div class="row g-3 mb-3"><div class="col-6"><label class="form-label">Rôle</label><select class="form-select" name="role"><option value="vendeur">Vendeur</option><option value="admin">Admin</option></select></div>
      <div class="col-6"><label class="form-label">Commission %</label><input class="form-control" type="number" step="0.1" min="0" max="20" name="taux" value="2"></div></div>
    <div class="mb-3"><label class="form-label">Mot de passe</label><input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password"></div><button class="btn btn-gold">Créer</button></form>
</div></div>
<?php require __DIR__ . '/_footer.php'; ?>
