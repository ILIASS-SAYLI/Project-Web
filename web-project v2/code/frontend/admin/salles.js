const fichier = 'admin/salles.php';
const fiche = parId('fiche');
charger(fichier, donnees => {
    
    remplir(fiche, donnees.row);
    for (const r of donnees.salles) {
        const actions = ligne('liste', [r.nom, r.capacite, r.nb]);
        lien(actions, 'Modifier', '?edit=' + encodeURIComponent(r.num_salle));
        bouton(actions, 'Supprimer', () => supprimer(fichier, {num_salle:r.num_salle}));
    }
});
fiche.onsubmit = event => {
    event.preventDefault();
    
    envoyer(fichier, new FormData(fiche), 'salles.html');
};
