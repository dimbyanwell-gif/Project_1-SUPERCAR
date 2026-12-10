<?php
require __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');
$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) { echo '[]'; exit; }
$like = '%' . addcslashes($q, '%_\\') . '%';
$s = db()->prepare("SELECT v.id_voiture id, m.nom marque, v.modele, v.annee, v.carburant, v.prix, v.image
  FROM voiture v JOIN marque m ON m.id_marque = v.id_marque
  WHERE v.statut <> 'Vendue' AND (m.nom LIKE ? OR v.modele LIKE ? OR v.carburant LIKE ? OR CONCAT(m.nom,' ',v.modele) LIKE ?)
  ORDER BY v.en_vedette DESC, v.prix DESC LIMIT 6");
$s->execute([$like, $like, $like, $like]);
$out = array_map(fn($r) => ['id' => (int)$r['id'], 'marque' => $r['marque'], 'modele' => $r['modele'], 'annee' => $r['annee'],
    'carburant' => $r['carburant'], 'prix' => money($r['prix']), 'image' => $r['image'] ?: 'assets/img/hero.jpg'], $s->fetchAll());
echo json_encode($out, JSON_UNESCAPED_UNICODE);
