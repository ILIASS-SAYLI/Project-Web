<?php
/* Demandes d'adhésion au club du responsable (RG5, RG14) */
require_once __DIR__ . '/../includes/init.php';
$club = require_responsable();

if (is_post()) {
    check_csrf();
    $etu = post('code_etudiant');
    $decision = post('decision');
    if (!in_array($decision, ['acceptee', 'refusee'], true)) {
        flash('error', 'Décision invalide.');
    } else {
        // RG14 : la demande doit concerner le club du responsable
        $dem = q('SELECT statut FROM adhesion WHERE code_etudiant = ? AND num_club = ?', [$etu, $club['num_club']])->fetch();
        if (!$dem) {
            flash('error', 'Demande introuvable pour votre club.');
        } elseif ($dem['statut'] !== 'en attente') {
            flash('error', 'Cette demande a déjà été traitée.');
        } else {
            q('UPDATE adhesion SET statut = ? WHERE code_etudiant = ? AND num_club = ?', [$decision, $etu, $club['num_club']]);
            flash('success', $decision === 'acceptee' ? 'Demande acceptée : l\'étudiant est maintenant membre.' : 'Demande refusée.');
        }
    }
    redirect('responsable/adhesions.php' . (isset($_GET['statut']) ? '?statut=' . urlencode($_GET['statut']) : ''));
}

$filtre = $_GET['statut'] ?? 'en attente';
if (!in_array($filtre, ['en attente', 'acceptee', 'refusee', 'toutes'], true)) $filtre = 'en attente';

$sql = 'SELECT a.code_etudiant, et.nom, et.prenom, et.email, f.libelle AS filiere, a.date_demande, a.statut
        FROM adhesion a JOIN etudiant et ON et.code_etudiant = a.code_etudiant
        JOIN filiere f ON f.code_filiere = et.code_filiere
        WHERE a.num_club = ?';
$params = [$club['num_club']];
if ($filtre !== 'toutes') {
    $sql .= ' AND a.statut = ?';
    $params[] = $filtre;
}
$rows = q($sql . ' ORDER BY a.date_demande DESC', $params)->fetchAll();

$compte = [];
foreach (q('SELECT statut, COUNT(*) n FROM adhesion WHERE num_club = ? GROUP BY statut', [$club['num_club']]) as $r) {
    $compte[$r['statut']] = $r['n'];
}
$badges = ['en attente' => 'badge-warn', 'acceptee' => 'badge-ok', 'refusee' => 'badge-err'];
$labels = ['en attente' => 'En attente', 'acceptee' => 'Acceptées', 'refusee' => 'Refusées', 'toutes' => 'Toutes'];

$title = 'Demandes d\'adhésion · ' . $club['nom'];
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <div>
        <?php foreach ($labels as $k => $lib): ?>
            <a class="btn btn-small <?= $filtre === $k ? '' : 'btn-outline' ?>" href="?statut=<?= urlencode($k) ?>">
                <?= $lib ?><?= $k !== 'toutes' ? ' (' . ($compte[$k] ?? 0) . ')' : '' ?></a>
        <?php endforeach; ?>
    </div>
</div>
<div class="card">
<?php if (!$rows): ?>
    <p class="empty">Aucune demande dans cette catégorie.</p>
<?php else: ?>
    <div class="table-wrap"><table>
        <tr><th>Code</th><th>Étudiant</th><th>Filière</th><th>E-mail</th><th>Demande du</th><th>Statut</th><th></th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= e($r['code_etudiant']) ?></td>
            <td><?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
            <td><?= e($r['filiere']) ?></td>
            <td><?= e($r['email']) ?></td>
            <td><?= date_fr($r['date_demande']) ?></td>
            <td><span class="badge <?= $badges[$r['statut']] ?>"><?= e($r['statut']) ?></span></td>
            <td class="actions">
                <?php if ($r['statut'] === 'en attente'): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="code_etudiant" value="<?= e($r['code_etudiant']) ?>">
                    <button class="btn btn-small btn-ok" name="decision" value="acceptee">Accepter</button>
                    <button class="btn btn-small btn-danger" name="decision" value="refusee">Refuser</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
