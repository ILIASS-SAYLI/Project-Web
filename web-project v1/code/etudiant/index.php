<?php
require_once __DIR__ . '/../includes/init.php';
require_etudiant();
$code = user()['code'];

$nbClubs = q("SELECT COUNT(*) FROM adhesion WHERE code_etudiant = ? AND statut = 'acceptee'", [$code])->fetchColumn();
$nbAttente = q("SELECT COUNT(*) FROM adhesion WHERE code_etudiant = ? AND statut = 'en attente'", [$code])->fetchColumn();
$nbAvenir = q('SELECT COUNT(*) FROM inscription i JOIN evenement e ON e.num_evenement = i.num_evenement
               WHERE i.code_etudiant = ? AND TIMESTAMP(e.date_evenement, e.heure_debut) > NOW()', [$code])->fetchColumn();
$nbPresent = q('SELECT COUNT(*) FROM inscription WHERE code_etudiant = ? AND presence = 1', [$code])->fetchColumn();


// Le code vient de la session. Chaque étudiant ne voit que ses propres lignes.
$demandes = q('SELECT c.nom, a.date_demande, a.statut
               FROM adhesion a JOIN club c ON c.num_club = a.num_club
               WHERE a.code_etudiant = ? ORDER BY a.date_demande DESC', [$code]);
$inscriptions = q('SELECT e.num_evenement, e.titre, e.date_evenement, i.presence,
                          TIMESTAMP(e.date_evenement, e.heure_fin) <= NOW() AS termine
                   FROM inscription i JOIN evenement e ON e.num_evenement = i.num_evenement
                   WHERE i.code_etudiant = ? ORDER BY e.date_evenement DESC', [$code]);
$statuts = ['acceptee'=>'Acceptée', 'refusee'=>'Refusée', 'en attente'=>'En attente'];
$title = 'Mon espace';
require __DIR__ . '/../includes/header.php';
?>

<div class="stats">
    <div class="stat"><b><?= $nbClubs ?></b><span>club(s) dont je suis membre</span></div>
    <div class="stat"><b><?= $nbAttente ?></b><span>demande(s) d'adhésion en attente</span></div>
    <div class="stat"><b><?= $nbAvenir ?></b><span>inscription(s) à venir</span></div>
    <div class="stat"><b><?= $nbPresent ?></b><span>attestation(s) disponible(s)</span></div>
</div>


<section class="card">
  <div class="toolbar"><h2>Mes demandes d’adhésion</h2><a href="clubs.php">Voir les clubs</a></div>
  <div class="table-wrap"><table>
    <tr><th>Club</th><th>Date de la demande</th><th>Statut</th></tr>
    <?php foreach ($demandes as $d): ?>
      <tr>
        <td><?= e($d['nom']) ?></td>
        <td><?= date_fr($d['date_demande']) ?></td>
        <td><?= $statuts[$d['statut']] ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$demandes->rowCount()): ?><p>Aucune demande pour le moment.</p><?php endif; ?>
</section>

<section class="card">
  <div class="toolbar"><h2>Mes inscriptions</h2><a href="evenements.php">Voir les événements</a></div>
  <div class="table-wrap"><table>
    <tr><th>Événement</th><th>Date</th><th>Présence</th><th>Attestation</th></tr>
    <?php foreach ($inscriptions as $i): ?>
      <tr>
        <td><?= e($i['titre']) ?></td>
        <td><?= date_fr($i['date_evenement']) ?></td>
        <td><?= match ($i['presence']) {
            1 => 'Présent', 0 => 'Absent', default => $i['termine'] ? 'Non notée' : 'À venir'
        } ?></td>
        <td>
          <?php if ($i['presence'] === 1): ?>
            <a href="attestation.php?id=<?= $i['num_evenement'] ?>">Télécharger (PDF)</a>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$inscriptions->rowCount()): ?><p>Aucune inscription pour le moment.</p><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
