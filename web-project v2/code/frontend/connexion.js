const formulaire = document.querySelector('form');
const message = document.querySelector('#message');
let jeton;

// La première visite crée la session. Le deuxième appel vérifie les identifiants.
async function connexion(options) {
    try {
        const reponse = await fetch(formulaire.action, options);
        const resultat = await reponse.json();
        if (resultat.utilisateur) {
            location.replace(resultat.utilisateur.role === 'admin'
                ? 'admin/statistiques.html' : 'etudiant/index.html');
            return;
        }
        jeton = resultat.csrf;
        message.textContent = resultat.erreurs.join(' ');
        formulaire.querySelector('button').disabled = false;
    } catch {
        message.textContent = 'Connexion impossible. Vérifiez PHP et MySQL.';
    }
}

formulaire.onsubmit = function (event) {
    event.preventDefault();
    const champs = new FormData(formulaire);
    if (champs.get('role') === 'etudiant' && !champs.get('identifiant').includes('@')) {
        message.textContent = 'Saisissez votre adresse e-mail.';
        return;
    }
    champs.set('csrf', jeton);
    connexion({method: 'POST', body: champs});
};
connexion();
