<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/evenements_ui.php';
require_etudiant();

// Critères de recherche : titre, club, date
$titre = trim($_GET['titre'] ?? '');
$club  = filter_var($_GET['club'] ?? '', FILTER_VALIDATE_INT) ?: null;
$date  = trim($_GET['date'] ?? '');
$tous  = isset($_GET['tous']);   // inclure les événements passés

$errors = [];
if ($date !== '' && !valid_date($date)) {
    $errors[] = 'La date de recherche est invalide.';
    $date = '';
}

$where = [];
$params = [':moi' => user()['code']];
if (!$tous) {
    $where[] = 'TIMESTAMP(e.date_evenement, e.heure_debut) > NOW()';
}
if ($titre !== '') {
    $where[] = 'e.titre LIKE :titre';
    $params[':titre'] = '%' . $titre . '%';
}
if ($club) {
    $where[] = 'e.num_club = :club';
    $params[':club'] = $club;
}
if ($date !== '') {
    $where[] = 'e.date_evenement = :date';
    $params[':date'] = $date;
}
$sql = evenements_sql() . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY e.date_evenement' . ($tous ? ' DESC' : '') . ', e.heure_debut';
$evenements = q($sql, $params)->fetchAll();
$clubs = q('SELECT num_club, nom FROM club ORDER BY nom')->fetchAll();

$retour = 'evenements.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
$title = $tous ? 'Tous les événements' : 'Événements à venir';
require __DIR__ . '/../includes/header.php';
foreach ($errors as $err) echo '<div class="alert alert-error">' . e($err) . '</div>';
?>
<form class="card search-bar js-validate" method="get" novalidate>
    <div class="field">
        <label for="titre">Titre</label>
        <input type="text" id="titre" name="titre" value="<?= e($titre) ?>" placeholder="ex. robot, tournoi…">
    </div>
    <div class="field">
        <label for="club">Club</label>
        <select id="club" name="club">
            <option value="">Tous les clubs</option>
            <?php foreach ($clubs as $c): ?>
                <option value="<?= $c['num_club'] ?>" <?= $club == $c['num_club'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="date">Date</label>
        <input type="date" id="date" name="date" value="<?= e($date) ?>" data-pattern="\d{4}-\d{2}-\d{2}" data-pattern-msg="Date invalide.">
    </div>
    <label class="muted"><input type="checkbox" name="tous" value="1" <?= $tous ? 'checked' : '' ?>> Inclure les passés</label>
    <div class="form-actions">
        <button class="btn" type="submit">Rechercher</button>
        <a class="btn btn-outline" href="evenements.php">Effacer</a>
    </div>
</form>

<div class="card">
<?php if (!$evenements): ?>
    <p class="empty">Aucun événement ne correspond à votre recherche.</p>
<?php else: ?>
    <p class="muted"><?= count($evenements) ?> événement(s)</p>
    <div class="table-wrap"><table>
        <tr><th>Événement</th><th>Club</th><th>Date</th><th>Horaire</th><th>Salle</th><th>Places</th><th></th></tr>
        <?php foreach ($evenements as $ev): ?>
        <tr>
            <td><strong><?= e($ev['titre']) ?></strong></td>
            <td><a href="club.php?id=<?= $ev['num_club'] ?>"><?= e($ev['club']) ?></a></td>
            <td><?= date_fr($ev['date_evenement']) ?></td>
            <td><?= heure($ev['heure_debut']) ?> – <?= heure($ev['heure_fin']) ?></td>
            <td><?= e($ev['salle']) ?></td>
            <td><?= places_cell($ev) ?></td>
            <td class="actions"><?= evenement_action($ev, $retour) ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
