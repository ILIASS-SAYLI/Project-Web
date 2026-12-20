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

/** Bouton d'action d'un événement pour l'étudiant connecté. */
function evenement_action(array $ev, string $retour): string
{
    $form = function (string $action, string $label, string $cls, string $confirm = '') use ($ev, $retour) {
        return '<form method="post" action="inscription.php"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
            . csrf_field()
            . '<input type="hidden" name="action" value="' . $action . '">'
            . '<input type="hidden" name="num_evenement" value="' . (int) $ev['num_evenement'] . '">'
            . '<input type="hidden" name="retour" value="' . e($retour) . '">'
            . '<button class="btn btn-small ' . $cls . '" type="submit">' . $label . '</button></form>';
    };

    if ($ev['inscrit']) {
        if ($ev['annulable']) {
            return $form('annuler', 'Annuler mon inscription', 'btn-danger', 'Annuler votre inscription à « ' . $ev['titre'] . ' » ?');
        }
        return '<span class="badge badge-ok">Inscrit</span>';
    }
    if ($ev['passe'])          return '<span class="badge badge-muted">Passé</span>';
    if ($ev['restantes'] <= 0) return '<span class="badge badge-err">Complet</span>';
    return $form('inscrire', "S'inscrire", 'btn-ok');
}

function places_cell(array $ev): string
{
    return $ev['restantes'] > 0
        ? (int) $ev['restantes'] . ' / ' . (int) $ev['nb_places']
        : '<span class="places-full">Complet</span>';
}
