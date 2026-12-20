charger('etudiant/index.php', donnees => {
    const statuts = {acceptee: 'Acceptée', refusee: 'Refusée', 'en attente': 'En attente'};
    for (const d of donnees.demandes) {
        ligne('demandes', [d.nom, dateFr(d.date_demande)]).textContent = statuts[d.statut];
    }
    for (const i of donnees.inscriptions) {
        let etat = i.termine ? 'Non notée' : 'À venir';
        if (i.presence === 1) etat = 'Présent';
        if (i.presence === 0) etat = 'Absent';
        const actions = ligne('inscriptions', [i.titre, dateFr(i.date_evenement), dateFr(i.date_inscription), etat]);
        if (i.presence === 1) lien(actions, 'Attestation PDF', backend + 'etudiant/attestation.php?id=' + i.num_evenement);
        if (i.annulable) bouton(actions, 'Annuler', () => {
            if (confirm('Annuler cette inscription ?')) envoyer('etudiant/inscription.php', {action:'annuler', num_evenement:i.num_evenement});
        });
    }
});
