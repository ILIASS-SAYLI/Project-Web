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
        redirect('responsable/evenements.php');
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
    } elseif (!$id && strtotime($ev['date_evenement'] . ' ' . $ev['heure_debut']) <= time()) {
        $errors[] = 'La date d\'un nouvel événement ne peut pas être déjà passée.';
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
                q('UPDATE evenement SET titre = ?, date_evenement = ?, heure_debut = ?, heure_fin = ?, nb_places = ?, num_salle = ?
                   WHERE num_evenement = ? AND num_club = ?', [...$params, $id, $club['num_club']]);
                flash('success', 'Événement modifié.');
            } else {
                q('INSERT INTO evenement (titre, date_evenement, heure_debut, heure_fin, nb_places, num_salle, num_club)
                   VALUES (?, ?, ?, ?, ?, ?, ?)', [...$params, $club['num_club']]);
                flash('success', 'Événement créé.');
            }
            db()->commit();
            redirect('responsable/evenements.php');
        } catch (PDOException $e) {
            if (db()->inTransaction()) db()->rollBack();
            $errors[] = db_error($e);   // déclencheurs RG7 / RG8 en dernier recours
        }
    }
}

$title = $id ? 'Modifier l\'événement' : 'Nouvel événement';
require __DIR__ . '/../includes/header.php';
foreach ($errors as $err) echo '<div class="alert alert-error">' . e($err) . '</div>';
?>
<form method="post" class="card js-validate" novalidate>
    <?= csrf_field() ?>
    <p class="muted">Club organisateur : <strong><?= e($club['nom']) ?></strong>
        <?= $id ? ' · ' . $inscrits . ' inscrit(s)' : '' ?></p>
    <div class="form-grid">
        <div class="field full">
            <label for="titre">Titre</label>
            <input type="text" id="titre" name="titre" value="<?= e($ev['titre']) ?>" maxlength="150"
                   data-required="Le titre est obligatoire.">
        </div>
        <div class="field">
            <label for="date_evenement">Date</label>
            <input type="date" id="date_evenement" name="date_evenement" value="<?= e($ev['date_evenement']) ?>"
                   data-required="La date est obligatoire." <?= $id ? '' : 'data-future="La date ne peut pas être déjà passée."' ?>>
        </div>
        <div class="field">
            <label for="heure_debut">Heure de début</label>
            <input type="time" id="heure_debut" name="heure_debut" value="<?= e($ev['heure_debut']) ?>"
                   data-required="L'heure de début est obligatoire.">
        </div>
        <div class="field">
            <label for="heure_fin">Heure de fin</label>
            <input type="time" id="heure_fin" name="heure_fin" value="<?= e($ev['heure_fin']) ?>"
                   data-required="L'heure de fin est obligatoire." data-after="#heure_debut"
                   data-after-msg="L'heure de fin doit être après l'heure de début.">
        </div>
        <div class="field">
            <label for="num_salle">Salle</label>
            <select id="num_salle" name="num_salle" data-required="Choisissez une salle.">
                <option value="">— Choisir —</option>
                <?php foreach ($salles as $s): ?>
                    <option value="<?= $s['num_salle'] ?>" data-capacite="<?= $s['capacite'] ?>"
                        <?= (string) $ev['num_salle'] === (string) $s['num_salle'] ? 'selected' : '' ?>>
                        <?= e($s['nom']) ?> (<?= $s['capacite'] ?> places)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="nb_places">Nombre de places</label>
            <input type="number" id="nb_places" name="nb_places" value="<?= e((string) $ev['nb_places']) ?>"
                   data-required="Le nombre de places est obligatoire." data-min="<?= max(1, $inscrits) ?>"
                   data-range-msg="<?= $inscrits ? "Au moins $inscrits place(s) : c'est le nombre d'inscrits." : 'Au moins 1 place.' ?>"
                   data-capacity="#num_salle" data-capacity-msg="RG7 : dépasse la capacité de la salle">
        </div>
    </div>
    <div class="form-actions">
        <button class="btn" type="submit"><?= $id ? 'Enregistrer' : 'Créer l\'événement' ?></button>
        <a class="btn btn-outline" href="evenements.php">Annuler</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
