<?php
// Gestion des connexions et des droits d'accès.
require_once __DIR__ . '/fonctions.php';
require_once __DIR__ . '/db.php';

/** Renvoie l'utilisateur connecté (tableau) ou null. */
function utilisateur_connecte($db)
{
    if (empty($_SESSION['utilisateur_id'])) {
        return null;
    }
    static $cache = null;
    if ($cache === null) {
        $cache = ligne($db, 'SELECT id, pseudo, email, role FROM utilisateurs WHERE id = ?',
                       'i', [$_SESSION['utilisateur_id']]);
        if (!$cache) {               // compte supprimé entre-temps
            unset($_SESSION['utilisateur_id']);
        }
    }
    return $cache;
}

/** Bloque la page si personne n'est connecté. */
function exiger_connexion($db, $prefixe = '')
{
    $u = utilisateur_connecte($db);
    if (!$u) {
        flash('Connectez-vous d\'abord : les bugs ne s\'adoptent pas anonymement.', 'warning');
        rediriger($prefixe . 'connexion.php');
    }
    return $u;
}

/** Bloque la page si l'utilisateur n'est pas administrateur. */
function exiger_admin($db)
{
    $u = exiger_connexion($db, '../');
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        flash('Accès refusé : réservé aux Grands Débuggeurs (administrateurs).', 'danger');
        rediriger('../index.php');
    }
    return $u;
}
