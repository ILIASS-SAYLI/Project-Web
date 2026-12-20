<?php
/* Statistiques de l'administrateur */
require_once __DIR__ . '/../includes/init.php';
require_admin();

// Nombre d'inscriptions par filière
$parFiliere = q('SELECT f.code_filiere, f.libelle, COUNT(i.num_evenement) AS n
                 FROM filiere f
                 LEFT JOIN etudiant e ON e.code_filiere = f.code_filiere
                 LEFT JOIN inscription i ON i.code_etudiant = e.code_etudiant
                 GROUP BY f.code_filiere, f.libelle ORDER BY n DESC, f.libelle')->fetchAll();

// Nombre de clubs par catégorie
$parCategorie = q('SELECT cat.libelle, COUNT(c.num_club) AS n
                   FROM categorie cat LEFT JOIN club c ON c.code_categorie = cat.code_categorie
                   GROUP BY cat.code_categorie, cat.libelle ORDER BY n DESC, cat.libelle')->fetchAll();

// Montant total reçu par événement
$parEvenement = q('SELECT e.titre, e.date_evenement, c.nom AS club, COUNT(f.num_sponsor) AS nb_sponsors,
                          COALESCE(SUM(f.montant), 0) AS total
                   FROM evenement e JOIN club c ON c.num_club = e.num_club
                   LEFT JOIN financement f ON f.num_evenement = e.num_evenement
                   GROUP BY e.num_evenement, e.titre, e.date_evenement, c.nom
                   ORDER BY total DESC, e.date_evenement')->fetchAll();

function bars(array $rows, string $labelKey, string $valKey, bool $accent = false, bool $money = false): void
{
    $max = max(1, ...array_map(fn($r) => (float) $r[$valKey], $rows ?: [[$valKey => 0]]));
    foreach ($rows as $r) {
        $pct = round((float) $r[$valKey] / $max * 100);
        echo '<div class="bar-row"><span>' . e($r[$labelKey]) . '</span>'
           . '<div class="bar' . ($accent ? ' accent' : '') . '"><span style="width:' . $pct . '%"></span></div>'
           . '<span class="val">' . ($money ? money($r[$valKey]) : (int) $r[$valKey]) . '</span></div>';
    }
}

$totalSponsors = array_sum(array_column($parEvenement, 'total'));
$title = 'Statistiques';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="muted">Données en temps réel</span>
    <a class="btn btn-accent" href="bilan-pdf.php" target="_blank">Bilan des clubs (PDF)</a>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Inscriptions par filière</h2>
        <?php bars($parFiliere, 'libelle', 'n'); ?>
        <p class="muted">Total : <?= array_sum(array_column($parFiliere, 'n')) ?> inscription(s)</p>
    </div>
    <div class="card">
        <h2>Clubs par catégorie</h2>
        <?php bars($parCategorie, 'libelle', 'n', true); ?>
        <p class="muted">Total : <?= array_sum(array_column($parCategorie, 'n')) ?> club(s)</p>
    </div>
</div>

<div class="card">
    <h2>Montant total reçu par événement</h2>
    <div class="table-wrap"><table>
        <tr><th>Événement</th><th>Club</th><th>Date</th><th class="num">Sponsors</th><th class="num">Montant total</th><th style="width:28%"></th></tr>
        <?php $max = max(1, ...array_map('floatval', array_column($parEvenement, 'total') ?: [0]));
        foreach ($parEvenement as $r): ?>
        <tr>
            <td><?= e($r['titre']) ?></td>
            <td><?= e($r['club']) ?></td>
            <td><?= date_fr($r['date_evenement']) ?></td>
            <td class="num"><?= $r['nb_sponsors'] ?></td>
            <td class="num"><strong><?= money($r['total']) ?></strong></td>
            <td><div class="bar"><span style="width:<?= round($r['total'] / $max * 100) ?>%"></span></div></td>
        </tr>
        <?php endforeach; ?>
        <tr><td colspan="4"><strong>Total</strong></td><td class="num"><strong><?= money($totalSponsors) ?></strong></td><td></td></tr>
    </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
