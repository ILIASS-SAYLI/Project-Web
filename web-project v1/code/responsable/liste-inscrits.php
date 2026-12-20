<?php
/* PDF : liste des inscrits d'un événement, avec colonne de signature */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/pdf.php';
$club = require_responsable();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$ev = $id ? q('SELECT e.titre, e.date_evenement, e.heure_debut, e.heure_fin, e.nb_places, s.nom AS salle
               FROM evenement e JOIN salle s ON s.num_salle = e.num_salle
               WHERE e.num_evenement = ? AND e.num_club = ?', [$id, $club['num_club']])->fetch() : null;
if (!$ev) {
    flash('error', 'RG14 : cet événement n\'appartient pas à votre club.');
    redirect('responsable/evenements.php');
}

$rows = q('SELECT et.code_etudiant, et.nom, et.prenom, f.libelle AS filiere
           FROM inscription i JOIN etudiant et ON et.code_etudiant = i.code_etudiant
           JOIN filiere f ON f.code_filiere = et.code_filiere
           WHERE i.num_evenement = ? ORDER BY et.nom, et.prenom', [$id])->fetchAll();

$pdf = new ClubPDF('Liste des inscrits');
$pdf->infoLine('Événement :', $ev['titre']);
$pdf->infoLine('Date :', date_fr($ev['date_evenement']) . ', de ' . heure($ev['heure_debut']) . ' à ' . heure($ev['heure_fin']));
$pdf->infoLine('Salle :', $ev['salle']);
$pdf->infoLine('Club :', $club['nom']);
$pdf->infoLine('Inscrits :', count($rows) . ' sur ' . $ev['nb_places'] . ' places');
$pdf->Ln(5);

$data = [];
foreach ($rows as $i => $r) {
    $data[] = [$i + 1, $r['code_etudiant'], $r['nom'], $r['prenom'], $r['filiere'], ''];
}
if (!$data) $data[] = ['', '', 'Aucun inscrit', '', '', ''];
$pdf->table(['N°', 'Code', 'Nom', 'Prénom', 'Filière', 'Signature'], $data,
            [10, 22, 28, 26, 52, 36], ['C', 'L', 'L', 'L', 'L', 'L'], 11);

$pdf->send('liste-inscrits-' . $id . '.pdf');
