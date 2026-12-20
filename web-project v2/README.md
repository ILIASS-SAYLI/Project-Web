# Clubs ENSAM Meknès • version 2

Les trois rôles partagent une seule base MySQL. Le site utilise HTML, CSS, JavaScript et PHP sans framework.

| Dossier | À quoi sert-il ? |
|---|---|
| [code/frontend](code/frontend) | Les pages HTML, les styles, le logo et le JavaScript qui affiche les résultats. |
| [code/backend](code/backend) | Les traitements PHP, les autorisations, les requêtes et les exports PDF. |
| [database](database) | Un seul script SQL pour les tables, les contraintes et les données de test. |

Dans frontend et backend, les dossiers **etudiant**, **responsable** et **admin** se correspondent. Un responsable reste un étudiant et a aussi accès aux pages étudiantes.

## Démarrer

1. Suivre [installation.pdf](installation.pdf). Dans le dépôt, importer [database/base.sql](database/base.sql). Dans [clubs-v2.zip](clubs-v2.zip), le même fichier est directement à la racine, comme demandé dans le sujet. L’import ne se fait qu’une fois.
2. Configurer [code/backend/config.php](code/backend/config.php). Les identifiants fournis servent aux tests locaux. Garder les vrais mots de passe hors du dépôt.
3. Depuis le dossier qui contient code, exécuter `php -S 127.0.0.1:8000 -t code` et ouvrir [le site local](http://127.0.0.1:8000/). PHP et MySQL doivent fonctionner. Un double-clic sur le HTML ne lance pas PHP.

| Compte de test | Identifiant | Mot de passe |
|---|---|---|
| Étudiant | amine.alaoui@ensam.ma | Etudiant@2026 |
| Responsable | sara.bennani@ensam.ma | Etudiant@2026 |
| Administrateur | admin | Admin@2026 |

## Premier exercice • demander une adhésion

Connecte-toi avec Amine et ouvre Clubs. Cherche le Club Solidarité. Avant de cliquer, ouvre les fichiers suivants dans cet ordre.

1. [clubs.html](code/frontend/etudiant/clubs.html) contient le tableau. Le corps du tableau est vide au départ.
2. [clubs.js](code/frontend/etudiant/clubs.js) demande les clubs au serveur. La boucle crée une ligne par club et affiche le bouton si une demande est possible.
3. [clubs.php](code/backend/etudiant/clubs.php) lit les clubs et le statut de chaque demande avec SELECT. PHP transmet les résultats au navigateur au format JSON.
4. Clique sur **Demander l’adhésion**. La fonction envoyer de [commun.js](code/frontend/commun.js) transmet le numéro du club par POST à [adherer.php](code/backend/etudiant/adherer.php). Le code étudiant vient de la session.
5. Dans MySQL, vérifie la nouvelle ligne avec la requête suivante.

```sql
USE clubs_ensam_v2;
SELECT num_club, date_demande, statut
FROM adhesion
WHERE code_etudiant = 'E2024001' AND num_club = 4;
```

Le statut attendu est « en attente ». Le responsable du Club Solidarité est Hamza. Connecte-toi avec hamza.idrissi@ensam.ma et Etudiant@2026. Ouvre Demandes et accepte celle d’Amine. Relance le SELECT et explique pourquoi le statut a changé sans ajouter de ligne.

## Retrouver les autres fonctionnalités

| Action | Page HTML | Traitement PHP |
|---|---|---|
| Se connecter | [Connexion](code/frontend/connexion.html) | [Vérification](code/backend/connexion.php) |
| Suivre ses demandes et présences | [Mon espace](code/frontend/etudiant/index.html) | [Historique](code/backend/etudiant/index.php) |
| Chercher et réserver | [Événements](code/frontend/etudiant/evenements.html) | [Recherche](code/backend/etudiant/evenements.php) et [inscription](code/backend/etudiant/inscription.php) |
| Décider d’une adhésion | [Demandes](code/frontend/responsable/adhesions.html) | [Décision](code/backend/responsable/adhesions.php) |
| Réserver une salle | [Formulaire](code/frontend/responsable/evenement-form.html) | [Contrôle des horaires](code/backend/responsable/evenement-form.php) |
| Noter les présences | [Inscrits](code/frontend/responsable/inscrits.html) | [Présences](code/backend/responsable/inscrits.php) |
| Gérer les versements | [Sponsors](code/frontend/responsable/sponsors.html) | [Financements](code/backend/responsable/sponsors.php) |
| Nommer un responsable | [Clubs](code/frontend/admin/clubs.html) | [Gestion des clubs](code/backend/admin/clubs.php) |
| Calculer les totaux | [Statistiques](code/frontend/admin/statistiques.html) | [Requêtes de regroupement](code/backend/admin/statistiques.php) |

Chaque page possède un fichier JavaScript du même nom. Les fonctions communes de session, de connexion PDO et de contrôle des rôles se trouvent dans [init.php](code/backend/includes/init.php). La bibliothèque externe FPDF est fournie dans code/backend/lib.

## Avant le dépôt

Lire [documentation.pdf](documentation.pdf) pour les modèles de données et les captures. Remplacer les six lignes de [equipe.txt](equipe.txt) par les informations réelles dans la copie à remettre. Actualiser le fichier dans le ZIP et tester l’installation sur un autre ordinateur. Éviter de publier les codes étudiants dans un dépôt public.
