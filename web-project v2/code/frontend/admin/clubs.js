const fichier = 'admin/clubs.php';
const fiche = parId('fiche');
charger(fichier, donnees => {
    options('code_categorie', donnees.categories, 'code_categorie', c => c.libelle);
    options('code_responsable', donnees.candidats, 'code_etudiant', e => e.prenom + ' ' + e.nom + ' · ' + e.code_etudiant);
    remplir(fiche, donnees.row);
    for (const r of donnees.clubs) {
        const actions = ligne('liste', [r.nom, r.categorie, r.responsable, r.membres, r.evenements]);
        lien(actions, 'Modifier', '?edit=' + encodeURIComponent(r.num_club));
        bouton(actions, 'Supprimer', () => supprimer(fichier, {num_club:r.num_club}));
    }
});
fiche.onsubmit = event => {
    event.preventDefault();
    
    envoyer(fichier, new FormData(fiche), 'clubs.html');
};
