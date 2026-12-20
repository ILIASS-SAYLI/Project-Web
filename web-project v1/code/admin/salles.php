<?php
/* Gestion des salles (RG6, RG7) */
require_once __DIR__ . '/../includes/init.php';
require_admin();

$errors = [];
$row = ['num_salle' => '', 'nom' => '', 'capacite' => ''];

if (is_post()) {
    check_csrf();
    if (post('action') === 'supprimer') {
        try {
            q('DELETE FROM salle WHERE num_salle = ?', [(int) post('num_salle')]);
            flash('success', 'Salle supprimée.');
        } catch (PDOException $e) {
            flash('error', 'Suppression impossible : des événements sont programmés dans cette salle.');
        }
        redirect('admin/salles.php');
    }

    $row = ['num_salle' => post('num_salle'), 'nom' => post('nom'), 'capacite' => post('capacite')];
    $cap = filter_var($row['capacite'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5000]]);
    if ($row['nom'] === '' || mb_strlen($row['nom']) > 50) $errors[] = 'Le nom de la salle est obligatoire (50 caractères max).';
    if ($cap === false) $errors[] = 'La capacité doit être un entier entre 1 et 5000.';

    if (!$errors && $row['num_salle'] !== '') {
        // RG7 : la nouvelle capacité doit rester suffisante pour les événements de la salle
        $max = (int) q('SELECT COALESCE(MAX(nb_places), 0) FROM evenement WHERE num_salle = ?', [(int) $row['num_salle']])->fetchColumn();
        if ($cap < $max) $errors[] = "RG7 : un événement de cette salle compte $max places ; la capacité ne peut pas être inférieure.";
    }
    if (!$errors) {
        try {
            if ($row['num_salle'] !== '') {
                q('UPDATE salle SET nom = ?, capacite = ? WHERE num_salle = ?', [$row['nom'], $cap, (int) $row['num_salle']]);
                flash('success', 'Salle modifiée.');
            } else {
                q('INSERT INTO salle (nom, capacite) VALUES (?, ?)', [$row['nom'], $cap]);
                flash('success', 'Salle ajoutée.');
            }
            redirect('admin/salles.php');
        } catch (PDOException $e) {
            $errors[] = $e->errorInfo[1] == 1062 ? 'Une salle porte déjà ce nom.' : db_error($e);
        }
    }
} elseif ($edit = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT)) {
    $row = q('SELECT num_salle, nom, capacite FROM salle WHERE num_salle = ?', [$edit])->fetch() ?: $row;
}

$salles = q('SELECT s.*, (SELECT COUNT(*) FROM evenement e WHERE e.num_salle = s.num_salle) AS nb
             FROM salle s ORDER BY s.nom')->fetchAll();

$title = 'Salles';
require __DIR__ . '/../includes/header.php';
foreach ($errors as $err) echo '<div class="alert alert-error">' . e($err) . '</div>';
?>
<div class="grid-2">
    <div class="card">
        <div class="table-wrap"><table>
            <tr><th>Salle</th><th class="num">Capacité</th><th class="num">Événements</th><th></th></tr>
            <?php foreach ($salles as $s): ?>
            <tr>
                <td><strong><?= e($s['nom']) ?></strong></td>
                <td class="num"><?= $s['capacite'] ?></td>
                <td class="num"><?= $s['nb'] ?></td>
                <td class="actions">
                    <a class="btn btn-small btn-outline" href="?edit=<?= $s['num_salle'] ?>">Modifier</a>
                    <form method="post" data-confirm="Supprimer la salle « <?= e($s['nom']) ?> » ?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="num_salle" value="<?= $s['num_salle'] ?>">
                        <button class="btn btn-small btn-danger">Supprimer</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table></div>
    </div>
    <div class="card">
        <h2><?= $row['num_salle'] !== '' ? 'Modifier la salle' : 'Ajouter une salle' ?></h2>
        <form method="post" class="js-validate" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="num_salle" value="<?= e((string) $row['num_salle']) ?>">
            <div class="field">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= e($row['nom']) ?>" maxlength="50" data-required="Le nom est obligatoire.">
            </div>
            <div class="field">
                <label for="capacite">Capacité (places)</label>
                <input type="number" id="capacite" name="capacite" value="<?= e((string) $row['capacite']) ?>"
                       data-required="La capacité est obligatoire." data-min="1" data-max="5000"
                       data-range-msg="La capacité doit être comprise entre 1 et 5000.">
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Enregistrer</button>
                <?php if ($row['num_salle'] !== ''): ?><a class="btn btn-outline" href="salles.php">Annuler</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
