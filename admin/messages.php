<?php
$titre = 'Messages'; $page = 'messages';
require __DIR__ . '/_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)$_POST['id']; $a = $_POST['action'] ?? '';
    if (in_array($a, ['Lu','Traité'], true)) db()->prepare('UPDATE contact SET statut = ? WHERE id_contact = ?')->execute([$a, $id]);
    elseif ($a === 'delete' && $user['role'] === 'admin') db()->prepare('DELETE FROM contact WHERE id_contact = ?')->execute([$id]);
    redirect('messages.php');
}
$rows = db()->query("SELECT * FROM contact ORDER BY FIELD(statut,'Nouveau','Lu','Traité'), created_at DESC LIMIT 100")->fetchAll();
?>
<?php if (!$rows): ?><div class="card-a text-muted">Aucun message.</div><?php endif; ?>
<?php foreach ($rows as $m): ?><div class="card-a mb-3<?= $m['statut'] === 'Nouveau' ? ' border-start border-3' : '' ?>" style="<?= $m['statut'] === 'Nouveau' ? 'border-left-color:var(--gold)!important' : '' ?>">
  <div class="d-flex justify-content-between flex-wrap gap-2"><div><strong><?= e($m['objet']) ?></strong><br><small class="text-muted"><?= e($m['nom']) ?> · <a href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['objet']) ?>"><?= e($m['email']) ?></a> · <?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></small></div>
    <span class="badge text-bg-<?= ['Nouveau' => 'warning', 'Lu' => 'secondary', 'Traité' => 'success'][$m['statut']] ?> align-self-start"><?= e($m['statut']) ?></span></div>
  <p class="mt-3 mb-3"><?= nl2br(e($m['message'])) ?></p>
  <form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id_contact'] ?>">
    <?php if ($m['statut'] === 'Nouveau'): ?><button class="btn btn-line btn-sm" name="action" value="Lu">Marquer comme lu</button><?php endif; ?>
    <?php if ($m['statut'] !== 'Traité'): ?><button class="btn btn-dark-s btn-sm" name="action" value="Traité">Marquer comme traité</button><?php endif; ?>
    <?php if ($user['role'] === 'admin'): ?><button class="btn btn-sm btn-outline-danger ms-auto" name="action" value="delete" onclick="return confirm('Supprimer ce message ?')">Supprimer</button><?php endif; ?></form></div><?php endforeach; ?>
<?php require __DIR__ . '/_footer.php'; ?>
