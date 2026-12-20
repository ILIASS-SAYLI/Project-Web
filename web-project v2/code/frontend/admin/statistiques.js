function graphique(id, lignes) {
    const maximum = Math.max(1, ...lignes.map(r => r.n));
    for (const r of lignes) {
        const ligne = document.createElement('p');
        ligne.className = 'bar-row';
        const barre = document.createElement('progress');
        barre.max = maximum;
        barre.value = r.n;
        ligne.append(r.libelle, barre, String(r.n));
        parId(id).append(ligne);
    }
}
charger('admin/statistiques.php', donnees => {
    graphique('filieres', donnees.parFiliere);
    graphique('categories', donnees.parCategorie);
    for (const e of donnees.parEvenement) {
        const total = ligne('liste', [e.titre, e.club, dateFr(e.date_evenement), e.nb_sponsors]);
        total.textContent = e.total + ' DH';
    }
});
