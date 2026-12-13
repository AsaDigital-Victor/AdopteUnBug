<?php
// Préférences stockées dans des COOKIES (ajout, modification, suppression) :
//   - theme          : clair / sombre
//   - filtre_langage : ne montrer que les bugs d'un langage dans le refuge
//   - bugs_vus       : les 5 derniers bugs consultés (rempli automatiquement par bug.php)
require_once __DIR__ . '/includes/auth.php';

$titre = 'Préférences';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = $_POST['action'] ?? '';

    if ($action === 'theme') {
        $theme = ($_POST['theme'] ?? '') === 'sombre' ? 'sombre' : 'clair';
        cookie_ecrire('theme', $theme, 365, false);
        flash($theme === 'sombre' ? 'Mode sombre activé : les bugs adorent l\'obscurité.' : 'Mode clair activé. Les bugs plissent les yeux.');
    } elseif ($action === 'filtre') {
        $id = entier($_POST['langage'] ?? 0);
        if ($id && ligne($db, 'SELECT id FROM langages WHERE id = ?', 'i', [$id])) {
            cookie_ecrire('filtre_langage', (string) $id);
            flash('Filtre enregistré : le refuge ne vous montrera que ce langage.');
        } else {
            cookie_supprimer('filtre_langage');
            flash('Filtre supprimé : tous les bugs vous seront présentés.', 'info');
        }
    } elseif ($action === 'oublier_vus') {
        cookie_supprimer('bugs_vus');
        flash('Historique effacé. Les bugs ne sauront jamais que vous les avez regardés.', 'info');
    } elseif ($action === 'tout_supprimer') {
        foreach (['theme', 'filtre_langage', 'bugs_vus'] as $c) {
            cookie_supprimer($c);
        }
        flash('Tous vos cookies de préférences ont été supprimés.', 'info');
    }
    rediriger('preferences.php');
}

$langages = lignes($db, 'SELECT id, nom FROM langages ORDER BY nom');
$filtre = entier($_COOKIE['filtre_langage'] ?? 0);
$theme = $_COOKIE['theme'] ?? null;

require __DIR__ . '/includes/header.php';
?>
<h1 class="h2 mb-1">⚙️ Préférences</h1>
<p class="text-body-secondary mb-4">Tout est enregistré dans des cookies sur votre navigateur, même sans compte.</p>

<div class="row g-4">
    <div class="col-md-6 vstack gap-4">
        <form method="post" class="card card-body">
            <h2 class="h5">🌗 Thème</h2>
            <?= csrf_champ() ?><input type="hidden" name="action" value="theme">
            <div class="btn-group">
                <button name="theme" value="clair" class="btn btn-outline-secondary <?= $theme !== 'sombre' ? 'active' : '' ?>">☀️ Clair</button>
                <button name="theme" value="sombre" class="btn btn-outline-secondary <?= $theme === 'sombre' ? 'active' : '' ?>">🌙 Sombre</button>
            </div>
        </form>

        <form method="post" class="card card-body">
            <h2 class="h5">🎯 Langage préféré dans le refuge</h2>
            <?= csrf_champ() ?><input type="hidden" name="action" value="filtre">
            <div class="input-group">
                <select class="form-select" name="langage">
                    <option value="0">Aucun filtre (tous les langages)</option>
                    <?php foreach ($langages as $l): ?>
                        <option value="<?= (int) $l['id'] ?>" <?= $filtre === (int) $l['id'] ? 'selected' : '' ?>><?= e($l['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-rose">Enregistrer</button>
            </div>
        </form>

        <div class="card card-body">
            <h2 class="h5">🕵️ Historique des bugs consultés</h2>
            <p class="small mb-2"><?= count(bugs_vus()) ?> bug(s) mémorisé(s).</p>
            <form method="post"><?= csrf_champ() ?><input type="hidden" name="action" value="oublier_vus">
                <button class="btn btn-outline-secondary btn-sm">Effacer l'historique</button></form>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-body">
            <h2 class="h5">🍪 Vos cookies en ce moment</h2>
            <table class="table table-sm mb-3">
                <thead><tr><th>Nom</th><th>Valeur</th></tr></thead>
                <tbody>
                <?php foreach (['theme', 'filtre_langage', 'bugs_vus'] as $c): ?>
                    <tr><td><code><?= $c ?></code></td>
                        <td><?= isset($_COOKIE[$c]) ? '<code>' . e($_COOKIE[$c]) . '</code>' : '<span class="text-body-secondary">absent</span>' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <form method="post" onsubmit="return confirm('Supprimer tous les cookies de préférences ?');">
                <?= csrf_champ() ?><input type="hidden" name="action" value="tout_supprimer">
                <button class="btn btn-outline-danger btn-sm">Supprimer tous mes cookies</button>
            </form>
            <p class="small text-body-secondary mt-3 mb-0">Le cookie de session (PHPSESSID) sert seulement à vous garder connecté.</p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
