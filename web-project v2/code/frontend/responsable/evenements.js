charger('responsable/evenements.php', donnees => {
    for (const e of donnees.rows) {
        const actions = ligne('liste', [e.titre, dateFr(e.date_evenement), e.salle, e.inscrits + ' / ' + e.nb_places, e.montant + ' DH']);
        lien(actions, 'Inscrits et présences', 'inscrits.html?id=' + e.num_evenement);
        if (!e.passe) lien(actions, 'Modifier', 'evenement-form.html?id=' + e.num_evenement);
        bouton(actions, 'Supprimer', () => supprimer('responsable/evenements.php', {num_evenement:e.num_evenement}));
    }
});
