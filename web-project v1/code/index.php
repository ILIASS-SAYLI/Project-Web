<?php
require_once __DIR__ . '/includes/init.php';

// Déjà connecté : on envoie chacun vers son espace
if (user()) {
    redirect(is_admin() ? 'admin/index.php' : 'etudiant/index.php');
}

$errors = [];
$role = $_POST['role'] ?? 'etudiant';
$login = post('identifiant');

if (is_post()) {
    check_csrf();
    $mdp = $_POST['mot_de_passe'] ?? '';
    if ($login === '') $errors[] = 'Saisissez votre identifiant.';
    if ($mdp === '')   $errors[] = 'Saisissez votre mot de passe.';
    if (!in_array($role, ['etudiant', 'admin'], true)) $errors[] = 'Type de compte invalide.';
    if ($role === 'etudiant' && $login !== '' && !filter_var($login, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'L\'identifiant d\'un étudiant est son adresse e-mail.';
    }

    if (!$errors) {
        if ($role === 'admin') {
            $row = q('SELECT identifiant, mot_de_passe FROM administrateur WHERE identifiant = ?', [$login])->fetch();
            if ($row && password_verify($mdp, $row['mot_de_passe'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['role' => 'admin', 'code' => $row['identifiant'], 'nom_affiche' => $row['identifiant']];
                redirect('admin/index.php');
            }
        } else {
            $row = q('SELECT code_etudiant, nom, prenom, mot_de_passe FROM etudiant WHERE email = ?', [$login])->fetch();
            if ($row && password_verify($mdp, $row['mot_de_passe'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['role' => 'etudiant', 'code' => $row['code_etudiant'],
                                     'nom_affiche' => $row['prenom'] . ' ' . $row['nom']];
                redirect('etudiant/index.php');
            }
        }
        $errors[] = 'Identifiant ou mot de passe incorrect.';
    }
}

$title = 'Connexion';
require __DIR__ . '/includes/header.php';
?>
<section class="connexion">
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

  <h1>Connexion</h1>

  <form class="boite" action="index.php" method="post" onsubmit="return verifierConnexion()">
    <?= csrf_field() ?>
    <label>Je suis</label>
    <select name="role">
      <option value="etudiant">Étudiant ou responsable</option>
      <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrateur</option>
    </select>

    <label>E-mail (ou identifiant pour l'administrateur)</label>
    <input type="text" id="identifiant" name="identifiant" value="<?= e($login) ?>" autocomplete="username" required>

    <label>Mot de passe</label>
    <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>

    <button type="submit">Se connecter</button>
  </form>

  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
