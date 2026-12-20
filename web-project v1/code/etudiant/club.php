<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/evenements_ui.php';
require_etudiant();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$club = $id ? q("SELECT c.*, cat.libelle AS categorie, CONCAT(r.prenom, ' ', r.nom) AS responsable,
                        (SELECT COUNT(*) FROM adhesion a WHERE a.num_club = c.num_club AND a.statut = 'acceptee') AS membres
                 FROM club c JOIN categorie cat ON cat.code_categorie = c.code_categorie
                 JOIN etudiant r ON r.code_etudiant = c.code_responsable
                 WHERE c.num_club = ?", [$id])->fetch() : null;
if (!$club) {
    flash('error', 'Club introuvable.');
    redirect('etudiant/clubs.php');
}

$evenements = q(evenements_sql() . ' WHERE e.num_club = :club AND TIMESTAMP(e.date_evenement, e.heure_debut) > NOW()
                 ORDER BY e.date_evenement, e.heure_debut', [':moi' => user()['code'], ':club' => $id])->fetchAll();

$title = $club['nom'];
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <span class="badge badge-info"><?= e($club['categorie']) ?></span>
    <p><?= nl2br(e($club['description'])) ?></p>
    <p class="muted">Responsable : <?= e($club['responsable']) ?> · <?= $club['membres'] ?> membre(s) · créé le <?= date_fr($club['date_creation']) ?></p>
</div>

<div class="card">
    <h2>Événements à venir</h2>
    <?php if (!$evenements): ?>
        <p class="empty">Ce club n'a pas d'événement à venir.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
        <tr><th>Événement</th><th>Date</th><th>Horaire</th><th>Salle</th><th>Places</th><th></th></tr>
        <?php foreach ($evenements as $ev): ?>
        <tr>
            <td><strong><?= e($ev['titre']) ?></strong></td>
            <td><?= date_fr($ev['date_evenement']) ?></td>
            <td><?= heure($ev['heure_debut']) ?> – <?= heure($ev['heure_fin']) ?></td>
            <td><?= e($ev['salle']) ?></td>
            <td><?= places_cell($ev) ?></td>
            <td class="actions"><?= evenement_action($ev, 'club.php?id=' . $id) ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>
<p><a href="clubs.php">← Retour aux clubs</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
