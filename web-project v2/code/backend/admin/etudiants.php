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
        terminer();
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
            terminer();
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

repondre(['etudiants' => $etudiants, 'filieres' => $filieres, 'row' => $row], $errors ?? []);
