const fiche = parId('fiche');
const fichier = 'responsable/evenement-form.php';
charger(fichier, donnees => {
    options('num_salle', donnees.salles, 'num_salle', s => s.nom + ' (' + s.capacite + ' places)');
    remplir(fiche, donnees.ev);
    fiche.onsubmit = event => {
        event.preventDefault();
        const champs = new FormData(fiche);
        if (champs.get('heure_fin') <= champs.get('heure_debut')) return message('La fin doit suivre le début.');
        const salle = donnees.salles.find(s => s.num_salle == champs.get('num_salle'));
        if (Number(champs.get('nb_places')) > salle.capacite) return message('Capacité dépassée.');
        envoyer(fichier + location.search, champs, 'evenements.html');
    };
});
