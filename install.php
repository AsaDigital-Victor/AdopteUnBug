<?php
// ------------------------------------------------------------
// install.php : crée la base, les tables et les données de départ.
// À lancer une fois après avoir cloné le dépôt : http://localhost/adopte-un-bug/install.php
// ------------------------------------------------------------
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/fonctions.php';

mysqli_report(MYSQLI_REPORT_OFF);
$messages = [];
$erreur = '';

// 1. Connexion au serveur MySQL (sans choisir de base pour l'instant)
$db = @mysqli_connect($CONFIG['db_host'], $CONFIG['db_user'], $CONFIG['db_pass']);
if (!$db) {
    $erreur = 'Connexion à MySQL impossible (' . mysqli_connect_error() . '). Vérifiez config/config.php ou config/config.local.php.';
}

// 2. Le site est-il déjà installé ? (la table utilisateurs existe et contient des comptes)
$deja_installe = false;
if (!$erreur && @mysqli_select_db($db, $CONFIG['db_name'])) {
    $res = mysqli_query($db, "SHOW TABLES LIKE 'utilisateurs'");
    if ($res && mysqli_num_rows($res) > 0) {
        $res = mysqli_query($db, 'SELECT COUNT(*) AS n FROM utilisateurs');
        $deja_installe = $res && mysqli_fetch_assoc($res)['n'] > 0;
    }
}

// Une réinstallation efface tout : seul un admin connecté peut la lancer.
$autorise = !$deja_installe;
if ($deja_installe && !empty($_SESSION['utilisateur_id'])) {
    $stmt = mysqli_prepare($db, 'SELECT role FROM utilisateurs WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $_SESSION['utilisateur_id']);
    mysqli_stmt_execute($stmt);
    $u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $autorise = $u && $u['role'] === 'admin';
}

$lancer = !$erreur && $autorise && $_SERVER['REQUEST_METHOD'] === 'POST';
if ($lancer) {
    csrf_verifier();
}

if ($lancer) {
    $nom_base = preg_replace('/[^a-zA-Z0-9_]/', '', $CONFIG['db_name']); // nom sûr

    $sql = [
        "CREATE DATABASE IF NOT EXISTS `$nom_base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
        "USE `$nom_base`",
        'SET FOREIGN_KEY_CHECKS = 0',
        'DROP TABLE IF EXISTS swipes, bug_langage, bugs, langages, utilisateurs',
        'SET FOREIGN_KEY_CHECKS = 1',

        "CREATE TABLE utilisateurs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pseudo VARCHAR(40) NOT NULL UNIQUE,
            email VARCHAR(190) NOT NULL UNIQUE,
            mot_de_passe VARCHAR(255) NOT NULL,
            role ENUM('adoptant','admin') NOT NULL DEFAULT 'adoptant',
            date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE langages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(40) NOT NULL UNIQUE,
            couleur CHAR(7) NOT NULL DEFAULT '#888888'
        ) ENGINE=InnoDB",

        "CREATE TABLE bugs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(60) NOT NULL,
            espece VARCHAR(60) NOT NULL,
            age INT NOT NULL DEFAULT 1,
            description TEXT NOT NULL,
            citation VARCHAR(200) NOT NULL DEFAULT '',
            gravite TINYINT NOT NULL DEFAULT 3,
            emoji VARCHAR(8) NOT NULL DEFAULT '🐛',
            couleur CHAR(7) NOT NULL DEFAULT '#ff4f8b',
            adoptant_id INT NULL,
            date_adoption DATETIME NULL,
            date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (adoptant_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
        ) ENGINE=InnoDB",

        // Relation MANY TO MANY n°1 : un bug vit dans plusieurs langages, un langage héberge plusieurs bugs
        "CREATE TABLE bug_langage (
            bug_id INT NOT NULL,
            langage_id INT NOT NULL,
            PRIMARY KEY (bug_id, langage_id),
            FOREIGN KEY (bug_id) REFERENCES bugs(id) ON DELETE CASCADE,
            FOREIGN KEY (langage_id) REFERENCES langages(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        // Relation MANY TO MANY n°2 : un utilisateur swipe plusieurs bugs, un bug est swipé par plusieurs utilisateurs
        "CREATE TABLE swipes (
            utilisateur_id INT NOT NULL,
            bug_id INT NOT NULL,
            choix ENUM('like','nope') NOT NULL,
            date_swipe DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (utilisateur_id, bug_id),
            FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
            FOREIGN KEY (bug_id) REFERENCES bugs(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
    ];

    foreach ($sql as $q) {
        if (!mysqli_query($db, $q)) {
            $erreur = 'Erreur SQL : ' . mysqli_error($db);
            break;
        }
    }

    if (!$erreur) {
        $messages[] = 'Base « ' . $nom_base . ' » et 5 tables créées.';

        // --- Langages ---
        $langages = [
            ['C', '#555555'], ['PHP', '#777bb4'], ['JavaScript', '#f1c40f'], ['Python', '#3572a5'],
            ['Java', '#b07219'], ['SQL', '#e38c00'], ['CSS', '#563d7c'], ['HTML', '#e34c26'],
        ];
        $stmt = mysqli_prepare($db, 'INSERT INTO langages (nom, couleur) VALUES (?, ?)');
        foreach ($langages as $l) {
            mysqli_stmt_bind_param($stmt, 'ss', $l[0], $l[1]);
            mysqli_stmt_execute($stmt);
        }
        $messages[] = count($langages) . ' langages ajoutés.';

        // --- Bugs à adopter : nom, espèce, âge, description, citation, gravité, emoji, couleur, langages ---
        $bugs = [
            ['Segfault', 'Erreur de segmentation', 3, "Très affectueux, il adore se glisser là où il ne devrait pas. Ne supporte pas qu'on lui donne NULL à manger.", 'Core dumped, mais heureux.', 4, '💥', '#e74c3c', ['C']],
            ['Fuitounette', 'Fuite mémoire', 2, "Discrète au début, elle prend de plus en plus de place dans votre vie. Exactement comme dans votre RAM.", "Je ne libère jamais rien, surtout pas mes émotions.", 3, '💧', '#3498db', ['C', 'Java']],
            ['Undefined', 'Variable fantôme', 5, "Personne ne sait vraiment ce qu'il est. Lui non plus.", 'undefined is not a function, et alors ?', 2, '👻', '#9b59b6', ['JavaScript']],
            ['Off-by-One', 'Erreur de borne', 7, "Arrive toujours un jour trop tôt ou un jour trop tard. Ponctualité : approximative.", "J'ai compté jusqu'à 10. Enfin, jusqu'à 11.", 2, '🔢', '#f39c12', ['C', 'Python', 'Java']],
            ['Michel', 'Boucle infinie', 12, "Très fidèle, il ne vous quittera jamais. Vraiment jamais. Prévoir Ctrl+C.", 'while(true) { je_t_aime(); }', 3, '♾️', '#1abc9c', ['C', 'PHP', 'JavaScript', 'Python']],
            ['Bobby Tables', 'Injection SQL', 9, "Charmant mais dangereux. Ne jamais le laisser parler directement à votre base de données.", "'; DROP TABLE coeurs; --", 5, '💉', '#c0392b', ['SQL', 'PHP']],
            ['Kevin', 'Conflit de merge', 1, "Né d'une dispute entre deux branches. Cherche une famille qui saura choisir.", '<<<<<<< HEAD', 3, '⚔️', '#e67e22', ['C', 'PHP', 'JavaScript', 'Python', 'Java']],
            ['Centrine', 'Div impossible à centrer', 26, "Elle veut juste être au milieu. Personne n'y est jamais arrivé du premier coup.", 'margin: auto; ...pourquoi ça marche pas ?', 1, '🎯', '#563d7c', ['CSS', 'HTML']],
            ['Tab-Tab', "Erreur d'indentation", 4, "Très à cheval sur les espaces. Fait une crise si vous mélangez tabulations et espaces.", 'IndentationError: unexpected indent (comme ta vie)', 2, '📏', '#3572a5', ['Python']],
            ['NullPointer', 'Exception', 15, "Pointe toujours vers rien, mais avec conviction.", "Je pointais vers toi, et tu n'étais pas là.", 4, '👉', '#b07219', ['Java']],
            ['Race', 'Condition de course', 3, "Imprévisible : parfois là, parfois pas. Ne se montre jamais quand vous le cherchez avec le débogueur.", 'Ça marchait sur ma machine.', 4, '🏎️', '#2ecc71', ['C', 'Java']],
            ['Heisenbug', 'Bug quantique', 99, "Disparaît dès qu'on l'observe. Idéal pour les personnes timides.", "Si tu m'observes, je n'existe plus.", 5, '🌀', '#8e44ad', ['C', 'JavaScript']],
            ['Pointvirgule', 'Erreur de syntaxe', 2, "Il ne lui manque qu'une petite chose pour être complet. Comme nous tous", "expected ';' before '}' token", 1, '❗', '#34495e', ['C', 'PHP', 'Java', 'JavaScript']],
            ['Cache-Cache', 'Bug de cache', 6, "Vous l'avez corrigé ? Il est toujours là. Faites Ctrl+F5 et priez.", "Vide ton cache, pas ton cœur.", 2, '🙈', '#16a085', ['JavaScript', 'HTML', 'CSS']],
            ['Y2K38', 'Bug du futur', 0, "Pas encore né (prévu pour 2038). Adoption anticipée possible, pour les gens prévoyants.", '2147483647 secondes et toujours là.', 5, '⏳', '#d35400', ['C', 'PHP', 'SQL']],
            ['Utf-Huit', "Problème d'encodage", 8, "Parle couramment Ã©, Ã  et Ã§. Cherche quelqu'un qui le comprenne.", 'Je tâ€™aime.', 2, '🔣', '#7f8c8d', ['PHP', 'HTML', 'SQL']],
        ];
        $stmt_bug = mysqli_prepare($db, 'INSERT INTO bugs (nom, espece, age, description, citation, gravite, emoji, couleur) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt_lien = mysqli_prepare($db, 'INSERT INTO bug_langage (bug_id, langage_id) SELECT ?, id FROM langages WHERE nom = ?');
        foreach ($bugs as $b) {
            mysqli_stmt_bind_param($stmt_bug, 'ssississ', $b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $b[6], $b[7]);
            mysqli_stmt_execute($stmt_bug);
            $bug_id = mysqli_insert_id($db);
            foreach ($b[8] as $nom_langage) {
                mysqli_stmt_bind_param($stmt_lien, 'is', $bug_id, $nom_langage);
                mysqli_stmt_execute($stmt_lien);
            }
        }
        $messages[] = count($bugs) . ' bugs placés au refuge, avec leurs langages.';

        // --- Compte administrateur ---
        $admin_mdp = 'Admin1234!';
        $hash = password_hash($admin_mdp, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($db, "INSERT INTO utilisateurs (pseudo, email, mot_de_passe, role) VALUES ('GrandDebuggeur', 'admin@adopte-un-bug.local', ?, 'admin')");
        mysqli_stmt_bind_param($stmt, 's', $hash);
        mysqli_stmt_execute($stmt);
        $messages[] = "Compte admin créé : admin@adopte-un-bug.local / $admin_mdp (changez-le !).";

        @mkdir(__DIR__ . '/logs', 0775);
        $deja_installe = true;
        session_destroy();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Installation | Adopte un Bug</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width:640px">
    <h1 class="mb-4">🐛 Installation d'Adopte un Bug</h1>

    <?php if ($erreur): ?>
        <div class="alert alert-danger"><?= e($erreur) ?></div>
    <?php endif; ?>

    <?php if ($messages): ?>
        <div class="alert alert-success">
            <ul class="mb-0"><?php foreach ($messages as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
        </div>
        <a class="btn btn-primary" href="index.php">Aller au refuge</a>
    <?php elseif (!$erreur && $autorise): ?>
        <p>Ce script va créer la base <code><?= e($CONFIG['db_name']) ?></code>, ses tables et un compte administrateur.</p>
        <?php if ($deja_installe): ?>
            <div class="alert alert-warning">Le site est déjà installé : réinstaller <strong>efface toutes les données</strong>.</div>
        <?php endif; ?>
        <form method="post">
            <?= csrf_champ() ?>
            <button class="btn btn-danger btn-lg">Lancer l'installation</button>
        </form>
    <?php elseif (!$erreur): ?>
        <div class="alert alert-info">Le site est déjà installé. Seul un administrateur connecté peut le réinstaller.</div>
        <a class="btn btn-primary" href="index.php">Aller au refuge</a>
    <?php endif; ?>
</main>
</body>
</html>
