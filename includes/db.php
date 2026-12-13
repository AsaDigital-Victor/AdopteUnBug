<?php
// Connexion à la base avec mysqli en mode PROCÉDURAL (pas d'objet).
require_once __DIR__ . '/../config/config.php';

mysqli_report(MYSQLI_REPORT_OFF); // on gère les erreurs nous-mêmes

$db = @mysqli_connect($CONFIG['db_host'], $CONFIG['db_user'], $CONFIG['db_pass'], $CONFIG['db_name']);

if (!$db) {
    http_response_code(500);
    echo '<h1>Base de données injoignable</h1>';
    echo '<p>Le site n\'est peut-être pas encore installé : lancez <a href="install.php">install.php</a>.</p>';
    exit;
}
mysqli_set_charset($db, 'utf8mb4');

/**
 * Exécute une requête préparée et renvoie le "statement".
 * $types : chaîne comme "isi" (i = entier, s = texte, d = décimal).
 * Toutes les valeurs venant de l'utilisateur passent par ici : pas d'injection SQL.
 */
function requete($db, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) {
        error_log('SQL prepare : ' . mysqli_error($db));
        die('Erreur interne (requête invalide).');
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        error_log('SQL execute : ' . mysqli_stmt_error($stmt));
        die('Erreur interne (exécution).');
    }
    return $stmt;
}

/** Renvoie toutes les lignes d'un SELECT sous forme de tableaux associatifs. */
function lignes($db, $sql, $types = '', $params = [])
{
    $stmt = requete($db, $sql, $types, $params);
    $res = mysqli_stmt_get_result($stmt);
    $tab = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $tab;
}

/** Renvoie une seule ligne (ou null). */
function ligne($db, $sql, $types = '', $params = [])
{
    $tab = lignes($db, $sql, $types, $params);
    return $tab[0] ?? null;
}

/** INSERT / UPDATE / DELETE : renvoie le nombre de lignes touchées. */
function executer($db, $sql, $types = '', $params = [])
{
    $stmt = requete($db, $sql, $types, $params);
    $n = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $n;
}
