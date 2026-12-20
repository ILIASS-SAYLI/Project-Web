// script.js : vérifier les formulaires avant de les envoyer au PHP.
//
// Chaque formulaire appelle sa fonction :  onsubmit="return verifierConnexion()"
//   - si un champ est mal rempli : on affiche un message et on renvoie false
//     (le formulaire n'est pas envoyé)
//   - si tout est bon : on renvoie true (le formulaire part vers le PHP)


// Page de connexion (index.php)
function verifierConnexion() {
  let identifiant = document.getElementById("identifiant").value;
  let motDePasse = document.getElementById("mot_de_passe").value;

  if (identifiant == "") {
    alert("Entrez votre e-mail ou votre identifiant.");
    return false;
  }
  if (motDePasse == "") {
    alert("Entrez votre mot de passe.");
    return false;
  }
  return true;
}


/*
 * Vérification des formulaires côté client.
 * Chaque formulaire de classe "js-validate" est contrôlé avant l'envoi
 * grâce à des attributs data-* posés sur les champs :
 *   data-required="message"            champ obligatoire
 *   data-email="message"               adresse e-mail valide
 *   data-pattern="regex" data-pattern-msg="message"
 *   data-minlength="n"  data-minlength-msg="message"
 *   data-min="n" / data-max="n"  data-range-msg="message"   (nombres)
 *   data-after="#id"   data-after-msg="message"   valeur > celle d'un autre champ
 *   data-future="message"              date au plus tôt aujourd'hui
 *   data-capacity="#idSelect" data-capacity-msg="message"
 *                                      nombre <= data-capacite de l'option choisie
 *   data-match="#id"   data-match-msg="message"   même valeur qu'un autre champ
 * Les mêmes contrôles sont refaits en PHP côté serveur.
 */
(function () {
    'use strict';

    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    function today() {
        var d = new Date();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var j = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + m + '-' + j;
    }

    function setError(field, msg) {
        var holder = field.closest('.field') || field.parentNode;
        var small = holder.querySelector('small.error');
        if (!small) {
            small = document.createElement('small');
            small.className = 'error';
            holder.appendChild(small);
        }
        small.textContent = msg;
        field.classList.add('invalid');
    }

    function clearError(field) {
        var holder = field.closest('.field') || field.parentNode;
        var small = holder.querySelector('small.error');
        if (small) small.remove();
        field.classList.remove('invalid');
    }

    /** Renvoie le message d'erreur du champ, ou "" s'il est valide. */
    function check(field) {
        var v = field.value.trim();
        var d = field.dataset;

        if (d.required !== undefined && v === '') return d.required || 'Ce champ est obligatoire.';
        if (v === '') return '';

        if (d.email !== undefined && !EMAIL_RE.test(v)) return d.email || 'Adresse e-mail invalide.';

        if (d.pattern && !new RegExp('^(?:' + d.pattern + ')$').test(v)) return d.patternMsg || 'Format invalide.';

        if (d.minlength && v.length < parseInt(d.minlength, 10)) {
            return d.minlengthMsg || ('Au moins ' + d.minlength + ' caractères.');
        }

        if (d.min !== undefined || d.max !== undefined) {
            var n = Number(v);
            if (isNaN(n) || (d.min !== undefined && n < Number(d.min)) || (d.max !== undefined && n > Number(d.max))) {
                return d.rangeMsg || 'Valeur hors limites.';
            }
        }

        if (d.after) {
            var other = document.querySelector(d.after);
            if (other && other.value && v <= other.value) return d.afterMsg || 'Valeur trop petite.';
        }

        if (d.future !== undefined && v < today()) return d.future || 'La date est déjà passée.';

        if (d.capacity) {
            var sel = document.querySelector(d.capacity);
            var opt = sel && sel.options[sel.selectedIndex];
            if (opt && opt.dataset.capacite && Number(v) > Number(opt.dataset.capacite)) {
                return (d.capacityMsg || 'Dépasse la capacité de la salle') + ' (' + opt.dataset.capacite + ' places).';
            }
        }

        if (d.match) {
            var ref = document.querySelector(d.match);
            if (ref && ref.value !== field.value) return d.matchMsg || 'Les valeurs ne correspondent pas.';
        }
        return '';
    }

    function validate(form) {
        var ok = true, first = null;
        form.querySelectorAll('input, select, textarea').forEach(function (f) {
            if (f.disabled || f.type === 'hidden') return;
            var msg = check(f);
            if (msg) {
                setError(f, msg);
                ok = false;
                if (!first) first = f;
            } else {
                clearError(f);
            }
        });
        if (first) first.focus();
        return ok;
    }

    document.querySelectorAll('form.js-validate').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!validate(form)) ev.preventDefault();
        });
        // Contrôle à la volée quand l'utilisateur quitte un champ
        form.querySelectorAll('input, select, textarea').forEach(function (f) {
            f.addEventListener('blur', function () {
                var msg = check(f);
                if (msg) setError(f, msg); else clearError(f);
            });
        });
    });

    // Demande de confirmation avant une action irréversible
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.dataset.confirm)) ev.preventDefault();
        });
    });
})();
