<?php
// Mes adoptions : la liste de mes bugs, je peux les rendre au refuge.
// Mes râteaux : les bugs qui m'ont refusé, je peux retenter ma chance (suppression du swipe).
require_once __DIR__ . '/includes/auth.php';

$moi = exiger_connexion($db);
$titre = 'Mes adoptions';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $bug_id = entier($_POST['bug_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'rendre') {
        // On ne peut rendre QUE ses propres bugs (condition adoptant_id = moi)
        $n = executer($db, 'UPDATE bugs SET adoptant_id = NULL, date_adoption = NULL WHERE id = ? AND adoptant_id = ?',
                      'ii', [$bug_id, $moi['id']]);
        if ($n) {
            executer($db, 'DELETE FROM swipes WHERE utilisateur_id = ? AND bug_id = ?', 'ii', [$moi['id'], $bug_id]);
            flash('Le bug est retourné au refuge. Il dit qu\'il ne vous en veut pas (il ment).', 'info');
        }
    } elseif ($action === 'retenter') {
        executer($db, 'DELETE FROM swipes WHERE utilisateur_id = ? AND bug_id = ?', 'ii', [$moi['id'], $bug_id]);
        flash('Le bug revient dans votre pile. Soyez plus convaincant cette fois.');
    }
    rediriger('mes_bugs.php');
}

$adoptes = lignes($db, 'SELECT id, nom, espece, emoji, couleur, date_adoption FROM bugs WHERE adoptant_id = ? ORDER BY date_adoption DESC',
                  'i', [$moi['id']]);
// Bugs likés mais pas adoptés par moi = râteaux (refus ou adoptés par quelqu'un d'autre)
$rateaux = lignes($db, "SELECT b.id, b.nom, b.emoji, b.adoptant_id FROM swipes s JOIN bugs b ON b.id = s.bug_id
                        WHERE s.utilisateur_id = ? AND s.choix = 'like' AND (b.adoptant_id IS NULL OR b.adoptant_id <> ?)
                        ORDER BY s.date_swipe DESC", 'ii', [$moi['id'], $moi['id']]);
$nopes = ligne($db, "SELECT COUNT(*) AS n FROM swipes WHERE utilisateur_id = ? AND choix = 'nope'", 'i', [$moi['id']])['n'];

require __DIR__ . '/includes/header.php';
?>
<h1 class="h2 mb-4">🏡 Mes bugs adoptés (<?= count($adoptes) ?>)</h1>

<?php if (!$adoptes): ?>
    <p class="text-body-secondary">Aucun bug pour l'instant. Votre code est étrangement propre. <a href="index.php">Allez swiper !</a></p>
<?php endif; ?>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-5">
    <?php foreach ($adoptes as $b): ?>
        <div class="col"><div class="card h-100 carte-mini" style="--couleur: <?= e($b['couleur']) ?>">
            <div class="carte-mini-photo"><?= e($b['emoji']) ?></div>
            <div class="card-body">
                <h2 class="h5 mb-0"><a href="bug.php?id=<?= (int) $b['id'] ?>"><?= e($b['nom']) ?></a></h2>
                <p class="small text-body-secondary"><?= e($b['espece']) ?> · chez vous depuis le <?= e(date('d/m/Y', strtotime($b['date_adoption']))) ?></p>
                <form method="post" onsubmit="return confirm('Abandonner <?= e(addslashes($b['nom'])) ?> ? Il va être triste.');">
                    <?= csrf_champ() ?><input type="hidden" name="action" value="rendre"><input type="hidden" name="bug_id" value="<?= (int) $b['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Rendre au refuge</button>
                </form>
            </div>
        </div></div>
    <?php endforeach; ?>
</div>

<h2 class="h4">💔 Mes râteaux (<?= count($rateaux) ?>)</h2>
<p class="small text-body-secondary">Les bugs qui ont dit non. Et <?= (int) $nopes ?> bug<?= $nopes > 1 ? 's' : '' ?> que vous avez ignoré<?= $nopes > 1 ? 's' : '' ?>.</p>
<ul class="list-group mb-4">
    <?php foreach ($rateaux as $r): ?>
        <li class="list-group-item d-flex justify-content-between align-items-center">
            <span><?= e($r['emoji'] . ' ' . $r['nom']) ?> <?= $r['adoptant_id'] ? '<span class="badge text-bg-secondary">adopté ailleurs</span>' : '' ?></span>
            <?php if (!$r['adoptant_id']): ?>
                <form method="post"><?= csrf_champ() ?><input type="hidden" name="action" value="retenter"><input type="hidden" name="bug_id" value="<?= (int) $r['id'] ?>">
                    <button class="btn btn-sm btn-outline-primary">Retenter ma chance</button></form>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
    <?php if (!$rateaux): ?><li class="list-group-item text-body-secondary">Aucun râteau. Pour l'instant.</li><?php endif; ?>
</ul>
<?php require __DIR__ . '/includes/footer.php'; ?>
