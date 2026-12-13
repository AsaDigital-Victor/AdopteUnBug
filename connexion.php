<?php
require_once __DIR__ . '/includes/auth.php';

$titre = 'Connexion';
$erreur = '';
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $u = ligne($db, 'SELECT id, pseudo, mot_de_passe FROM utilisateurs WHERE email = ?', 's', [$email]);
    if ($u && password_verify($_POST['mdp'] ?? '', $u['mot_de_passe'])) {
        session_regenerate_id(true);           // nouvelle session à chaque connexion (sécurité)
        $_SESSION['utilisateur_id'] = $u['id'];
        flash('Bon retour parmi nous, ' . $u['pseudo'] . ' !');
        rediriger('index.php');
    }
    $erreur = 'E-mail ou mot de passe incorrect.';
}

require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto" style="max-width:420px">
    <h1 class="h2 mb-4">Connexion</h1>
    <?php if ($erreur): ?><div class="alert alert-danger py-2"><?= e($erreur) ?></div><?php endif; ?>
    <form method="post" class="vstack gap-3">
        <?= csrf_champ() ?>
        <div><label class="form-label" for="email">E-mail</label>
            <input class="form-control" type="email" id="email" name="email" required value="<?= e($email) ?>"></div>
        <div><label class="form-label" for="mdp">Mot de passe</label>
            <input class="form-control" type="password" id="mdp" name="mdp" required></div>
        <button class="btn btn-rose btn-lg">Se connecter</button>
        <p class="text-center small">Pas encore de compte ? <a href="inscription.php">Inscription</a></p>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
