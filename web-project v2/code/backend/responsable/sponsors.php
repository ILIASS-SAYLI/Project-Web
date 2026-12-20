<?php
/* Sponsors et montants versés pour les événements du club (RG13, RG14) */
require_once __DIR__ . '/../includes/init.php';
$club = require_responsable();
$nc = $club['num_club'];

$errors = [];
$sp = ['num_sponsor' => '', 'nom' => '', 'telephone' => '', 'email' => ''];
$fin = ['num_sponsor' => '', 'num_evenement' => '', 'montant' => ''];

/** L'événement appartient-il au club du responsable ? (RG14) */
function evenement_du_club(int $num, int $nc): bool
{
    return (bool) q('SELECT 1 FROM evenement WHERE num_evenement = ? AND num_club = ?', [$num, $nc])->fetch();
}

// Verrouiller la fiche avant de contrôler les clubs qui utilisent ce sponsor.
function verifier_sponsor(int $id, int $club): void
{
    if (!q('SELECT 1 FROM sponsor WHERE num_sponsor = ? FOR UPDATE', [$id])->fetchColumn()) {
        db()->rollBack();
        repondre([], ['Sponsor introuvable.']);
    }
    if (q('SELECT 1 FROM financement f JOIN evenement e ON e.num_evenement = f.num_evenement
           WHERE f.num_sponsor = ? AND e.num_club <> ? LIMIT 1', [$id, $club])->fetchColumn()) {
        db()->rollBack();
        repondre([], ['RG14 : ce sponsor finance un autre club. Sa fiche est protégée.']);
    }
}

if (is_post()) {
    check_csrf();
    $action = post('action');

    if ($action === 'sponsor') {                      // ajout / modification d'un sponsor
        foreach ($sp as $k => $_) $sp[$k] = post($k);
        if ($sp['nom'] === '' || mb_strlen($sp['nom']) > 100) $errors[] = 'Le nom du sponsor est obligatoire (100 caractères max).';
        if (!preg_match('/^[0-9+][0-9 .\-]{7,19}$/', $sp['telephone'])) $errors[] = 'Le téléphone est invalide (8 à 20 chiffres).';
        if (!filter_var($sp['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'L\'adresse e-mail du sponsor est invalide.';
        if (!$errors) {
            try {
                if ($sp['num_sponsor'] !== '') {
                    db()->beginTransaction();
                    verifier_sponsor((int) filter_var($sp['num_sponsor'], FILTER_VALIDATE_INT), $nc);
                    q('UPDATE sponsor SET nom = ?, telephone = ?, email = ? WHERE num_sponsor = ?',
                      [$sp['nom'], $sp['telephone'], $sp['email'], (int) $sp['num_sponsor']]);
                    db()->commit();
                    flash('success', 'Sponsor modifié.');
                } else {
                    q('INSERT INTO sponsor (nom, telephone, email) VALUES (?, ?, ?)', [$sp['nom'], $sp['telephone'], $sp['email']]);
                    flash('success', 'Sponsor « ' . $sp['nom'] . ' » enregistré.');
                }
                terminer();
            } catch (PDOException $e) {
                if (db()->inTransaction()) db()->rollBack();
                $errors[] = $e->errorInfo[1] == 1062 ? 'Un sponsor porte déjà ce nom.' : db_error($e);
            }
        }
    } elseif ($action === 'financement') {            // ajout / modification d'un montant
        foreach ($fin as $k => $_) $fin[$k] = post($k);
        $s = filter_var($fin['num_sponsor'], FILTER_VALIDATE_INT);
        $ev = filter_var($fin['num_evenement'], FILTER_VALIDATE_INT);
        $m = filter_var(str_replace(',', '.', $fin['montant']), FILTER_VALIDATE_FLOAT);
        if (!$s || !q('SELECT 1 FROM sponsor WHERE num_sponsor = ?', [$s])->fetch()) $errors[] = 'Choisissez un sponsor.';
        if (!$ev || !evenement_du_club($ev, $nc)) $errors[] = 'RG14 : choisissez un événement de votre club.';
        if ($m === false || $m < 0.01 || $m > 99999999) $errors[] = 'Le montant doit être un nombre positif.';
        if (!$errors) {
            // RG13 : un seul montant par sponsor et par événement ; s'il existe, on le met à jour
            q('INSERT INTO financement (num_sponsor, num_evenement, montant) VALUES (?, ?, ?)
               ON DUPLICATE KEY UPDATE montant = VALUES(montant)', [$s, $ev, round($m, 2)]);
            flash('success', 'Montant enregistré : ' . money($m) . '.');
            terminer();
        }
    } elseif ($action === 'supprimer_financement') {
        $s = (int) filter_var(post('num_sponsor'), FILTER_VALIDATE_INT);
        $ev = (int) post('num_evenement');
        if (!evenement_du_club($ev, $nc)) {
            flash('error', 'RG14 : cet événement n\'appartient pas à votre club.');
        } else {
            q('DELETE FROM financement WHERE num_sponsor = ? AND num_evenement = ?', [$s, $ev]);
            flash('success', 'Financement supprimé.');
        }
        terminer();
    } elseif ($action === 'supprimer_sponsor') {
        $s = (int) filter_var(post('num_sponsor'), FILTER_VALIDATE_INT);
        try {
            db()->beginTransaction();
            verifier_sponsor($s, $nc);
            q('DELETE FROM sponsor WHERE num_sponsor = ?', [$s]);
            db()->commit();
            flash('success', 'Sponsor supprimé.');
        } catch (PDOException $e) {
            if (db()->inTransaction()) db()->rollBack();
            flash('error', 'Ce sponsor finance encore au moins un événement : supprimez d\'abord ses financements.');
        }
        terminer();
    }
}

// Pré-remplissage du formulaire de modification d'un sponsor
if (!is_post() && ($edit = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT))) {
    $sp = q('SELECT num_sponsor, nom, telephone, email FROM sponsor WHERE num_sponsor = ?', [$edit])->fetch() ?: $sp;
}

$sponsors = q('SELECT s.*, NOT EXISTS (
                   SELECT 1 FROM financement f JOIN evenement e ON e.num_evenement = f.num_evenement
                   WHERE f.num_sponsor = s.num_sponsor AND e.num_club <> ?
               ) AS modifiable, (SELECT COUNT(*) FROM financement f WHERE f.num_sponsor = s.num_sponsor) AS nb
               FROM sponsor s ORDER BY s.nom', [$nc])->fetchAll();
$evenements = q('SELECT num_evenement, titre, date_evenement FROM evenement WHERE num_club = ? ORDER BY date_evenement DESC', [$nc])->fetchAll();
$financements = q('SELECT f.num_sponsor, f.num_evenement, f.montant, s.nom AS sponsor, e.titre, e.date_evenement
                   FROM financement f JOIN sponsor s ON s.num_sponsor = f.num_sponsor
                   JOIN evenement e ON e.num_evenement = f.num_evenement
                   WHERE e.num_club = ? ORDER BY e.date_evenement DESC, s.nom', [$nc])->fetchAll();


repondre(['sp' => $sp, 'sponsors' => $sponsors, 'evenements' => $evenements, 'financements' => $financements], $errors ?? []);
