<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/evenements_sql.php';
require_etudiant();

// Critères de recherche : titre, club, date
$titre = trim($_GET['titre'] ?? '');
$club  = filter_var($_GET['club'] ?? '', FILTER_VALIDATE_INT) ?: null;
$date  = trim($_GET['date'] ?? '');
$tous  = isset($_GET['tous']);   // inclure les événements passés

$errors = [];
if ($date !== '' && !valid_date($date)) {
    $errors[] = 'La date de recherche est invalide.';
    $date = '';
}

$where = [];
$params = [':moi' => user()['code']];
if (!$tous) {
    $where[] = 'TIMESTAMP(e.date_evenement, e.heure_debut) > NOW()';
}
if ($titre !== '') {
    $where[] = 'e.titre LIKE :titre';
    $params[':titre'] = '%' . $titre . '%';
}
if ($club) {
    $where[] = 'e.num_club = :club';
    $params[':club'] = $club;
}
if ($date !== '') {
    $where[] = 'e.date_evenement = :date';
    $params[':date'] = $date;
}
$sql = evenements_sql() . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY e.date_evenement' . ($tous ? ' DESC' : '') . ', e.heure_debut';
$evenements = q($sql, $params)->fetchAll();
$clubs = q('SELECT num_club, nom FROM club ORDER BY nom')->fetchAll();

repondre(['evenements' => $evenements, 'clubs' => $clubs], $errors ?? []);
