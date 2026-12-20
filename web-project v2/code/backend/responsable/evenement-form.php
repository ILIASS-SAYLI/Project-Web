<?php
/* Ajout / modification d'un événement du club (RG6, RG7, RG8, RG14) */
require_once __DIR__ . '/../includes/init.php';
$club = require_responsable();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: null;
$ev = ['titre' => '', 'date_evenement' => '', 'heure_debut' => '', 'heure_fin' => '', 'nb_places' => '', 'num_salle' => ''];
$inscrits = 0;
if ($id) {
    $ev = q('SELECT * FROM evenement WHERE num_evenement = ? AND num_club = ?', [$id, $club['num_club']])->fetch();
    if (!$ev) {
        flash('error', 'RG14 : cet événement n\'appartient pas à votre club.');
        terminer();
    }
    if (strtotime($ev['date_evenement'] . ' ' . $ev['heure_debut']) <= time()) {
        flash('error', 'Un événement déjà commencé ne peut plus être modifié.');
        terminer();
    }
    $ev['heure_debut'] = heure($ev['heure_debut']);
    $ev['heure_fin'] = heure($ev['heure_fin']);
    $inscrits = (int) q('SELECT COUNT(*) FROM inscription WHERE num_evenement = ?', [$id])->fetchColumn();
}
$salles = q('SELECT num_salle, nom, capacite FROM salle ORDER BY nom')->fetchAll();

$errors = [];
if (is_post()) {
    check_csrf();
    foreach (['titre', 'date_evenement', 'heure_debut', 'heure_fin', 'nb_places', 'num_salle'] as $k) {
        $ev[$k] = post($k);
    }

    // Vérifications côté serveur (les mêmes qu'en JavaScript)
    if ($ev['titre'] === '' || mb_strlen($ev['titre']) > 150) $errors[] = 'Le titre est obligatoire (150 caractères au maximum).';
    if (!valid_date($ev['date_evenement'])) {
        $errors[] = 'La date est invalide.';
    } elseif (valid_time($ev['heure_debut']) && strtotime($ev['date_evenement'] . ' ' . $ev['heure_debut']) <= time()) {
        $errors[] = 'Le début de l’événement doit être dans le futur.';
    }
    if (!valid_time($ev['heure_debut']) || !valid_time($ev['heure_fin'])) {
        $errors[] = 'Les heures de début et de fin sont obligatoires (format HH:MM).';
    } elseif ($ev['heure_fin'] <= $ev['heure_debut']) {
        $errors[] = 'L\'heure de fin doit être après l\'heure de début.';
    }
    $places = filter_var($ev['nb_places'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($places === false) $errors[] = 'Le nombre de places doit être un entier positif.';
    $salle = null;
    foreach ($salles as $s) if ((string) $s['num_salle'] === $ev['num_salle']) $salle = $s;
    if (!$salle) $errors[] = 'Choisissez une salle.';

    if (!$errors) {
        // RG7
        if ($places > $salle['capacite']) {
            $errors[] = "RG7 : la salle {$salle['nom']} n'a que {$salle['capacite']} places ; vous en demandez $places.";
        }
        // Les inscrits existants doivent garder leur place
        if ($id && $places < $inscrits) {
            $errors[] = "Il y a déjà $inscrits inscrit(s) : le nombre de places ne peut pas descendre en dessous.";
        }
        // RG8
        $conflit = q('SELECT e.titre, c.nom AS club, e.heure_debut, e.heure_fin FROM evenement e JOIN club c ON c.num_club = e.num_club
                      WHERE e.num_salle = ? AND e.date_evenement = ? AND e.num_evenement <> ?
                        AND ? < e.heure_fin AND ? > e.heure_debut LIMIT 1',
                     [$salle['num_salle'], $ev['date_evenement'], $id ?? 0, $ev['heure_debut'], $ev['heure_fin']])->fetch();
        if ($conflit) {
            $errors[] = "RG8 : la salle {$salle['nom']} est déjà occupée ce jour-là de " . heure($conflit['heure_debut'])
                      . ' à ' . heure($conflit['heure_fin']) . " (« {$conflit['titre']} », {$conflit['club']}).";
        }
    }

    if (!$errors) {
        $params = [$ev['titre'], $ev['date_evenement'], $ev['heure_debut'], $ev['heure_fin'], $places, $salle['num_salle']];
        try {
            db()->beginTransaction();
            // Verrou commun à toutes les réservations de cette salle.
            q('SELECT capacite FROM salle WHERE num_salle = ? FOR UPDATE', [$salle['num_salle']]);
            if ($id) {
                // Revérifier après l'attente du verrou pour éviter une modification tardive.
                $modifiable = q('SELECT 1 FROM evenement WHERE num_evenement = ? AND num_club = ?
                                 AND TIMESTAMP(date_evenement, heure_debut) > NOW()
                                 AND TIMESTAMP(?, ?) > NOW() FOR UPDATE',
                                 [$id, $club['num_club'], $ev['date_evenement'], $ev['heure_debut']])->fetchColumn();
                if (!$modifiable) {
                    db()->rollBack();
                    repondre([], ['Événement indisponible ou déjà commencé.']);
                }
                q('UPDATE evenement SET titre = ?, date_evenement = ?, heure_debut = ?, heure_fin = ?, nb_places = ?, num_salle = ?
                   WHERE num_evenement = ? AND num_club = ?', [...$params, $id, $club['num_club']]);
                flash('success', 'Événement modifié.');
            } else {
                q('INSERT INTO evenement (titre, date_evenement, heure_debut, heure_fin, nb_places, num_salle, num_club)
                   VALUES (?, ?, ?, ?, ?, ?, ?)', [...$params, $club['num_club']]);
                flash('success', 'Événement créé.');
            }
            db()->commit();
            terminer();
        } catch (PDOException $e) {
            if (db()->inTransaction()) db()->rollBack();
            $errors[] = db_error($e);   // déclencheurs RG7 / RG8 en dernier recours
        }
    }
}

repondre(['ev' => $ev, 'salles' => $salles, 'inscrits' => $inscrits], $errors ?? []);
