<?php
require_once __DIR__ . '/../includes/init.php';
require_etudiant();
$code = user()['code'];

$clubs = q("SELECT c.num_club, c.nom, c.description, c.date_creation, cat.libelle AS categorie,
                   CONCAT(r.prenom, ' ', r.nom) AS responsable,
                   (SELECT COUNT(*) FROM adhesion a WHERE a.num_club = c.num_club AND a.statut = 'acceptee') AS membres,
                   (SELECT a2.statut FROM adhesion a2 WHERE a2.num_club = c.num_club AND a2.code_etudiant = ?) AS mon_statut,
                   (c.code_responsable = ?) AS je_dirige
            FROM club c
            JOIN categorie cat ON cat.code_categorie = c.code_categorie
            JOIN etudiant r ON r.code_etudiant = c.code_responsable
            ORDER BY c.nom", [$code, $code])->fetchAll();

$badges = [
    'en attente' => '<span class="badge badge-warn">Demande en attente</span>',
    'acceptee'   => '<span class="badge badge-ok">Membre</span>',
    'refusee'    => '<span class="badge badge-err">Demande refusée</span>',
];

$title = 'Les clubs';
require __DIR__ . '/../includes/header.php';
?>
<div class="card table-wrap">
  <table>
    <tr><th>Club</th><th>Catégorie</th><th>Description</th><th>Membres</th><th>Adhésion</th></tr>
    <?php foreach ($clubs as $c): ?>
    <tr>
      <td><a href="club.php?id=<?= $c['num_club'] ?>"><?= e($c['nom']) ?></a>
          <br><small><?= e($c['responsable']) ?> · <?= date_fr($c['date_creation']) ?></small></td>
      <td><?= e($c['categorie']) ?></td>
      <td><?= e($c['description']) ?></td>
      <td><?= (int) $c['membres'] ?></td>
      <td>
        <?php if ($c['je_dirige']): ?>
          <span class="badge badge-info">Responsable</span>
        <?php elseif ($c['mon_statut']): ?>
          <?= $badges[$c['mon_statut']] ?>
        <?php else: ?>
          <form action="adherer.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="num_club" value="<?= $c['num_club'] ?>">
            <button class="btn btn-small" type="submit">Demander l’adhésion</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
