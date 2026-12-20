<?php
/* Événements du club du responsable (RG14) */
require_once __DIR__ . '/../includes/init.php';
$club = require_responsable();

// Suppression
if (is_post() && post('action') === 'supprimer') {
    check_csrf();
    $num = filter_var($_POST['num_evenement'] ?? '', FILTER_VALIDATE_INT);
    $ev = $num ? q('SELECT titre FROM evenement WHERE num_evenement = ? AND num_club = ?', [$num, $club['num_club']])->fetch() : null;
    if (!$ev) {
        flash('error', 'RG14 : cet événement n\'appartient pas à votre club.');
    } else {
        try {
            q('DELETE FROM evenement WHERE num_evenement = ?', [$num]);
            flash('success', 'Événement « ' . $ev['titre'] . ' » supprimé (avec ses inscriptions et financements).');
        } catch (PDOException $e) {
            flash('error', db_error($e));
        }
    }
    terminer();
}

$rows = q('SELECT e.num_evenement, e.titre, e.date_evenement, e.heure_debut, e.heure_fin, e.nb_places, s.nom AS salle,
                  (SELECT COUNT(*) FROM inscription i WHERE i.num_evenement = e.num_evenement) AS inscrits,
                  (SELECT COALESCE(SUM(montant), 0) FROM financement f WHERE f.num_evenement = e.num_evenement) AS montant,
                  (TIMESTAMP(e.date_evenement, e.heure_debut) <= NOW()) AS passe
           FROM evenement e JOIN salle s ON s.num_salle = e.num_salle
           WHERE e.num_club = ? ORDER BY e.date_evenement DESC', [$club['num_club']])->fetchAll();

repondre(['rows' => $rows], $errors ?? []);
