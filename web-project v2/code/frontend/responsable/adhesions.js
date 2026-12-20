charger('responsable/adhesions.php', donnees => {
    for (const d of donnees.rows) {
        const actions = ligne('liste', [d.code_etudiant, d.nom, d.prenom, d.filiere, dateFr(d.date_demande)]);
        function decider(decision) {
            envoyer('responsable/adhesions.php', {code_etudiant:d.code_etudiant, decision});
        }
        if (d.statut === 'en attente') {
            bouton(actions, 'Accepter', () => decider('acceptee'));
            bouton(actions, 'Refuser', () => decider('refusee'));
        } else actions.textContent = d.statut === 'acceptee' ? 'Acceptée' : 'Refusée';
    }
});
