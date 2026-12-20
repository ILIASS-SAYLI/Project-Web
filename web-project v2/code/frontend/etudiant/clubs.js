charger('etudiant/clubs.php', donnees => {
    for (const c of donnees.clubs) {
        const actions = ligne('liste', [c.nom, c.categorie, c.description, c.responsable, c.membres]);
        if (c.je_dirige) actions.textContent = 'Responsable';
        else if (c.mon_statut) actions.textContent = {acceptee:'Membre', refusee:'Refusée', 'en attente':'En attente'}[c.mon_statut];
        else bouton(actions, 'Demander l’adhésion', () => envoyer('etudiant/adherer.php', {num_club:c.num_club}));
    }
});
