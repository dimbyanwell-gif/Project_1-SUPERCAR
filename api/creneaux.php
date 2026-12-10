<?php
require __DIR__ . '/../config.php'; require __DIR__ . '/../inc/creneaux.php';
header('Content-Type: application/json; charset=utf-8');
$id = (int)($_GET['voiture'] ?? 0); $date = $_GET['date'] ?? '';
if (!$id || !date_valide($date)) { echo json_encode(['erreur' => 'Date non disponible (dimanche, passée ou trop lointaine).']); exit; }
$pris = creneaux_pris($id, $date);
echo json_encode(['creneaux' => array_map(fn($h) => ['h' => $h, 'libre' => !in_array($h, $pris, true)], HEURES_ESSAI)]);
