# Comprendre le projet des clubs ENSAM

Commence par une action que tu peux voir à l’écran. Essaie de prévoir ce qui va changer dans MySQL, clique, puis vérifie ton hypothèse. Garde le code et le navigateur ouverts côte à côte. Les chemins ci-dessous partent du dossier extrait.

## Première séance — suivre une inscription

1. Suis installation.pdf et connecte-toi avec `amine.alaoui@ensam.ma` et `Etudiant@2026`. Choisis « Étudiant ou responsable ».
2. Ouvre Événements et recherche **Hackathon IoT**. Après un import neuf, tu vois 40 places disponibles. Dans `code/etudiant/evenements.php`, retrouve `$_GET['titre']`. GET sert ici à lire les critères dans l’adresse. La condition LIKE cherche un titre qui contient le mot saisi.
3. Dans `code/includes/evenements_ui.php`, retrouve `evenements_sql()`. La requête relie l’événement à son club et à sa salle avec JOIN. Elle soustrait les inscriptions du nombre de places. La fonction `evenement_action()` construit le bouton.
4. Clique sur **S’inscrire**. Le formulaire envoie par POST le numéro 6 et l’action inscrire à `code/etudiant/inscription.php`. Le serveur récupère le code d’Amine dans la session. Pourquoi ne demande-t-il pas ce code au navigateur ? Un autre étudiant pourrait modifier un champ caché.
5. Retrouve le test de doublon, la vérification de la date et le contrôle des places. Le verrou FOR UPDATE fait attendre une deuxième demande pendant que la première réserve la place. INSERT ajoute une ligne, puis commit confirme la transaction.
6. Retourne sur la liste. Tu dois voir 39 places. Dans la console MySQL, exécute les deux requêtes suivantes avant et après avoir annulé.

```sql
USE clubs_ensam_26;

SELECT code_etudiant, num_evenement, date_inscription, presence
FROM inscription
WHERE code_etudiant = 'E2024001' AND num_evenement = 6;

SELECT e.titre, e.nb_places, COUNT(i.code_etudiant) AS inscrits,
       e.nb_places - COUNT(i.code_etudiant) AS restantes
FROM evenement e
LEFT JOIN inscription i ON i.num_evenement = e.num_evenement
WHERE e.num_evenement = 6
GROUP BY e.num_evenement, e.titre, e.nb_places;
```

La première requête retourne une ligne puis zéro. La seconde affiche encore l’événement après annulation grâce à LEFT JOIN. COUNT porte sur le code étudiant pour ne compter que les lignes d’inscription existantes.

## Deuxième séance — lire la base

Regarde les deux premières pages de documentation.pdf, puis cherche les CREATE TABLE dans `base.sql`. Le MCD décrit les relations entre les objets. Le MLD indique comment les stocker dans les tables.

- Une clé primaire identifie une ligne. Dans inscription, il faut le couple étudiant et événement. Chacune des deux colonnes peut se répéter séparément.
- Une clé étrangère pointe vers une ligne existante. Par exemple, chaque événement désigne une salle.
- UNIQUE sur code_responsable évite qu’un étudiant dirige deux clubs. NOT NULL empêche un club sans responsable.
- Une adhésion concerne un club. Une inscription concerne un événement. Pour le vérifier, consulte la demande refusée d’Amine au Club Théâtre et observe que le contrôle d’inscription ne consulte jamais la table adhesion.
- En bas de base.sql, lis les déclencheurs. Deux réservations se chevauchent si le nouveau début précède l’ancienne fin et que la nouvelle fin suit l’ancien début. Un atelier qui finit à 11 h laisse la salle libre à 11 h.

## Troisième séance — retrouver chaque fichier

| Fichier dans code/ | Ce qu’il faut repérer |
|---|---|
| config.php | Les paramètres MySQL et le fuseau horaire du Maroc. |
| includes/init.php | db() ouvre PDO, q() prépare et exécute une requête, e() protège le HTML, require_* contrôle le rôle. |
| index.php et logout.php | La connexion, password_verify, la session et la déconnexion. Le responsable se connecte comme étudiant. |
| includes/header.php et footer.php | Le menu selon le rôle et les liens vers CSS et JavaScript. |
| css/style.css et js/script.js | L’apparence et les contrôles avant envoi. Les attributs data-* définissent les règles des champs. PHP refait les vérifications. |
| etudiant/index.php | Mon espace, avec les deux tableaux de la maquette. |
| etudiant/clubs.php et club.php | La liste et la fiche d’un club. |
| etudiant/adherer.php et adhesions.php | L’écriture de la demande puis la lecture de son statut. |
| etudiant/evenements.php, includes/evenements_ui.php, etudiant/inscription.php et inscriptions.php | La recherche, les boutons, l’opération et l’historique. |
| responsable/index.php et adhesions.php | L’entrée de l’espace club et les décisions sur les demandes. |
| responsable/evenements.php et evenement-form.php | La liste, la suppression, l’ajout et la modification des événements. |
| responsable/inscrits.php | Les personnes inscrites et leur présence après la fin. NULL signifie non renseigné, 0 absent et 1 présent. |
| responsable/sponsors.php | Les coordonnées dans sponsor et les montants par événement dans financement. |
| admin/index.php, etudiants.php, clubs.php et salles.php | Le tableau de bord, les comptes, la nomination des responsables et les capacités. |
| admin/filieres.php, categories.php et _referentiel.php | Les deux premières pages configurent un traitement commun pour les codes et libellés. |
| admin/statistiques.php | GROUP BY regroupe les lignes, COUNT les compte et SUM additionne les montants. |
| includes/pdf.php et lib/fpdf/ | Le modèle commun puis la bibliothèque externe avec ses polices et sa licence. Tu peux laisser la bibliothèque pour la fin. |
| etudiant/attestation.php, responsable/liste-inscrits.php et admin/bilan-pdf.php | Les trois requêtes, les autorisations et la mise en page des exports. |
| .htaccess | Des restrictions de lecture pour Apache. Les contrôles d’accès applicatifs restent dans PHP. |

## Quatrième séance — préparer une démonstration

1. Avec Sara, ouvre Demandes et accepte la demande d’Imane. Connecte-toi ensuite avec `imane.doukkali@ensam.ma` et `Etudiant@2026`. Vérifie que Mon espace affiche Acceptée.
2. Avec Sara, ouvre l’atelier Arduino terminé, note Nour présente et enregistre. Connecte-toi avec `nour.haddad@ensam.ma` et le même mot de passe. Télécharge son attestation.
3. Avec admin, explique pourquoi la compétition de robots reçoit 13 000 DH. Retrouve les deux lignes de financement de l’événement 4 dans base.sql. Compare le total de cet événement et celui du Club Robotique dans le bilan.
4. Essaie de réserver la même salle à la même heure pour deux événements. Explique où PHP vérifie le conflit et où MySQL le bloque aussi.

Pour chaque scénario, entraîne-toi à répondre à quatre questions. Qui peut agir ? Qu’envoie le formulaire ? Quelle règle est contrôlée ? Quelle ligne est lue ou modifiée ?

## Avant le dépôt

Remplace les six lignes modèles de equipe.txt par les vrais noms, prénoms et codes ENSAM. Teste l’installation sur un autre ordinateur. Depuis le dossier qui contient les cinq éléments, recrée le ZIP avec cette commande sous Linux.

```bash
zip -r ../clubs-ensam.zip equipe.txt code base.sql installation.pdf documentation.pdf
```

Vérifie que le ZIP contient directement les cinq éléments et que le fichier equipe.txt de l’archive a bien été actualisé.
