<?php
$cfg = [
    'table'       => 'categorie',
    'pk'          => 'code_categorie',
    'singulier'   => 'catégorie',
    'titre'       => 'Catégories de clubs',
    'usage_sql'   => 'SELECT COUNT(*) FROM club c WHERE c.code_categorie = x.code_categorie',
    'usage_label' => 'clubs',
];
require __DIR__ . '/_referentiel.php';
