const fichier = 'responsable/sponsors.php';
charger(fichier, donnees => {
    options('num_sponsor', donnees.sponsors, 'num_sponsor', s => s.nom);
    options('num_evenement', donnees.evenements, 'num_evenement', e => e.titre + ' · ' + dateFr(e.date_evenement));
    remplir(parId('sponsor'), donnees.sp);
    for (const s of donnees.sponsors) {
        const actions = ligne('liste', [s.nom, s.telephone, s.email]);
        if (!s.modifiable) {
            actions.textContent = 'Fiche protégée';
            continue;
        }
        lien(actions, 'Modifier', '?edit=' + s.num_sponsor);
        if (!s.nb) bouton(actions, 'Supprimer', () => supprimer(fichier, {action:'supprimer_sponsor', num_sponsor:s.num_sponsor}));
    }
    for (const f of donnees.financements) {
        const actions = ligne('financements', [f.sponsor, f.titre, f.montant + ' DH']);
        bouton(actions, 'Modifier', () => {
            remplir(parId('versement'), f);
            parId('versement').scrollIntoView();
        });
        bouton(actions, 'Supprimer', () => supprimer(fichier, {action:'supprimer_financement', num_sponsor:f.num_sponsor, num_evenement:f.num_evenement}));
    }
});
function enregistrer(event, action) {
    event.preventDefault();
    const champs = new FormData(event.target);
    champs.set('action', action);
    envoyer(fichier, champs, 'sponsors.html');
}
parId('sponsor').onsubmit = event => enregistrer(event, 'sponsor');
parId('versement').onsubmit = event => enregistrer(event, 'financement');
