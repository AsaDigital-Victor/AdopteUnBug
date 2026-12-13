<?php
// Création d'un compte utilisateur + mail de bienvenue automatique.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mail.php';

$titre = 'Créer un compte';
$erreurs = [];
$pseudo = trim($_POST['pseudo'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $mdp = $_POST['mdp'] ?? '';
    $mdp2 = $_POST['mdp2'] ?? '';

    if (!preg_match('/^[\p{L}0-9_.-]{3,40}$/u', $pseudo)) {
        $erreurs[] = 'Pseudo : 3 à 40 caractères (lettres, chiffres, . _ -).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Adresse e-mail invalide.';
    }
    if (strlen($mdp) < 8) {
        $erreurs[] = 'Mot de passe : 8 caractères minimum (oui, même pour adopter un bug).';
    }
    if ($mdp !== $mdp2) {
        $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
    }
    if (!$erreurs && ligne($db, 'SELECT id FROM utilisateurs WHERE email = ? OR pseudo = ?', 'ss', [$email, $pseudo])) {
        $erreurs[] = 'Ce pseudo ou cet e-mail est déjà utilisé.';
    }

    if (!$erreurs) {
        executer($db, 'INSERT INTO utilisateurs (pseudo, email, mot_de_passe) VALUES (?, ?, ?)',
                 'sss', [$pseudo, $email, password_hash($mdp, PASSWORD_DEFAULT)]);
        $id = mysqli_insert_id($db);

        $html = mail_gabarit('Bienvenue au refuge, ' . $pseudo . ' !',
            '<p>Votre compte est créé. Des dizaines de bugs abandonnés n\'attendent que vous.</p>'
          . '<p>Rappel du règlement : on adopte, on chérit, on ne corrige <em>jamais</em>.</p>');
        envoyer_mail($email, 'Bienvenue sur Adopte un Bug 🐛', $html);

        session_regenerate_id(true);
        $_SESSION['utilisateur_id'] = $id;
        flash('Compte créé ! Un mail de bienvenue vous a été envoyé. À vous de swiper.');
        rediriger('index.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto" style="max-width:480px">
    <h1 class="h2 mb-4">Créer un compte</h1>
    <?php foreach ($erreurs as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="vstack gap-3">
        <?= csrf_champ() ?>
        <div><label class="form-label" for="pseudo">Pseudo</label>
            <input class="form-control" id="pseudo" name="pseudo" required maxlength="40" value="<?= e($pseudo) ?>"></div>
        <div><label class="form-label" for="email">E-mail (pour recevoir vos matchs)</label>
            <input class="form-control" type="email" id="email" name="email" required value="<?= e($email) ?>"></div>
        <div><label class="form-label" for="mdp">Mot de passe</label>
            <input class="form-control" type="password" id="mdp" name="mdp" required minlength="8"></div>
        <div><label class="form-label" for="mdp2">Confirmation</label>
            <input class="form-control" type="password" id="mdp2" name="mdp2" required minlength="8"></div>
        <button class="btn btn-rose btn-lg">Rejoindre le refuge</button>
        <p class="text-center small">Déjà un compte ? <a href="connexion.php">Connexion</a></p>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
