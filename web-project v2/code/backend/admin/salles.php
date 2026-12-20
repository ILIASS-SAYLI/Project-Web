<?php
/* Gestion des salles (RG6, RG7) */
require_once __DIR__ . '/../includes/init.php';
require_admin();

$errors = [];
$row = ['num_salle' => '', 'nom' => '', 'capacite' => ''];

if (is_post()) {
    check_csrf();
    if (post('action') === 'supprimer') {
        try {
            q('DELETE FROM salle WHERE num_salle = ?', [(int) post('num_salle')]);
            flash('success', 'Salle supprimée.');
        } catch (PDOException $e) {
            flash('error', 'Suppression impossible : des événements sont programmés dans cette salle.');
        }
        terminer();
    }

    $row = ['num_salle' => post('num_salle'), 'nom' => post('nom'), 'capacite' => post('capacite')];
    $cap = filter_var($row['capacite'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5000]]);
    if ($row['nom'] === '' || mb_strlen($row['nom']) > 50) $errors[] = 'Le nom de la salle est obligatoire (50 caractères max).';
    if ($cap === false) $errors[] = 'La capacité doit être un entier entre 1 et 5000.';

    if (!$errors && $row['num_salle'] !== '') {
        // RG7 : la nouvelle capacité doit rester suffisante pour les événements de la salle
        $max = (int) q('SELECT COALESCE(MAX(nb_places), 0) FROM evenement WHERE num_salle = ?', [(int) $row['num_salle']])->fetchColumn();
        if ($cap < $max) $errors[] = "RG7 : un événement de cette salle compte $max places ; la capacité ne peut pas être inférieure.";
    }
    if (!$errors) {
        try {
            if ($row['num_salle'] !== '') {
                q('UPDATE salle SET nom = ?, capacite = ? WHERE num_salle = ?', [$row['nom'], $cap, (int) $row['num_salle']]);
                flash('success', 'Salle modifiée.');
            } else {
                q('INSERT INTO salle (nom, capacite) VALUES (?, ?)', [$row['nom'], $cap]);
                flash('success', 'Salle ajoutée.');
            }
            terminer();
        } catch (PDOException $e) {
            $errors[] = $e->errorInfo[1] == 1062 ? 'Une salle porte déjà ce nom.' : db_error($e);
        }
    }
} elseif ($edit = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT)) {
    $row = q('SELECT num_salle, nom, capacite FROM salle WHERE num_salle = ?', [$edit])->fetch() ?: $row;
}

$salles = q('SELECT s.*, (SELECT COUNT(*) FROM evenement e WHERE e.num_salle = s.num_salle) AS nb
             FROM salle s ORDER BY s.nom')->fetchAll();

repondre(['salles' => $salles, 'row' => $row], $errors ?? []);
