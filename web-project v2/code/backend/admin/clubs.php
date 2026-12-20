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
        terminer();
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
            terminer();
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

repondre(['clubs' => $clubs, 'candidats' => $candidats, 'categories' => $categories, 'row' => $row], $errors ?? []);
