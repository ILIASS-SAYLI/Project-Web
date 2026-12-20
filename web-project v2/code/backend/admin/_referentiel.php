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
        terminer();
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
            terminer();
        } catch (PDOException $e) {
            $errors[] = $e->errorInfo[1] == 1062 ? 'Ce code ou ce libellé existe déjà.' : db_error($e);
        }
    }
} elseif (isset($_GET['edit'])) {
    $r = q("SELECT $pk AS code, libelle FROM $t WHERE $pk = ?", [$_GET['edit']])->fetch();
    if ($r) $row = $r + ['ancien' => $r['code']];
}

$liste = q("SELECT x.$pk AS code, x.libelle, ({$cfg['usage_sql']}) AS nb FROM $t x ORDER BY x.libelle")->fetchAll();

repondre(['liste' => $liste, 'row' => $row], $errors ?? []);
