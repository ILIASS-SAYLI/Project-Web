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
    redirect('responsable/evenements.php');
}

$rows = q('SELECT e.num_evenement, e.titre, e.date_evenement, e.heure_debut, e.heure_fin, e.nb_places, s.nom AS salle,
                  (SELECT COUNT(*) FROM inscription i WHERE i.num_evenement = e.num_evenement) AS inscrits,
                  (SELECT COALESCE(SUM(montant), 0) FROM financement f WHERE f.num_evenement = e.num_evenement) AS montant,
                  (TIMESTAMP(e.date_evenement, e.heure_debut) <= NOW()) AS passe
           FROM evenement e JOIN salle s ON s.num_salle = e.num_salle
           WHERE e.num_club = ? ORDER BY e.date_evenement DESC', [$club['num_club']])->fetchAll();

$title = 'Événements · ' . $club['nom'];
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="muted"><?= count($rows) ?> événement(s)</span>
    <a class="btn" href="evenement-form.php">+ Nouvel événement</a>
</div>
<div class="card">
<?php if (!$rows): ?>
    <p class="empty">Votre club n'a encore aucun événement.</p>
<?php else: ?>
    <div class="table-wrap"><table>
        <tr><th>Événement</th><th>Date</th><th>Horaire</th><th>Salle</th><th class="num">Inscrits</th><th class="num">Sponsors</th><th></th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><strong><?= e($r['titre']) ?></strong>
                <?= $r['passe'] ? ' <span class="badge badge-muted">Passé</span>' : '' ?>
                <?= !$r['passe'] && $r['inscrits'] >= $r['nb_places'] ? ' <span class="badge badge-err">Complet</span>' : '' ?></td>
            <td><?= date_fr($r['date_evenement']) ?></td>
            <td><?= heure($r['heure_debut']) ?> – <?= heure($r['heure_fin']) ?></td>
            <td><?= e($r['salle']) ?></td>
            <td class="num"><?= $r['inscrits'] ?> / <?= $r['nb_places'] ?></td>
            <td class="num"><?= money($r['montant']) ?></td>
            <td class="actions">
                <a class="btn btn-small" href="inscrits.php?id=<?= $r['num_evenement'] ?>">Inscrits</a>
                <a class="btn btn-small btn-outline" href="evenement-form.php?id=<?= $r['num_evenement'] ?>">Modifier</a>
                <form method="post" data-confirm="Supprimer « <?= e($r['titre']) ?> » et toutes ses inscriptions ?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="num_evenement" value="<?= $r['num_evenement'] ?>">
                    <button class="btn btn-small btn-danger" type="submit">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
