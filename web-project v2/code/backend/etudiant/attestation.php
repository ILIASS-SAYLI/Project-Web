<?php
/* PDF : attestation de participation, réservée à l'étudiant noté présent */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/pdf.php';
require_etudiant();

$num = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$row = $num ? q('SELECT et.nom, et.prenom, f.libelle AS filiere, e.titre, e.date_evenement, e.heure_debut, e.heure_fin,
                        c.nom AS club, s.nom AS salle
                 FROM inscription i
                 JOIN etudiant et ON et.code_etudiant = i.code_etudiant
                 JOIN filiere f ON f.code_filiere = et.code_filiere
                 JOIN evenement e ON e.num_evenement = i.num_evenement
                 JOIN club c ON c.num_club = e.num_club
                 JOIN salle s ON s.num_salle = e.num_salle
                 WHERE i.code_etudiant = ? AND i.num_evenement = ? AND i.presence = 1',
                [user()['code'], $num])->fetch() : null;

if (!$row) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Attestation indisponible. Votre présence à cet événement n’a pas été confirmée.');
}

$pdf = new ClubPDF('Attestation de participation');
$pdf->Ln(10);
$pdf->SetFont('Helvetica', '', 12);
$pdf->MultiCell(0, 7, ClubPDF::t(
    'Nous soussignés, ' . ECOLE . ', attestons que l\'étudiant(e) désigné(e) ci-dessous a participé '
    . 'à l\'événement suivant, organisé dans le cadre de la vie associative de l\'école.'));
$pdf->Ln(8);

$pdf->SetFont('Helvetica', 'B', 12);
$pdf->SetTextColor(224, 138, 30);
$pdf->Cell(0, 8, ClubPDF::t('Étudiant(e)'), 0, 1);
$pdf->SetTextColor(30, 36, 51);
$pdf->infoLine('Nom :', $row['nom']);
$pdf->infoLine('Prénom :', $row['prenom']);
$pdf->infoLine('Filière :', $row['filiere']);
$pdf->Ln(6);

$pdf->SetFont('Helvetica', 'B', 12);
$pdf->SetTextColor(224, 138, 30);
$pdf->Cell(0, 8, ClubPDF::t('Événement'), 0, 1);
$pdf->SetTextColor(30, 36, 51);
$pdf->infoLine('Titre :', $row['titre']);
$pdf->infoLine('Date :', date_fr($row['date_evenement']) . ', de ' . heure($row['heure_debut']) . ' à ' . heure($row['heure_fin']));
$pdf->infoLine('Lieu :', $row['salle']);
$pdf->infoLine('Club organisateur :', $row['club']);
$pdf->Ln(12);

$pdf->SetFont('Helvetica', '', 11);
$pdf->MultiCell(0, 6, ClubPDF::t('Cette attestation est délivrée à l\'intéressé(e) pour servir et valoir ce que de droit.'));
$pdf->Ln(14);
$pdf->Cell(0, 7, ClubPDF::t('Fait à Meknès, le ' . date('d/m/Y')), 0, 1, 'R');
$pdf->Cell(0, 7, ClubPDF::t('Le responsable du ' . $row['club']), 0, 1, 'R');

$pdf->send('attestation-' . $num . '.pdf');
