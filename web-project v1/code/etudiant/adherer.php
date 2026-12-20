<?php
/* Traitement d'une demande d'adhésion (RG4) */
require_once __DIR__ . '/../includes/init.php';
require_etudiant();
if (!is_post()) redirect('etudiant/clubs.php');
check_csrf();

$code = user()['code'];
$num = filter_var($_POST['num_club'] ?? '', FILTER_VALIDATE_INT);
$club = $num ? q('SELECT num_club, nom, code_responsable FROM club WHERE num_club = ?', [$num])->fetch() : null;

if (!$club) {
    flash('error', 'Club introuvable.');
} elseif ($club['code_responsable'] === $code) {
    flash('error', 'Vous êtes le responsable de ce club : vous n\'avez pas à y adhérer.');
} elseif (q('SELECT 1 FROM adhesion WHERE code_etudiant = ? AND num_club = ?', [$code, $num])->fetch()) {
    flash('error', 'RG4 : vous avez déjà fait une demande d\'adhésion à ce club.');
} else {
    try {
        q("INSERT INTO adhesion (code_etudiant, num_club, date_demande, statut) VALUES (?, ?, CURDATE(), 'en attente')", [$code, $num]);
        flash('success', 'Votre demande d\'adhésion au ' . $club['nom'] . ' a été envoyée.');
    } catch (PDOException $e) {
        flash('error', db_error($e));
    }
}
redirect('etudiant/clubs.php');
