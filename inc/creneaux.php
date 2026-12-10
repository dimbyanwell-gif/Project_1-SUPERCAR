<?php
const HEURES_ESSAI = ['09:00','10:00','11:00','12:00','14:00','15:00','16:00','17:00'];
/** Créneaux déjà pris pour une voiture à une date (essais en attente ou approuvés). */
function creneaux_pris(int $idVoiture, string $date): array {
    $s = db()->prepare("SELECT TIME_FORMAT(heure_essai,'%H:%i') FROM essai WHERE id_voiture = ? AND date_essai = ? AND statut IN ('En attente','Approuvée')");
    $s->execute([$idVoiture, $date]);
    return $s->fetchAll(PDO::FETCH_COLUMN);
}
function date_valide(string $d): bool {
    $x = DateTime::createFromFormat('!Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d && $x > new DateTime('today') && $x <= new DateTime('+90 days') && $x->format('w') !== '0'; // pas le dimanche
}
