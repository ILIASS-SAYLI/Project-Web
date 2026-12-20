<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$c = q("SELECT (SELECT COUNT(*) FROM etudiant) AS etudiants,
               (SELECT COUNT(*) FROM club) AS clubs,
               (SELECT COUNT(*) FROM evenement WHERE TIMESTAMP(date_evenement, heure_debut) > NOW()) AS a_venir,
               (SELECT COUNT(*) FROM inscription) AS inscriptions,
               (SELECT COUNT(*) FROM adhesion WHERE statut = 'en attente') AS attente,
               (SELECT COALESCE(SUM(montant), 0) FROM financement) AS sponsors")->fetch();

$prochains = q('SELECT e.titre, e.date_evenement, e.heure_debut, c.nom AS club, s.nom AS salle, e.nb_places,
                       (SELECT COUNT(*) FROM inscription i WHERE i.num_evenement = e.num_evenement) AS inscrits
                FROM evenement e JOIN club c ON c.num_club = e.num_club JOIN salle s ON s.num_salle = e.num_salle
                WHERE TIMESTAMP(e.date_evenement, e.heure_debut) > NOW()
                ORDER BY e.date_evenement, e.heure_debut LIMIT 6')->fetchAll();

$title = 'Tableau de bord';
require __DIR__ . '/../includes/header.php';
?>
<div class="stats">
    <div class="stat"><b><?= $c['etudiants'] ?></b><span>étudiants</span></div>
    <div class="stat"><b><?= $c['clubs'] ?></b><span>clubs</span></div>
    <div class="stat"><b><?= $c['a_venir'] ?></b><span>événements à venir</span></div>
    <div class="stat"><b><?= $c['inscriptions'] ?></b><span>inscriptions</span></div>
    <div class="stat"><b><?= $c['attente'] ?></b><span>adhésions en attente</span></div>
    <div class="stat"><b><?= money($c['sponsors']) ?></b><span>reçus des sponsors</span></div>
</div>

<div class="card">
    <div class="toolbar">
        <h2>Prochains événements</h2>
        <div>
            <a class="btn btn-outline btn-small" href="statistiques.php">Statistiques</a>
            <a class="btn btn-accent btn-small" href="bilan-pdf.php" target="_blank">Bilan des clubs (PDF)</a>
        </div>
    </div>
    <div class="table-wrap"><table>
        <tr><th>Événement</th><th>Club</th><th>Date</th><th>Salle</th><th class="num">Inscrits</th></tr>
        <?php foreach ($prochains as $p): ?>
        <tr>
            <td><?= e($p['titre']) ?></td>
            <td><?= e($p['club']) ?></td>
            <td><?= date_fr($p['date_evenement']) ?> à <?= heure($p['heure_debut']) ?></td>
            <td><?= e($p['salle']) ?></td>
            <td class="num"><?= $p['inscrits'] ?> / <?= $p['nb_places'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
