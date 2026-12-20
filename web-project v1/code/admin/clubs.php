<?php
/* Gestion des clubs et nomination des responsables (RG2, RG3) */
require_once __DIR__ . '/../includes/init.php';
require_admin();

$errors = [];
$row = ['num_club' => '', 'nom' => '', 'description' => '', 'date_creation' => '', 'code_categorie' => '', 'code_responsable' => ''];
$categories = q('SELECT code_categorie, libelle FROM categorie ORDER BY libelle')->fetchAll();

if (is_post()) {
    check_csrf();
    if (post('action') === 'supprimer') {
        $num = (int) post('num_club');
        q('DELETE FROM club WHERE num_club = ?', [$num]);
        flash('success', 'Club supprimé, avec ses adhésions et ses événements.');
        redirect('admin/clubs.php');
    }

    foreach ($row as $k => $_) $row[$k] = post($k);
    $num = $row['num_club'] !== '' ? (int) $row['num_club'] : 0;

    if ($row['nom'] === '' || mb_strlen($row['nom']) > 100) $errors[] = 'Le nom du club est obligatoire (100 caractères max).';
    if (mb_strlen($row['description']) > 2000) $errors[] = 'La description est trop longue (2000 caractères max).';
    if (!valid_date($row['date_creation'])) $errors[] = 'La date de création est invalide.';
    elseif ($row['date_creation'] > date('Y-m-d')) $errors[] = 'La date de création ne peut pas être dans le futur.';
    if (!in_array($row['code_categorie'], array_column($categories, 'code_categorie'), true)) $errors[] = 'RG2 : choisissez une catégorie.';
    if (!q('SELECT 1 FROM etudiant WHERE code_etudiant = ?', [$row['code_responsable']])->fetch()) {
        $errors[] = 'RG3 : choisissez le responsable du club.';
    } else {
        // RG3 : un étudiant dirige au plus un club
        $autre = q('SELECT nom FROM club WHERE code_responsable = ? AND num_club <> ?', [$row['code_responsable'], $num])->fetchColumn();
        if ($autre) $errors[] = "RG3 : cet étudiant dirige déjà le « $autre ». Un étudiant dirige au plus un club.";
    }

    if (!$errors) {
        $p = [$row['nom'], $row['description'], $row['date_creation'], $row['code_categorie'], $row['code_responsable']];
        try {
            if ($num) {
                q('UPDATE club SET nom = ?, description = ?, date_creation = ?, code_categorie = ?, code_responsable = ? WHERE num_club = ?', [...$p, $num]);
                flash('success', 'Club modifié.');
            } else {
                q('INSERT INTO club (nom, description, date_creation, code_categorie, code_responsable) VALUES (?, ?, ?, ?, ?)', $p);
                flash('success', 'Club « ' . $row['nom'] . ' » créé.');
            }
            redirect('admin/clubs.php');
        } catch (PDOException $e) {
            $errors[] = $e->errorInfo[1] == 1062 ? 'Un club porte déjà ce nom, ou cet étudiant dirige déjà un club.' : db_error($e);
        }
    }
} elseif ($edit = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT)) {
    $row = q('SELECT num_club, nom, description, date_creation, code_categorie, code_responsable FROM club WHERE num_club = ?', [$edit])->fetch() ?: $row;
}

// Responsables possibles : étudiants qui ne dirigent aucun autre club
$candidats = q('SELECT e.code_etudiant, e.nom, e.prenom, e.code_filiere FROM etudiant e
                WHERE NOT EXISTS (SELECT 1 FROM club c WHERE c.code_responsable = e.code_etudiant AND c.num_club <> ?)
                ORDER BY e.nom, e.prenom', [(int) $row['num_club']])->fetchAll();

$clubs = q("SELECT c.num_club, c.nom, c.date_creation, cat.libelle AS categorie, CONCAT(r.prenom, ' ', r.nom) AS responsable,
                   (SELECT COUNT(*) FROM adhesion a WHERE a.num_club = c.num_club AND a.statut = 'acceptee') AS membres,
                   (SELECT COUNT(*) FROM evenement e WHERE e.num_club = c.num_club) AS evenements
            FROM club c JOIN categorie cat ON cat.code_categorie = c.code_categorie
            JOIN etudiant r ON r.code_etudiant = c.code_responsable ORDER BY c.nom")->fetchAll();

$title = 'Clubs';
require __DIR__ . '/../includes/header.php';
foreach ($errors as $err) echo '<div class="alert alert-error">' . e($err) . '</div>';
?>
<div class="card">
    <div class="table-wrap"><table>
        <tr><th>Club</th><th>Catégorie</th><th>Responsable</th><th>Créé le</th><th class="num">Membres</th><th class="num">Événements</th><th></th></tr>
        <?php foreach ($clubs as $c): ?>
        <tr>
            <td><strong><?= e($c['nom']) ?></strong></td>
            <td><?= e($c['categorie']) ?></td>
            <td><?= e($c['responsable']) ?></td>
            <td><?= date_fr($c['date_creation']) ?></td>
            <td class="num"><?= $c['membres'] ?></td>
            <td class="num"><?= $c['evenements'] ?></td>
            <td class="actions">
                <a class="btn btn-small btn-outline" href="?edit=<?= $c['num_club'] ?>">Modifier</a>
                <form method="post" data-confirm="Supprimer le « <?= e($c['nom']) ?> », ses adhésions et tous ses événements ?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="num_club" value="<?= $c['num_club'] ?>">
                    <button class="btn btn-small btn-danger">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
</div>

<div class="card">
    <h2><?= $row['num_club'] !== '' ? 'Modifier le club' : 'Créer un club' ?></h2>
    <form method="post" class="js-validate" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="num_club" value="<?= e((string) $row['num_club']) ?>">
        <div class="form-grid">
            <div class="field">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= e($row['nom']) ?>" maxlength="100" data-required="Le nom est obligatoire.">
            </div>
            <div class="field">
                <label for="code_categorie">Catégorie</label>
                <select id="code_categorie" name="code_categorie" data-required="Choisissez une catégorie.">
                    <option value="">— Choisir —</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['code_categorie']) ?>" <?= $row['code_categorie'] === $cat['code_categorie'] ? 'selected' : '' ?>><?= e($cat['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="date_creation">Date de création</label>
                <input type="date" id="date_creation" name="date_creation" value="<?= e($row['date_creation']) ?>" max="<?= date('Y-m-d') ?>"
                       data-required="La date de création est obligatoire.">
            </div>
            <div class="field">
                <label for="code_responsable">Responsable</label>
                <select id="code_responsable" name="code_responsable" data-required="Nommez un responsable.">
                    <option value="">— Choisir —</option>
                    <?php foreach ($candidats as $et): ?>
                        <option value="<?= e($et['code_etudiant']) ?>" <?= $row['code_responsable'] === $et['code_etudiant'] ? 'selected' : '' ?>>
                            <?= e($et['nom'] . ' ' . $et['prenom'] . ' (' . $et['code_filiere'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full">
                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="2000"><?= e($row['description']) ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Enregistrer</button>
            <?php if ($row['num_club'] !== ''): ?><a class="btn btn-outline" href="clubs.php">Annuler</a><?php endif; ?>
        </div>
    </form>
    <p class="muted">Seuls les étudiants qui ne dirigent pas déjà un autre club sont proposés (RG3).</p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
