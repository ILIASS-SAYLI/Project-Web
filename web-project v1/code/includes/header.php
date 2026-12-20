<?php
/** @var string $title  titre de la page, défini avant l'inclusion */
$u = user();
$monClub = club_responsable();
$current = basename($_SERVER['SCRIPT_NAME']);
$dir = basename(dirname($_SERVER['SCRIPT_NAME']));
function nav_link(string $path, string $label): string
{
    global $current, $dir;
    $active = (basename(dirname('/' . $path)) === $dir && basename($path) === $current) ? ' class="active"' : '';
    return '<a href="' . url($path) . '"' . $active . '>' . $label . '</a>';
}
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? APP_NAME) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= url('assets/img/logo.png') ?>">
    <link rel="stylesheet" href="<?= url('css/style.css') ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= url('index.php') ?>">
        <img src="<?= url('assets/img/logo.png') ?>" alt="Logo de l'école">
        <span><?= e(APP_NAME) ?></span>
    </a>
    <?php if ($u): ?>
    <div class="who">
        <span><?= e($u['nom_affiche']) ?></span>
        <small><?= $u['role'] === 'admin' ? 'Administrateur' : ($monClub ? 'Responsable · ' . e($monClub['nom']) : 'Étudiant') ?></small>
        <form method="post" action="<?= url('logout.php') ?>">
            <?= csrf_field() ?><button class="btn btn-small btn-light">Déconnexion</button>
        </form>
    </div>
    <?php endif; ?>
</header>

<?php if ($u): ?>
<nav class="mainnav">
    <?php if ($u['role'] === 'admin'): ?>
        <?= nav_link('admin/index.php', 'Tableau de bord') ?>
        <?= nav_link('admin/etudiants.php', 'Étudiants') ?>
        <?= nav_link('admin/filieres.php', 'Filières') ?>
        <?= nav_link('admin/clubs.php', 'Clubs') ?>
        <?= nav_link('admin/categories.php', 'Catégories') ?>
        <?= nav_link('admin/salles.php', 'Salles') ?>
        <?= nav_link('admin/statistiques.php', 'Statistiques') ?>
    <?php else: ?>
        <?= nav_link('etudiant/index.php', 'Mon espace') ?>
        <?= nav_link('etudiant/clubs.php', 'Clubs') ?>
        <?= nav_link('etudiant/evenements.php', 'Événements') ?>
        <?= nav_link('etudiant/adhesions.php', 'Mes adhésions') ?>
        <?= nav_link('etudiant/inscriptions.php', 'Mes inscriptions') ?>
        <?php if ($monClub): ?>
            <span class="sep">Mon club</span>
            <?= nav_link('responsable/adhesions.php', 'Demandes') ?>
            <?= nav_link('responsable/evenements.php', 'Événements du club') ?>
            <?= nav_link('responsable/sponsors.php', 'Sponsors') ?>
        <?php endif; ?>
    <?php endif; ?>
</nav>
<?php endif; ?>

<main class="container">
<?php if (!empty($title) && $u): ?><h1><?= e($title) ?></h1><?php endif; ?>
<?php show_flash(); ?>
