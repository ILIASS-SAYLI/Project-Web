<?php
/* Inscrits d'un événement du club et saisie des présences (RG12, RG14) */
require_once __DIR__ . '/../includes/init.php';
$club = require_responsable();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$ev = $id ? q('SELECT e.*, s.nom AS salle, (TIMESTAMP(e.date_evenement, e.heure_fin) <= NOW()) AS termine
               FROM evenement e JOIN salle s ON s.num_salle = e.num_salle
               WHERE e.num_evenement = ? AND e.num_club = ?', [$id, $club['num_club']])->fetch() : null;
if (!$ev) {
    flash('error', 'RG14 : cet événement n\'appartient pas à votre club.');
    redirect('responsable/evenements.php');
}

if (is_post()) {
    check_csrf();
    if (!$ev['termine']) {
        flash('error', 'RG12 : les présences se notent après l\'événement (fin le ' . date_fr($ev['date_evenement']) . ' à ' . heure($ev['heure_fin']) . ').');
    } else {
        $presences = $_POST['presence'] ?? [];
        $st = db()->prepare('UPDATE inscription SET presence = ? WHERE num_evenement = ? AND code_etudiant = ?');
        $n = 0;
        foreach ($presences as $code => $val) {
            if ($val === '1' || $val === '0') {
                $st->execute([(int) $val, $id, (string) $code]);
                $n += $st->rowCount();
            }
        }
        flash('success', 'Présences enregistrées.');
    }
    redirect('responsable/inscrits.php?id=' . $id);
}

$rows = q('SELECT et.code_etudiant, et.nom, et.prenom, f.libelle AS filiere, i.date_inscription, i.presence
           FROM inscription i JOIN etudiant et ON et.code_etudiant = i.code_etudiant
           JOIN filiere f ON f.code_filiere = et.code_filiere
           WHERE i.num_evenement = ? ORDER BY et.nom, et.prenom', [$id])->fetchAll();

$title = $ev['titre'];
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="muted"><?= date_fr($ev['date_evenement']) ?>, <?= heure($ev['heure_debut']) ?> – <?= heure($ev['heure_fin']) ?>
        · <?= e($ev['salle']) ?> · <?= count($rows) ?> inscrit(s) sur <?= $ev['nb_places'] ?> places</span>
    <a class="btn btn-accent" href="liste-inscrits.php?id=<?= $id ?>" target="_blank">Liste des inscrits (PDF)</a>
</div>

<?php if (!$ev['termine'] && $rows): ?>
    <div class="alert alert-info">Les présences pourront être notées après la fin de l'événement (RG12).</div>
<?php endif; ?>

<form method="post" class="card">
    <?= csrf_field() ?>
<?php if (!$rows): ?>
    <p class="empty">Aucun inscrit pour le moment.</p>
<?php else: ?>
    <div class="table-wrap"><table>
        <tr><th>Code</th><th>Nom</th><th>Prénom</th><th>Filière</th><th>Inscrit le</th><th>Présence</th></tr>
        <?php foreach ($rows as $r): $c = e($r['code_etudiant']); ?>
        <tr>
            <td><?= $c ?></td>
            <td><?= e($r['nom']) ?></td>
            <td><?= e($r['prenom']) ?></td>
            <td><?= e($r['filiere']) ?></td>
            <td><?= date_fr($r['date_inscription']) ?></td>
            <td>
                <?php if ($ev['termine']): ?>
                    <label><input type="radio" name="presence[<?= $c ?>]" value="1" <?= $r['presence'] === 1 ? 'checked' : '' ?>> Présent</label>
                    &nbsp;
                    <label><input type="radio" name="presence[<?= $c ?>]" value="0" <?= $r['presence'] === 0 ? 'checked' : '' ?>> Absent</label>
                <?php else: ?>
                    <span class="badge badge-info">À venir</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php if ($ev['termine']): ?>
        <div class="form-actions" style="margin-top:16px"><button class="btn" type="submit">Enregistrer les présences</button></div>
    <?php endif; ?>
<?php endif; ?>
</form>
<p><a href="evenements.php">← Retour aux événements du club</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
