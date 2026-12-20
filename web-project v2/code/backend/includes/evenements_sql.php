<?php
/*
 * Requête et affichage communs des événements côté étudiant.
 */

/** Colonnes communes : places restantes calculées à partir des inscriptions (RG10). */
function evenements_sql(): string
{
    return 'SELECT e.num_evenement, e.titre, e.date_evenement, e.heure_debut, e.heure_fin, e.nb_places,
                   c.num_club, c.nom AS club, s.nom AS salle,
                   e.nb_places - (SELECT COUNT(*) FROM inscription x WHERE x.num_evenement = e.num_evenement) AS restantes,
                   EXISTS (SELECT 1 FROM inscription y WHERE y.num_evenement = e.num_evenement AND y.code_etudiant = :moi) AS inscrit,
                   (TIMESTAMP(e.date_evenement, e.heure_debut) <= NOW()) AS passe,
                   (e.date_evenement > CURDATE()) AS annulable
            FROM evenement e
            JOIN club c ON c.num_club = e.num_club
            JOIN salle s ON s.num_salle = e.num_salle';
}

