<?php
/* Inscrits d'un événement du club et saisie des présences (RG12, RG14) */
require_once __DIR__ . '/../includes/init.php';
$club = require_responsable();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$ev = $id ? q('SELECT e.*, s.nom AS salle, (TIMESTAMP(e.date_evenement, e.heure_fin) <= NOW()) AS termine
               FROM evenement e JOIN salle s ON s.num_salle = e.num_salle
               WHERE e.num_evenement = ? AND e.num_club = ?', [$id, $club['num_club']])->fetch() : null;
if (!$ev) {
    flash('error', 'RG14 : cet événement n\'appartient pas à votre club.');
    terminer();
}

if (is_post()) {
    check_csrf();
    if (!$ev['termine']) {
        flash('error', 'RG12 : les présences se notent après l\'événement (fin le ' . date_fr($ev['date_evenement']) . ' à ' . heure($ev['heure_fin']) . ').');
    } else {
        $presences = $_POST['presence'] ?? [];
        $st = db()->prepare('UPDATE inscription SET presence = ? WHERE num_evenement = ? AND code_etudiant = ?');
        $n = 0;
        foreach ($presences as $code => $val) {
            if ($val === '1' || $val === '0') {
                $st->execute([(int) $val, $id, (string) $code]);
                $n += $st->rowCount();
            }
        }
        flash('success', 'Présences enregistrées.');
    }
    terminer();
}

$rows = q('SELECT et.code_etudiant, et.nom, et.prenom, f.libelle AS filiere, i.date_inscription, i.presence
           FROM inscription i JOIN etudiant et ON et.code_etudiant = i.code_etudiant
           JOIN filiere f ON f.code_filiere = et.code_filiere
           WHERE i.num_evenement = ? ORDER BY et.nom, et.prenom', [$id])->fetchAll();

repondre(['ev' => $ev, 'rows' => $rows], $errors ?? []);
