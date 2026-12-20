<?php
/*
 * Gestion générique d'une table « code / libellé » (filières, catégories).
 * La page appelante définit $cfg avant d'inclure ce fichier :
 *   table, pk, singulier, pluriel, titre, usage_sql (compte des lignes liées), usage_label
 */
if (!isset($cfg)) { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/init.php';
require_admin();

$t = $cfg['table'];
$pk = $cfg['pk'];
$errors = [];
$row = ['code' => '', 'libelle' => '', 'ancien' => ''];

if (is_post()) {
    check_csrf();
    if (post('action') === 'supprimer') {
        try {
            q("DELETE FROM $t WHERE $pk = ?", [post('code')]);
            flash('success', ucfirst($cfg['singulier']) . ' supprimée.');
        } catch (PDOException $e) {
            flash('error', 'Suppression impossible : des ' . $cfg['usage_label'] . ' sont rattachés à cette ' . $cfg['singulier'] . '.');
        }
        redirect('admin/' . basename($_SERVER['SCRIPT_NAME']));
    }

    $row = ['code' => strtoupper(post('code')), 'libelle' => post('libelle'), 'ancien' => post('ancien')];
    if (!preg_match('/^[A-Z0-9]{2,10}$/', $row['code'])) $errors[] = 'Le code doit contenir 2 à 10 lettres majuscules ou chiffres.';
    if ($row['libelle'] === '' || mb_strlen($row['libelle']) > 100) $errors[] = 'Le libellé est obligatoire (100 caractères max).';
    if (!$errors) {
        try {
            if ($row['ancien'] !== '') {
                q("UPDATE $t SET $pk = ?, libelle = ? WHERE $pk = ?", [$row['code'], $row['libelle'], $row['ancien']]);
                flash('success', ucfirst($cfg['singulier']) . ' modifiée.');
            } else {
                q("INSERT INTO $t ($pk, libelle) VALUES (?, ?)", [$row['code'], $row['libelle']]);
                flash('success', ucfirst($cfg['singulier']) . ' ajoutée.');
            }
            redirect('admin/' . basename($_SERVER['SCRIPT_NAME']));
        } catch (PDOException $e) {
            $errors[] = $e->errorInfo[1] == 1062 ? 'Ce code ou ce libellé existe déjà.' : db_error($e);
        }
    }
} elseif (isset($_GET['edit'])) {
    $r = q("SELECT $pk AS code, libelle FROM $t WHERE $pk = ?", [$_GET['edit']])->fetch();
    if ($r) $row = $r + ['ancien' => $r['code']];
}

$liste = q("SELECT x.$pk AS code, x.libelle, ({$cfg['usage_sql']}) AS nb FROM $t x ORDER BY x.libelle")->fetchAll();

$title = $cfg['titre'];
require __DIR__ . '/../includes/header.php';
foreach ($errors as $err) echo '<div class="alert alert-error">' . e($err) . '</div>';
?>
<div class="grid-2">
    <div class="card">
        <div class="table-wrap"><table>
            <tr><th>Code</th><th>Libellé</th><th class="num"><?= e(ucfirst($cfg['usage_label'])) ?></th><th></th></tr>
            <?php foreach ($liste as $l): ?>
            <tr>
                <td><strong><?= e($l['code']) ?></strong></td>
                <td><?= e($l['libelle']) ?></td>
                <td class="num"><?= $l['nb'] ?></td>
                <td class="actions">
                    <a class="btn btn-small btn-outline" href="?edit=<?= urlencode($l['code']) ?>">Modifier</a>
                    <form method="post" data-confirm="Supprimer « <?= e($l['libelle']) ?> » ?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="code" value="<?= e($l['code']) ?>">
                        <button class="btn btn-small btn-danger">Supprimer</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table></div>
    </div>
    <div class="card">
        <h2><?= $row['ancien'] !== '' ? 'Modifier' : 'Ajouter' ?> une <?= e($cfg['singulier']) ?></h2>
        <form method="post" class="js-validate" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="ancien" value="<?= e($row['ancien']) ?>">
            <div class="field">
                <label for="code">Code</label>
                <input type="text" id="code" name="code" value="<?= e($row['code']) ?>" maxlength="10"
                       data-required="Le code est obligatoire." data-pattern="[A-Za-z0-9]{2,10}"
                       data-pattern-msg="2 à 10 lettres ou chiffres, sans espace.">
            </div>
            <div class="field">
                <label for="libelle">Libellé</label>
                <input type="text" id="libelle" name="libelle" value="<?= e($row['libelle']) ?>" maxlength="100"
                       data-required="Le libellé est obligatoire.">
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Enregistrer</button>
                <?php if ($row['ancien'] !== ''): ?><a class="btn btn-outline" href="?">Annuler</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
