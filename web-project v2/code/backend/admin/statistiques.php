<?php
/* Statistiques de l'administrateur */
require_once __DIR__ . '/../includes/init.php';
require_admin();

// Nombre d'inscriptions par filière
$parFiliere = q('SELECT f.code_filiere, f.libelle, COUNT(i.num_evenement) AS n
                 FROM filiere f
                 LEFT JOIN etudiant e ON e.code_filiere = f.code_filiere
                 LEFT JOIN inscription i ON i.code_etudiant = e.code_etudiant
                 GROUP BY f.code_filiere, f.libelle ORDER BY n DESC, f.libelle')->fetchAll();

// Nombre de clubs par catégorie
$parCategorie = q('SELECT cat.libelle, COUNT(c.num_club) AS n
                   FROM categorie cat LEFT JOIN club c ON c.code_categorie = cat.code_categorie
                   GROUP BY cat.code_categorie, cat.libelle ORDER BY n DESC, cat.libelle')->fetchAll();

// Montant total reçu par événement
$parEvenement = q('SELECT e.titre, e.date_evenement, c.nom AS club, COUNT(f.num_sponsor) AS nb_sponsors,
                          COALESCE(SUM(f.montant), 0) AS total
                   FROM evenement e JOIN club c ON c.num_club = e.num_club
                   LEFT JOIN financement f ON f.num_evenement = e.num_evenement
                   GROUP BY e.num_evenement, e.titre, e.date_evenement, c.nom
                   ORDER BY total DESC, e.date_evenement')->fetchAll();

repondre(['parFiliere' => $parFiliere, 'parCategorie' => $parCategorie, 'parEvenement' => $parEvenement], $errors ?? []);
