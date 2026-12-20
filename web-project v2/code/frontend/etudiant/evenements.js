charger('etudiant/evenements.php', donnees => {
    options('club', donnees.clubs, 'num_club', club => club.nom);
    remplir(parId('recherche'), Object.fromEntries(parametres));
    parId('recherche').elements.tous.checked = parametres.has('tous');
    for (const e of donnees.evenements) {
        const horaire = e.heure_debut.slice(0,5) + ' – ' + e.heure_fin.slice(0,5);
        const actions = ligne('liste', [e.titre, e.club, dateFr(e.date_evenement), horaire, e.salle, e.restantes]);
        if (e.inscrit && e.annulable) bouton(actions, 'Annuler', () => {
            if (confirm('Annuler cette inscription ?')) envoyer('etudiant/inscription.php', {action:'annuler', num_evenement:e.num_evenement});
        });
        else if (e.inscrit) actions.textContent = 'Inscrit';
        else if (e.passe) actions.textContent = 'Passé';
        else if (!e.restantes) actions.textContent = 'Complet';
        else bouton(actions, 'S’inscrire', () => envoyer('etudiant/inscription.php', {action:'inscrire', num_evenement:e.num_evenement}));
    }
});
