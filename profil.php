<?php
// Profil : modifier son pseudo / mot de passe, et SUPPRIMER son compte.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mail.php';

$moi = exiger_connexion($db);
$titre = 'Mon profil';
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $compte = ligne($db, 'SELECT mot_de_passe FROM utilisateurs WHERE id = ?', 'i', [$moi['id']]);
    $mdp_ok = password_verify($_POST['mdp_actuel'] ?? '', $compte['mot_de_passe']);

    if ($action === 'pseudo') {
        $pseudo = trim($_POST['pseudo'] ?? '');
        if (!preg_match('/^[\p{L}0-9_.-]{3,40}$/u', $pseudo)) {
            flash('Pseudo invalide (3 à 40 caractères).', 'danger');
        } elseif (ligne($db, 'SELECT id FROM utilisateurs WHERE pseudo = ? AND id <> ?', 'si', [$pseudo, $moi['id']])) {
            flash('Ce pseudo est déjà pris.', 'danger');
        } else {
            executer($db, 'UPDATE utilisateurs SET pseudo = ? WHERE id = ?', 'si', [$pseudo, $moi['id']]);
            flash('Pseudo modifié.');
        }
    } elseif ($action === 'mdp') {
        $nouveau = $_POST['nouveau_mdp'] ?? '';
        if (!$mdp_ok) {
            flash('Mot de passe actuel incorrect.', 'danger');
        } elseif (strlen($nouveau) < 8) {
            flash('Le nouveau mot de passe doit faire 8 caractères minimum.', 'danger');
        } else {
            executer($db, 'UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?', 'si',
                     [password_hash($nouveau, PASSWORD_DEFAULT), $moi['id']]);
            flash('Mot de passe modifié.');
        }
    } elseif ($action === 'supprimer') {
        if (!$mdp_ok) {
            flash('Mot de passe incorrect : compte non supprimé.', 'danger');
        } else {
            // Les bugs adoptés retournent au refuge (ON DELETE SET NULL), les swipes sont effacés (CASCADE)
            executer($db, 'DELETE FROM utilisateurs WHERE id = ?', 'i', [$moi['id']]);
            envoyer_mail($moi['email'], 'Vos bugs vont vous manquer 😢', mail_gabarit('Compte supprimé',
                '<p>Votre compte a bien été supprimé. Vos bugs sont retournés au refuge, ils pleurent un peu mais ça ira.</p>'));
            $_SESSION = [];
            session_destroy();
            session_start();
            flash('Compte supprimé. Vos bugs sont retournés au refuge.', 'info');
            rediriger('index.php');
        }
    }
    rediriger('profil.php');
}

$nb_adoptes = ligne($db, 'SELECT COUNT(*) AS n FROM bugs WHERE adoptant_id = ?', 'i', [$moi['id']])['n'];
$nb_swipes = ligne($db, 'SELECT COUNT(*) AS n FROM swipes WHERE utilisateur_id = ?', 'i', [$moi['id']])['n'];
$infos = ligne($db, 'SELECT date_inscription FROM utilisateurs WHERE id = ?', 'i', [$moi['id']]);

require __DIR__ . '/includes/header.php';
?>
<h1 class="h2 mb-4">👤 <?= e($moi['pseudo']) ?></h1>
<div class="row g-4">
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <p class="mb-1"><strong>E-mail :</strong> <?= e($moi['email']) ?></p>
            <p class="mb-1"><strong>Rôle :</strong> <?= $moi['role'] === 'admin' ? 'Grand Débuggeur (admin)' : 'Adoptant' ?></p>
            <p class="mb-1"><strong>Inscrit le :</strong> <?= e(date('d/m/Y', strtotime($infos['date_inscription']))) ?></p>
            <p class="mb-1"><strong>Bugs adoptés :</strong> <?= (int) $nb_adoptes ?></p>
            <p class="mb-0"><strong>Swipes :</strong> <?= (int) $nb_swipes ?></p>
        </div></div>
    </div>
    <div class="col-md-8 vstack gap-4">
        <form method="post" class="card card-body">
            <h2 class="h5">Changer de pseudo</h2>
            <?= csrf_champ() ?><input type="hidden" name="action" value="pseudo">
            <div class="input-group">
                <input class="form-control" name="pseudo" value="<?= e($moi['pseudo']) ?>" required maxlength="40">
                <button class="btn btn-outline-primary">Enregistrer</button>
            </div>
        </form>
        <form method="post" class="card card-body">
            <h2 class="h5">Changer de mot de passe</h2>
            <?= csrf_champ() ?><input type="hidden" name="action" value="mdp">
            <div class="row g-2">
                <div class="col-sm"><input class="form-control" type="password" name="mdp_actuel" placeholder="Mot de passe actuel" required></div>
                <div class="col-sm"><input class="form-control" type="password" name="nouveau_mdp" placeholder="Nouveau (8 car. min)" required minlength="8"></div>
                <div class="col-sm-auto"><button class="btn btn-outline-primary">Modifier</button></div>
            </div>
        </form>
        <form method="post" class="card card-body border-danger" onsubmit="return confirm('Vraiment ? Vos bugs vont retourner au refuge.');">
            <h2 class="h5 text-danger">Supprimer mon compte</h2>
            <p class="small mb-2">Vos bugs adoptés retourneront au refuge. Cette action est définitive.</p>
            <?= csrf_champ() ?><input type="hidden" name="action" value="supprimer">
            <div class="input-group">
                <input class="form-control" type="password" name="mdp_actuel" placeholder="Confirmez avec votre mot de passe" required>
                <button class="btn btn-danger">Supprimer définitivement</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
