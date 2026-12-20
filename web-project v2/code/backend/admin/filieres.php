<?php
$cfg = [
    'table'       => 'filiere',
    'pk'          => 'code_filiere',
    'singulier'   => 'filière',
    'titre'       => 'Filières',
    'usage_sql'   => 'SELECT COUNT(*) FROM etudiant e WHERE e.code_filiere = x.code_filiere',
    'usage_label' => 'étudiants',
];
require __DIR__ . '/_referentiel.php';
