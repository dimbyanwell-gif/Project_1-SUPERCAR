<?php
$titre = 'Clients'; $page = 'clients';
require __DIR__ . '/_header.php'; admin_guard('admin');
$rows = db()->query("SELECT c.*, (SELECT COUNT(*) FROM essai e WHERE e.id_client = c.id_client) nb FROM client c ORDER BY c.created_at DESC LIMIT 200")->fetchAll();
$nl = (int)db()->query('SELECT COUNT(*) FROM newsletter')->fetchColumn();
$actions = '<span class="text-muted small">' . $nl . ' abonné' . ($nl > 1 ? 's' : '') . ' à la lettre d\'information</span>';
?>
<div class="card-a p-0"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Essais</th><th>Inscrit le</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="5" class="text-muted p-4">Aucun client inscrit.</td></tr><?php endif; ?>
<?php foreach ($rows as $c): ?><tr><td><?= e($c['nom']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['telephone'] ?: '—') ?></td><td><?= $c['nb'] ?></td><td><?= date('d/m/Y', strtotime($c['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
