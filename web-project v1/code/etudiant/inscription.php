<?php
/* Inscription à un événement (RG9, RG10) et annulation (RG11) */
require_once __DIR__ . '/../includes/init.php';
require_etudiant();
if (!is_post()) redirect('etudiant/evenements.php');
check_csrf();

$code = user()['code'];
$action = $_POST['action'] ?? '';
$num = filter_var($_POST['num_evenement'] ?? '', FILTER_VALIDATE_INT);

// Retour vers la page d'origine (uniquement une page locale de l'espace étudiant)
$retour = $_POST['retour'] ?? 'evenements.php';
if (!preg_match('/^(evenements|club|inscriptions|index)\.php(\?[\w=&%+.\-]*)?$/', $retour)) {
    $retour = 'evenements.php';
}

// Deux demandes pour la dernière place doivent être traitées l'une après l'autre.
db()->beginTransaction();
if ($num) {
    q('SELECT num_evenement FROM evenement WHERE num_evenement = ? FOR UPDATE', [$num]);
}
$ev = $num ? q('SELECT e.num_evenement, e.titre, e.nb_places, e.date_evenement,
                       (TIMESTAMP(e.date_evenement, e.heure_debut) <= NOW()) AS passe,
                       (e.date_evenement > CURDATE()) AS annulable,
                       (SELECT COUNT(*) FROM inscription i WHERE i.num_evenement = e.num_evenement) AS inscrits
                FROM evenement e WHERE e.num_evenement = ?', [$num])->fetch() : null;

if (!$ev) {
    flash('error', 'Événement introuvable.');
} elseif ($action === 'inscrire') {
    $deja = q('SELECT 1 FROM inscription WHERE code_etudiant = ? AND num_evenement = ?', [$code, $num])->fetch();
    if ($deja) {
        flash('error', 'RG9 : vous êtes déjà inscrit à cet événement.');
    } elseif ($ev['passe']) {
        flash('error', 'RG10 : impossible de s\'inscrire, l\'événement « ' . $ev['titre'] . ' » est déjà passé.');
    } elseif ($ev['inscrits'] >= $ev['nb_places']) {
        flash('error', 'RG10 : impossible de s\'inscrire, l\'événement « ' . $ev['titre'] . ' » est complet.');
    } else {
        try {
            // Le déclencheur trg_inscription_bi revérifie RG10 (cas de deux inscriptions simultanées)
            q('INSERT INTO inscription (code_etudiant, num_evenement, date_inscription) VALUES (?, ?, CURDATE())', [$code, $num]);
            flash('success', 'Vous êtes inscrit à « ' . $ev['titre'] . ' ».');
        } catch (PDOException $e) {
            flash('error', db_error($e));
        }
    }
} elseif ($action === 'annuler') {
    $insc = q('SELECT 1 FROM inscription WHERE code_etudiant = ? AND num_evenement = ?', [$code, $num])->fetch();
    if (!$insc) {
        flash('error', 'Vous n\'êtes pas inscrit à cet événement.');
    } elseif (!$ev['annulable']) {
        flash('error', 'RG11 : l\'annulation n\'est possible que jusqu\'à la veille de l\'événement (' . date_fr($ev['date_evenement']) . ').');
    } else {
        q('DELETE FROM inscription WHERE code_etudiant = ? AND num_evenement = ?', [$code, $num]);
        flash('success', 'Votre inscription à « ' . $ev['titre'] . ' » est annulée.');
    }
} else {
    flash('error', 'Action inconnue.');
}
if (db()->inTransaction()) db()->commit();
redirect('etudiant/' . $retour);
