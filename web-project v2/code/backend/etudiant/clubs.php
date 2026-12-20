<?php
require_once __DIR__ . '/../includes/init.php';
require_etudiant();
$code = user()['code'];

$clubs = q("SELECT c.num_club, c.nom, c.description, c.date_creation, cat.libelle AS categorie,
                   CONCAT(r.prenom, ' ', r.nom) AS responsable,
                   (SELECT COUNT(*) FROM adhesion a WHERE a.num_club = c.num_club AND a.statut = 'acceptee') AS membres,
                   (SELECT a2.statut FROM adhesion a2 WHERE a2.num_club = c.num_club AND a2.code_etudiant = ?) AS mon_statut,
                   (c.code_responsable = ?) AS je_dirige
            FROM club c
            JOIN categorie cat ON cat.code_categorie = c.code_categorie
            JOIN etudiant r ON r.code_etudiant = c.code_responsable
            ORDER BY c.nom", [$code, $code])->fetchAll();

repondre(['clubs' => $clubs], $errors ?? []);
