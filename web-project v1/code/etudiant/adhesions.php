<?php
require_once __DIR__ . '/../includes/init.php';
require_etudiant();

$rows = q('SELECT c.num_club, c.nom, cat.libelle AS categorie, a.date_demande, a.statut
           FROM adhesion a JOIN club c ON c.num_club = a.num_club
           JOIN categorie cat ON cat.code_categorie = c.code_categorie
           WHERE a.code_etudiant = ? ORDER BY a.date_demande DESC', [user()['code']])->fetchAll();

$badges = [
    'en attente' => '<span class="badge badge-warn">En attente</span>',
    'acceptee'   => '<span class="badge badge-ok">Acceptée · membre</span>',
    'refusee'    => '<span class="badge badge-err">Refusée</span>',
];

$title = 'Mes demandes d\'adhésion';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
<?php if (!$rows): ?>
    <p class="empty">Vous n'avez fait aucune demande. <a href="clubs.php">Parcourir les clubs</a></p>
<?php else: ?>
    <div class="table-wrap"><table>
        <tr><th>Club</th><th>Catégorie</th><th>Date de la demande</th><th>Statut</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><a href="club.php?id=<?= $r['num_club'] ?>"><?= e($r['nom']) ?></a></td>
            <td><?= e($r['categorie']) ?></td>
            <td><?= date_fr($r['date_demande']) ?></td>
            <td><?= $badges[$r['statut']] ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
