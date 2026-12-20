const fichier = 'admin/categories.php';
const fiche = parId('fiche');
charger(fichier, donnees => {
    
    remplir(fiche, donnees.row);
    for (const r of donnees.liste) {
        const actions = ligne('liste', [r.code, r.libelle, r.nb]);
        lien(actions, 'Modifier', '?edit=' + encodeURIComponent(r.code));
        bouton(actions, 'Supprimer', () => supprimer(fichier, {code:r.code}));
    }
});
fiche.onsubmit = event => {
    event.preventDefault();
    
    envoyer(fichier, new FormData(fiche), 'categories.html');
};
