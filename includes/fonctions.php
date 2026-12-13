<?php
// Fonctions utilitaires communes à toutes les pages.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Échappe un texte avant de l'afficher en HTML (anti-XSS). */
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

/** Redirige vers une autre page et arrête le script. */
function rediriger($url)
{
    header('Location: ' . $url);
    exit;
}

/** Message flash : affiché une seule fois sur la page suivante. */
function flash($message, $type = 'success')
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function afficher_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show">'
           . e($f['message'])
           . '<button type="button" class="btn-close" aria-label="Fermer"></button></div>';
    }
    unset($_SESSION['flash']);
}

/** Jeton CSRF : empêche un autre site de soumettre nos formulaires à notre place. */
function csrf_jeton()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_champ()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_jeton()) . '">';
}

function csrf_verifier()
{
    $recu = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($recu) || !hash_equals(csrf_jeton(), $recu)) {
        http_response_code(403);
        die('Jeton de sécurité invalide. Rechargez la page.');
    }
}

/** Lit un entier dans $_GET / $_POST, 0 si absent ou invalide. */
function entier($valeur)
{
    $n = filter_var($valeur, FILTER_VALIDATE_INT);
    return $n === false ? 0 : $n;
}

/** Libellé rigolo pour la gravité (1 à 5). */
function gravite_texte($g)
{
    $t = [1 => 'Inoffensif', 2 => 'Un peu collant', 3 => 'Caractériel', 4 => 'Dangereux', 5 => 'Apocalyptique'];
    return $t[(int) $g] ?? '?';
}

// ---------- Cookies ----------
// Durée par défaut : 30 jours. httponly sauf pour le thème (lu aussi en JS).

function cookie_ecrire($nom, $valeur, $jours = 30, $httponly = true)
{
    setcookie($nom, $valeur, [
        'expires'  => time() + $jours * 86400,
        'path'     => '/',
        'httponly' => $httponly,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[$nom] = $valeur; // visible tout de suite dans la page courante
}

function cookie_supprimer($nom)
{
    setcookie($nom, '', ['expires' => time() - 3600, 'path' => '/']);
    unset($_COOKIE[$nom]);
}

/** Liste des bugs récemment consultés (cookie "bugs_vus" = "3,7,1"). */
function bugs_vus()
{
    $ids = [];
    foreach (explode(',', $_COOKIE['bugs_vus'] ?? '') as $morceau) {
        $n = entier($morceau);
        if ($n > 0) {
            $ids[] = $n;
        }
    }
    return $ids;
}

function ajouter_bug_vu($id)
{
    $ids = array_diff(bugs_vus(), [$id]); // retire s'il y était déjà
    array_unshift($ids, $id);              // le met en premier
    $ids = array_slice($ids, 0, 5);        // garde les 5 derniers
    cookie_ecrire('bugs_vus', implode(',', $ids));
}
