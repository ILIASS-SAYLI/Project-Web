<?php
/* Gestion des comptes étudiants (RG1, RG15) */
require_once __DIR__ . '/../includes/init.php';
require_admin();

$errors = [];
$row = ['ancien' => '', 'code_etudiant' => '', 'nom' => '', 'prenom' => '', 'email' => '', 'code_filiere' => ''];
$filieres = q('SELECT code_filiere, libelle FROM filiere ORDER BY libelle')->fetchAll();

if (is_post()) {
    check_csrf();
    if (post('action') === 'supprimer') {
        $code = post('code_etudiant');
        $dirige = q('SELECT nom FROM club WHERE code_responsable = ?', [$code])->fetchColumn();
        if ($dirige) {
            flash('error', "Suppression impossible : cet étudiant est responsable du « $dirige ». Nommez d'abord un autre responsable.");
        } else {
            q('DELETE FROM etudiant WHERE code_etudiant = ?', [$code]);
            flash('success', 'Étudiant supprimé (avec ses adhésions et inscriptions).');
        }
        redirect('admin/etudiants.php');
    }

    foreach ($row as $k => $_) $row[$k] = post($k);
    $row['code_etudiant'] = strtoupper($row['code_etudiant']);
    $row['email'] = strtolower($row['email']);
    $mdp = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['mot_de_passe2'] ?? '';
    $creation = $row['ancien'] === '';

    if (!preg_match('/^[A-Z0-9]{4,15}$/', $row['code_etudiant'])) $errors[] = 'Le code étudiant doit contenir 4 à 15 lettres ou chiffres.';
    if ($row['nom'] === '' || mb_strlen($row['nom']) > 50) $errors[] = 'Le nom est obligatoire (50 caractères max).';
    if ($row['prenom'] === '' || mb_strlen($row['prenom']) > 50) $errors[] = 'Le prénom est obligatoire (50 caractères max).';
    if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'L\'adresse e-mail est invalide.';
    if (!in_array($row['code_filiere'], array_column($filieres, 'code_filiere'), true)) $errors[] = 'Choisissez une filière (RG1).';
    if ($creation || $mdp !== '') {
        if (strlen($mdp) < 8 || !preg_match('/\d/', $mdp) || !preg_match('/[A-Za-z]/', $mdp)) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères, dont une lettre et un chiffre.';
        } elseif ($mdp !== $mdp2) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }
    }
    // RG1 : deux étudiants n'ont pas le même e-mail
    if (!$errors && q('SELECT 1 FROM etudiant WHERE email = ? AND code_etudiant <> ?', [$row['email'], $row['ancien']])->fetch()) {
        $errors[] = 'RG1 : cette adresse e-mail est déjà utilisée par un autre étudiant.';
    }
    if (!$errors && q('SELECT 1 FROM etudiant WHERE code_etudiant = ? AND code_etudiant <> ?', [$row['code_etudiant'], $row['ancien']])->fetch()) {
        $errors[] = 'Ce code étudiant existe déjà.';
    }

    if (!$errors) {
        try {
            if ($creation) {
                q('INSERT INTO etudiant (code_etudiant, nom, prenom, email, mot_de_passe, code_filiere) VALUES (?, ?, ?, ?, ?, ?)',
                  [$row['code_etudiant'], $row['nom'], $row['prenom'], $row['email'], password_hash($mdp, PASSWORD_DEFAULT), $row['code_filiere']]);
                flash('success', 'Compte de ' . $row['prenom'] . ' ' . $row['nom'] . ' créé.');
            } else {
                q('UPDATE etudiant SET code_etudiant = ?, nom = ?, prenom = ?, email = ?, code_filiere = ? WHERE code_etudiant = ?',
                  [$row['code_etudiant'], $row['nom'], $row['prenom'], $row['email'], $row['code_filiere'], $row['ancien']]);
                if ($mdp !== '') {
                    q('UPDATE etudiant SET mot_de_passe = ? WHERE code_etudiant = ?', [password_hash($mdp, PASSWORD_DEFAULT), $row['code_etudiant']]);
                }
                flash('success', 'Étudiant modifié.');
            }
            redirect('admin/etudiants.php');
        } catch (PDOException $e) {
            $errors[] = db_error($e);
        }
    }
} elseif (isset($_GET['edit'])) {
    $r = q('SELECT code_etudiant, nom, prenom, email, code_filiere FROM etudiant WHERE code_etudiant = ?', [$_GET['edit']])->fetch();
    if ($r) $row = $r + ['ancien' => $r['code_etudiant']];
}

// Liste avec recherche et filtre par filière
$rech = trim($_GET['q'] ?? '');
$fil = $_GET['filiere'] ?? '';
$sql = 'SELECT e.code_etudiant, e.nom, e.prenom, e.email, e.code_filiere, c.nom AS club_dirige,
               (SELECT COUNT(*) FROM adhesion a WHERE a.code_etudiant = e.code_etudiant AND a.statut = \'acceptee\') AS nb_clubs
        FROM etudiant e LEFT JOIN club c ON c.code_responsable = e.code_etudiant WHERE 1 = 1';
$params = [];
if ($rech !== '') {
    $sql .= ' AND (e.nom LIKE ? OR e.prenom LIKE ? OR e.email LIKE ? OR e.code_etudiant LIKE ?)';
    array_push($params, "%$rech%", "%$rech%", "%$rech%", "%$rech%");
}
if ($fil !== '') {
    $sql .= ' AND e.code_filiere = ?';
    $params[] = $fil;
}
$etudiants = q($sql . ' ORDER BY e.nom, e.prenom', $params)->fetchAll();

$title = 'Étudiants';
require __DIR__ . '/../includes/header.php';
foreach ($errors as $err) echo '<div class="alert alert-error">' . e($err) . '</div>';
?>
<div class="card">
    <h2><?= $row['ancien'] !== '' ? 'Modifier l\'étudiant ' . e($row['ancien']) : 'Créer un compte étudiant' ?></h2>
    <form method="post" class="js-validate" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="ancien" value="<?= e($row['ancien']) ?>">
        <div class="form-grid">
            <div class="field">
                <label for="code_etudiant">Code ENSAM</label>
                <input type="text" id="code_etudiant" name="code_etudiant" value="<?= e($row['code_etudiant']) ?>" maxlength="15"
                       data-required="Le code est obligatoire." data-pattern="[A-Za-z0-9]{4,15}" data-pattern-msg="4 à 15 lettres ou chiffres.">
            </div>
            <div class="field">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= e($row['nom']) ?>" maxlength="50" data-required="Le nom est obligatoire.">
            </div>
            <div class="field">
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" value="<?= e($row['prenom']) ?>" maxlength="50" data-required="Le prénom est obligatoire.">
            </div>
            <div class="field">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="<?= e($row['email']) ?>" maxlength="100"
                       data-required="L'e-mail est obligatoire." data-email="Adresse e-mail invalide.">
            </div>
            <div class="field">
                <label for="code_filiere">Filière</label>
                <select id="code_filiere" name="code_filiere" data-required="Choisissez une filière.">
                    <option value="">— Choisir —</option>
                    <?php foreach ($filieres as $f): ?>
                        <option value="<?= e($f['code_filiere']) ?>" <?= $row['code_filiere'] === $f['code_filiere'] ? 'selected' : '' ?>><?= e($f['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="mot_de_passe">Mot de passe <?= $row['ancien'] !== '' ? '<small class="muted">(vide = inchangé)</small>' : '' ?></label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password"
                       <?= $row['ancien'] === '' ? 'data-required="Le mot de passe est obligatoire."' : '' ?>
                       data-pattern="(?=.*\d)(?=.*[A-Za-z]).{8,}" data-pattern-msg="8 caractères minimum, dont une lettre et un chiffre.">
            </div>
            <div class="field">
                <label for="mot_de_passe2">Confirmation</label>
                <input type="password" id="mot_de_passe2" name="mot_de_passe2" autocomplete="new-password"
                       data-match="#mot_de_passe" data-match-msg="Les deux mots de passe ne correspondent pas.">
            </div>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $row['ancien'] !== '' ? 'Enregistrer' : 'Créer le compte' ?></button>
            <?php if ($row['ancien'] !== ''): ?><a class="btn btn-outline" href="etudiants.php">Annuler</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <form method="get" class="search-bar" style="grid-template-columns:2fr 1.4fr auto auto;margin-bottom:16px">
        <div class="field"><label for="q">Recherche</label>
            <input type="text" id="q" name="q" value="<?= e($rech) ?>" placeholder="nom, prénom, e-mail ou code"></div>
        <div class="field"><label for="filiere">Filière</label>
            <select id="filiere" name="filiere"><option value="">Toutes</option>
                <?php foreach ($filieres as $f): ?>
                    <option value="<?= e($f['code_filiere']) ?>" <?= $fil === $f['code_filiere'] ? 'selected' : '' ?>><?= e($f['code_filiere']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <button class="btn" type="submit">Filtrer</button>
        <a class="btn btn-outline" href="etudiants.php">Effacer</a>
    </form>
    <div class="table-wrap"><table>
        <tr><th>Code</th><th>Nom</th><th>Prénom</th><th>E-mail</th><th>Filière</th><th>Clubs</th><th></th></tr>
        <?php foreach ($etudiants as $et): ?>
        <tr>
            <td><?= e($et['code_etudiant']) ?></td>
            <td><?= e($et['nom']) ?></td>
            <td><?= e($et['prenom']) ?></td>
            <td><?= e($et['email']) ?></td>
            <td><?= e($et['code_filiere']) ?></td>
            <td><?= $et['nb_clubs'] ?><?= $et['club_dirige'] ? ' <span class="badge badge-info">Resp. ' . e($et['club_dirige']) . '</span>' : '' ?></td>
            <td class="actions">
                <a class="btn btn-small btn-outline" href="?edit=<?= urlencode($et['code_etudiant']) ?>">Modifier</a>
                <form method="post" data-confirm="Supprimer le compte de <?= e($et['prenom'] . ' ' . $et['nom']) ?> ?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="code_etudiant" value="<?= e($et['code_etudiant']) ?>">
                    <button class="btn btn-small btn-danger">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
