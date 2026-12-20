// Fonctions partagées par les pages. Les chemins partent du dossier du rôle.
const backend = '../../backend/';
const parametres = new URLSearchParams(location.search);
const parId = id => document.getElementById(id);
let jeton;

function message(texte, type = 'error') {
    parId('message').className = 'alert alert-' + type;
    parId('message').textContent = texte;
    window.scrollTo(0, 0);
}

// On lit avec GET. Pour écrire, on ajoute les champs et le jeton de session.
async function requete(fichier, champs) {
    const options = {};
    if (champs) {
        champs.set('csrf', jeton);
        options.method = 'POST';
        options.body = champs;
    }
    const reponse = await fetch(backend + fichier, options);
    if (reponse.status === 401) location.replace('../connexion.html');
    if (!reponse.ok) throw new Error(reponse.status === 403 ? 'Accès refusé.' : 'Requête impossible. Rechargez la page.');
    const resultat = await reponse.json();
    jeton = resultat.csrf;
    return resultat;
}

async function charger(fichier, afficher) {
    try {
        const resultat = await requete(fichier + location.search);
        parId('nom').textContent = resultat.utilisateur.nom_affiche;
        if (resultat.club) parId('gestion').hidden = false;
        const succes = sessionStorage.getItem('succes');
        if (succes) message(succes, 'success');
        sessionStorage.removeItem('succes');
        if (resultat.erreurs.length) message(resultat.erreurs.join(' '));
        if (resultat.messages.length) return message(resultat.messages[0].msg);
        afficher(resultat.donnees);
        parId('contenu').hidden = false;
    } catch (erreur) {
        message(erreur.message);
    }
}

async function envoyer(fichier, valeurs, destination = location.href) {
    try {
        const champs = valeurs instanceof FormData ? valeurs : new URLSearchParams(valeurs);
        const resultat = await requete(fichier, champs);
        if (resultat.erreurs.length) return message(resultat.erreurs.join(' '));
        const avis = resultat.messages[0];
        if (avis && avis.type === 'error') return message(avis.msg);
        if (avis && resultat.utilisateur) sessionStorage.setItem('succes', avis.msg);
        location.assign(destination);
    } catch (erreur) {
        message(erreur.message);
    }
}

parId('sortir').onclick = () => envoyer('logout.php', {}, '../connexion.html');
window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });

// textContent garde les textes de la base séparés du code HTML.
// Les champs de formulaire conservent le format ISO de MySQL.
function dateFr(date) {
    return date.split('-').reverse().join('/');
}

function ligne(tableau, valeurs) {
    const ligne = parId(tableau).insertRow();
    for (const valeur of valeurs) ligne.insertCell().textContent = valeur ?? '—';
    return ligne.insertCell();
}

function bouton(cellule, texte, action) {
    const element = document.createElement('button');
    element.type = 'button';
    element.className = 'btn btn-small';
    element.textContent = texte;
    element.onclick = action;
    cellule.append(element, ' ');
}

function lien(cellule, texte, adresse) {
    const a = document.createElement('a');
    a.href = adresse;
    a.textContent = texte;
    cellule.append(a, ' ');
}

function remplir(formulaire, valeurs) {
    for (const [cle, valeur] of Object.entries(valeurs)) {
        const champ = formulaire.elements.namedItem(cle);
        if (champ) champ.value = valeur ?? '';
    }
}

function options(id, donnees, cle, libelle) {
    for (const objet of donnees) parId(id).add(new Option(libelle(objet), objet[cle]));
}

function supprimer(fichier, valeurs) {
    if (confirm('Confirmer la suppression et celle des données associées ?')) {
        envoyer(fichier, {action: 'supprimer', ...valeurs}, location.pathname);
    }
}
