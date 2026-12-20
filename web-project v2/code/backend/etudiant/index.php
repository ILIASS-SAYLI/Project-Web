<?php
require_once __DIR__ . '/../includes/init.php';
require_etudiant();
$code = user()['code'];

// Le code vient de la session. Chaque étudiant ne voit que ses propres lignes.
$demandes = q('SELECT c.nom, a.date_demande, a.statut
               FROM adhesion a JOIN club c ON c.num_club = a.num_club
               WHERE a.code_etudiant = ? ORDER BY a.date_demande DESC', [$code])->fetchAll();
$inscriptions = q('SELECT e.num_evenement, e.titre, e.date_evenement, i.date_inscription, e.date_evenement > CURDATE() AS annulable, i.presence,
                          TIMESTAMP(e.date_evenement, e.heure_fin) <= NOW() AS termine
                   FROM inscription i JOIN evenement e ON e.num_evenement = i.num_evenement
                   WHERE i.code_etudiant = ? ORDER BY e.date_evenement DESC', [$code])->fetchAll();

repondre(['demandes' => $demandes, 'inscriptions' => $inscriptions], $errors ?? []);
