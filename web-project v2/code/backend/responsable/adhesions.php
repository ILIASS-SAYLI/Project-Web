<?php
/* Demandes d'adhésion au club du responsable (RG5, RG14) */
require_once __DIR__ . '/../includes/init.php';
$club = require_responsable();

if (is_post()) {
    check_csrf();
    $etu = post('code_etudiant');
    $decision = post('decision');
    if (!in_array($decision, ['acceptee', 'refusee'], true)) {
        flash('error', 'Décision invalide.');
    } else {
        // RG14 : la demande doit concerner le club du responsable
        $dem = q('SELECT statut FROM adhesion WHERE code_etudiant = ? AND num_club = ?', [$etu, $club['num_club']])->fetch();
        if (!$dem) {
            flash('error', 'Demande introuvable pour votre club.');
        } elseif ($dem['statut'] !== 'en attente') {
            flash('error', 'Cette demande a déjà été traitée.');
        } else {
            q('UPDATE adhesion SET statut = ? WHERE code_etudiant = ? AND num_club = ?', [$decision, $etu, $club['num_club']]);
            flash('success', $decision === 'acceptee' ? 'Demande acceptée : l\'étudiant est maintenant membre.' : 'Demande refusée.');
        }
    }
    terminer();
}

$filtre = $_GET['statut'] ?? 'en attente';
if (!in_array($filtre, ['en attente', 'acceptee', 'refusee', 'toutes'], true)) $filtre = 'en attente';

$sql = 'SELECT a.code_etudiant, et.nom, et.prenom, et.email, f.libelle AS filiere, a.date_demande, a.statut
        FROM adhesion a JOIN etudiant et ON et.code_etudiant = a.code_etudiant
        JOIN filiere f ON f.code_filiere = et.code_filiere
        WHERE a.num_club = ?';
$params = [$club['num_club']];
if ($filtre !== 'toutes') {
    $sql .= ' AND a.statut = ?';
    $params[] = $filtre;
}
$rows = q($sql . ' ORDER BY a.date_demande DESC', $params)->fetchAll();

repondre(['rows' => $rows]);
