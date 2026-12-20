<?php
/* PDF : bilan des clubs, pour l'administrateur */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/pdf.php';
require_admin();

// Sous-requêtes séparées pour éviter de multiplier les lignes entre membres, événements et financements
$clubs = q("SELECT c.nom, cat.libelle AS categorie, CONCAT(r.prenom, ' ', r.nom) AS responsable,
                   (SELECT COUNT(*) FROM adhesion a WHERE a.num_club = c.num_club AND a.statut = 'acceptee') AS membres,
                   (SELECT COUNT(*) FROM evenement e WHERE e.num_club = c.num_club) AS evenements,
                   (SELECT COALESCE(SUM(f.montant), 0) FROM financement f
                      JOIN evenement e2 ON e2.num_evenement = f.num_evenement WHERE e2.num_club = c.num_club) AS montant
            FROM club c JOIN categorie cat ON cat.code_categorie = c.code_categorie
            JOIN etudiant r ON r.code_etudiant = c.code_responsable
            ORDER BY c.nom")->fetchAll();

$pdf = new ClubPDF('Bilan des clubs', 'L');
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ClubPDF::t(count($clubs) . ' club(s) enregistré(s)'), 0, 1);
$pdf->Ln(2);

$data = [];
$tot = ['membres' => 0, 'evenements' => 0, 'montant' => 0];
foreach ($clubs as $c) {
    $data[] = [$c['nom'], $c['categorie'], $c['responsable'], $c['membres'], $c['evenements'],
               number_format((float) $c['montant'], 2, ',', ' ') . ' DH'];
    foreach ($tot as $k => $_) $tot[$k] += $c[$k];
}
$data[] = ['TOTAL', '', '', $tot['membres'], $tot['evenements'], number_format($tot['montant'], 2, ',', ' ') . ' DH'];

$pdf->table(['Club', 'Catégorie', 'Responsable', 'Membres', 'Événements', 'Montant reçu des sponsors'], $data,
            [62, 38, 55, 26, 28, 52], ['L', 'L', 'L', 'C', 'C', 'R'], 9);

$pdf->send('bilan-clubs.pdf');
