const fichier = 'responsable/inscrits.php';
charger(fichier, donnees => {
    const ev = donnees.ev;
    parId('titre').textContent = ev.titre + ' · ' + dateFr(ev.date_evenement) + ' · ' + ev.salle;
    parId('pdf').href = backend + 'responsable/liste-inscrits.php?id=' + ev.num_evenement;
    parId('valider').hidden = !ev.termine;
    for (const i of donnees.rows) {
        const cellule = ligne('liste', [i.code_etudiant, i.nom, i.prenom, i.filiere, dateFr(i.date_inscription)]);
        if (!ev.termine) {
            cellule.textContent = 'Après la fin';
            continue;
        }
        const choix = document.createElement('select');
        choix.name = 'presence[' + i.code_etudiant + ']';
        if (i.presence === null) choix.add(new Option('Non notée', ''));
        choix.add(new Option('Présent', '1'));
        choix.add(new Option('Absent', '0'));
        choix.value = i.presence ?? '';
        cellule.append(choix);
    }
});
parId('fiche').onsubmit = event => {
    event.preventDefault();
    envoyer(fichier + location.search, new FormData(event.target));
};
