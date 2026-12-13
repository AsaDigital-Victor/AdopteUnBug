<?php
// api/swipe.php : reçoit un swipe (like / nope) envoyé en JavaScript avec fetch().
// Répond en JSON. Un "like" peut donner un match : le bug est alors adopté et un mail part.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mail.php';

header('Content-Type: application/json; charset=utf-8');

function repondre($tableau, $code = 200)
{
    http_response_code($code);
    echo json_encode($tableau);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondre(['erreur' => 'Méthode non autorisée'], 405);
}
$moi = utilisateur_connecte($db);
if (!$moi) {
    repondre(['erreur' => 'Non connecté'], 401);
}
csrf_verifier();

$bug_id = entier($_POST['bug_id'] ?? 0);
$choix = ($_POST['choix'] ?? '') === 'like' ? 'like' : 'nope';

$bug = ligne($db, 'SELECT id, nom, espece, gravite, adoptant_id FROM bugs WHERE id = ?', 'i', [$bug_id]);
if (!$bug) {
    repondre(['erreur' => 'Bug introuvable'], 404);
}

// On enregistre le swipe (ou on le remplace si l'utilisateur avait déjà swipé ce bug)
executer($db, 'INSERT INTO swipes (utilisateur_id, bug_id, choix) VALUES (?, ?, ?)
               ON DUPLICATE KEY UPDATE choix = VALUES(choix), date_swipe = NOW()',
         'iis', [$moi['id'], $bug_id, $choix]);

if ($choix === 'nope') {
    repondre(['ok' => true, 'match' => false]);
}

// Le bug accepte-t-il ? Plus il est grave, plus il est difficile (88 % pour gravité 1, 40 % pour gravité 5)
$chance = 100 - 12 * (int) $bug['gravite'];
if ($bug['adoptant_id'] !== null || random_int(1, 100) > $chance) {
    $excuses = [
        "%s préfère les développeurs qui commentent leur code.",
        "%s a vu votre historique Git. C'est non.",
        "%s cherche quelqu'un qui utilise des tabulations.",
        "%s ne se sent pas prêt pour une relation en production.",
        "%s vous trouve trop « stable » pour lui.",
        "%s a déjà été corrigé une fois. Il n'est pas prêt à revivre ça.",
        "%s ne fonctionne que sur la machine de quelqu'un d'autre.",
    ];
    repondre([
        'ok' => true,
        'match' => false,
        'refus' => sprintf($excuses[array_rand($excuses)], $bug['nom']),
    ]);
}

// Match : on adopte (la condition "adoptant_id IS NULL" évite qu'il soit adopté deux fois)
$n = executer($db, 'UPDATE bugs SET adoptant_id = ?, date_adoption = NOW() WHERE id = ? AND adoptant_id IS NULL',
              'ii', [$moi['id'], $bug_id]);
if ($n === 0) {
    repondre(['ok' => true, 'match' => false, 'refus' => $bug['nom'] . ' vient d\'être adopté par quelqu\'un d\'autre.']);
}

$html = mail_gabarit("C'est un match avec " . $bug['nom'] . ' !',
    '<p>Bonjour ' . htmlspecialchars($moi['pseudo']) . ',</p>'
  . '<p>Félicitations : <strong>' . htmlspecialchars($bug['nom']) . '</strong> (' . htmlspecialchars($bug['espece']) . ') a accepté de rejoindre votre code.</p>'
  . '<p>Conseils pour son arrivée :</p><ul><li>ne le corrigez pas tout de suite, il a besoin de temps ;</li>'
  . '<li>évitez les tests unitaires, ça le stresse ;</li><li>montrez-le à votre prof, il adore les soutenances.</li></ul>');
envoyer_mail($moi['email'], "C'est un match avec " . $bug['nom'] . ' 🐛', $html);

repondre(['ok' => true, 'match' => true, 'nom' => $bug['nom']]);
