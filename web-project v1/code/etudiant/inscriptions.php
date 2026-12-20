<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/evenements_ui.php';
require_etudiant();

$rows = q(evenements_sql() . ', inscription i
          WHERE i.num_evenement = e.num_evenement AND i.code_etudiant = :moi2
          ORDER BY e.date_evenement DESC', [':moi' => user()['code'], ':moi2' => user()['code']])->fetchAll();
// Présence et date d'inscription
$details = [];
foreach (q('SELECT num_evenement, date_inscription, presence FROM inscription WHERE code_etudiant = ?', [user()['code']]) as $d) {
    $details[$d['num_evenement']] = $d;
}

$title = 'Mes inscriptions';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
<?php if (!$rows): ?>
    <p class="empty">Vous n'êtes inscrit à aucun événement. <a href="evenements.php">Voir les événements à venir</a></p>
<?php else: ?>
    <div class="table-wrap"><table>
        <tr><th>Événement</th><th>Club</th><th>Date</th><th>Inscrit le</th><th>Présence</th><th></th></tr>
        <?php foreach ($rows as $ev): $d = $details[$ev['num_evenement']]; ?>
        <tr>
            <td><strong><?= e($ev['titre']) ?></strong></td>
            <td><?= e($ev['club']) ?></td>
            <td><?= date_fr($ev['date_evenement']) ?> à <?= heure($ev['heure_debut']) ?></td>
            <td><?= date_fr($d['date_inscription']) ?></td>
            <td>
                <?php if ($d['presence'] === 1): ?><span class="badge badge-ok">Présent</span>
                <?php elseif ($d['presence'] === 0): ?><span class="badge badge-err">Absent</span>
                <?php elseif ($ev['passe']): ?><span class="badge badge-muted">Non notée</span>
                <?php else: ?><span class="badge badge-info">À venir</span><?php endif; ?>
            </td>
            <td class="actions">
                <?php if ($d['presence'] === 1): ?>
                    <a class="btn btn-small btn-accent" href="attestation.php?id=<?= $ev['num_evenement'] ?>" target="_blank">Attestation PDF</a>
                <?php elseif (!$ev['passe']): ?>
                    <?= $ev['annulable'] ? evenement_action($ev, 'inscriptions.php')
                                         : '<span class="muted" title="RG11">Annulation close</span>' ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
