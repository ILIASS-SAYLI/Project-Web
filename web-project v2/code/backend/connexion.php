<?php
require_once __DIR__ . '/includes/init.php';

// Déjà connecté : on envoie chacun vers son espace
if (user()) {
    terminer();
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
                terminer();
            }
        } else {
            $row = q('SELECT code_etudiant, nom, prenom, mot_de_passe FROM etudiant WHERE email = ?', [$login])->fetch();
            if ($row && password_verify($mdp, $row['mot_de_passe'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['role' => 'etudiant', 'code' => $row['code_etudiant'],
                                     'nom_affiche' => $row['prenom'] . ' ' . $row['nom']];
                terminer();
            }
        }
        $errors[] = 'Identifiant ou mot de passe incorrect.';
    }
}

repondre([], $errors ?? []);
