<?php
// En-tête commun. Avant l'include, la page définit :
//   $titre  : titre de l'onglet
//   $racine : '' depuis la racine, '../' depuis admin/
$racine = $racine ?? '';
$moi = utilisateur_connecte($db);
$theme = ($_COOKIE['theme'] ?? 'clair') === 'sombre' ? 'dark' : 'light';
$page = basename($_SERVER['SCRIPT_NAME']);

function lien_nav($url, $texte, $actif)
{
    return '<li class="nav-item"><a class="nav-link' . ($actif ? ' active fw-semibold' : '') . '" href="' . e($url) . '">' . $texte . '</a></li>';
}
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Adopte un Bug') ?> | Adopte un Bug</title>
    <link href="<?= $racine ?>assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $racine ?>assets/css/style.css" rel="stylesheet">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🐛</text></svg>">
</head>
<body>
<nav class="navbar navbar-expand-md border-bottom sticky-top bg-body">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= $racine ?>index.php"><span class="logo-bug">🐛</span> Adopte un <span class="text-rose">Bug</span></a>
        <button class="navbar-toggler" type="button" id="bouton-menu" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <?= lien_nav($racine . 'index.php', 'Le refuge', $page === 'index.php' && $racine === '') ?>
                <?= lien_nav($racine . 'catalogue.php', 'Tous les bugs', $page === 'catalogue.php') ?>
                <?php if ($moi): ?>
                    <?= lien_nav($racine . 'mes_bugs.php', 'Mes adoptions', $page === 'mes_bugs.php') ?>
                <?php endif; ?>
                <?= lien_nav($racine . 'preferences.php', 'Préférences', $page === 'preferences.php') ?>
                <?php if ($moi && $moi['role'] === 'admin'): ?>
                    <?= lien_nav($racine . 'admin/index.php', '🛠️ Admin', $racine === '../') ?>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if ($moi): ?>
                    <?= lien_nav($racine . 'profil.php', '👤 ' . e($moi['pseudo']), $page === 'profil.php') ?>
                    <li class="nav-item"><a class="nav-link" href="<?= $racine ?>deconnexion.php">Déconnexion</a></li>
                <?php else: ?>
                    <?= lien_nav($racine . 'connexion.php', 'Connexion', $page === 'connexion.php') ?>
                    <li class="nav-item"><a class="btn btn-rose ms-md-2" href="<?= $racine ?>inscription.php">Créer un compte</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
<?php afficher_flash(); ?>
