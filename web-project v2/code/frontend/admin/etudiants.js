const fichier = 'admin/etudiants.php';
const fiche = parId('fiche');
charger(fichier, donnees => {
    options('code_filiere', donnees.filieres, 'code_filiere', f => f.libelle);
    if (donnees.row.ancien) {
        fiche.elements.mot_de_passe.required = false;
        fiche.elements.mot_de_passe2.required = false;
        parId('aide').textContent = 'Laisser les deux mots de passe vides pour conserver le mot de passe actuel.';
    }
    remplir(fiche, donnees.row);
    for (const r of donnees.etudiants) {
        const actions = ligne('liste', [r.code_etudiant, r.nom, r.prenom, r.email, r.code_filiere, r.club_dirige]);
        lien(actions, 'Modifier', '?edit=' + encodeURIComponent(r.code_etudiant));
        bouton(actions, 'Supprimer', () => supprimer(fichier, {code_etudiant:r.code_etudiant}));
    }
});
fiche.onsubmit = event => {
    event.preventDefault();
    const mdp = fiche.elements.mot_de_passe.value;
    if (mdp !== fiche.elements.mot_de_passe2.value) return message('Les mots de passe diffèrent.');
    if (mdp && (!/[a-z]/i.test(mdp) || !/[0-9]/.test(mdp))) return message('Il faut une lettre et un chiffre.');
    envoyer(fichier, new FormData(fiche), 'etudiants.html');
};
