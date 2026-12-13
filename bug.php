<?php
// Fiche détaillée d'un bug. Chaque visite est mémorisée dans le cookie "bugs_vus".
require_once __DIR__ . '/includes/auth.php';

$id = entier($_GET['id'] ?? 0);
$bug = ligne($db, 'SELECT b.*, u.pseudo AS adoptant FROM bugs b LEFT JOIN utilisateurs u ON u.id = b.adoptant_id WHERE b.id = ?', 'i', [$id]);
if (!$bug) {
    flash('Ce bug n\'existe pas. Ou alors il a été corrigé, quelle tristesse.', 'warning');
    rediriger('catalogue.php');
}
ajouter_bug_vu($id);   // cookie : doit être fait AVANT tout affichage HTML

$langages = lignes($db, 'SELECT l.nom, l.couleur FROM langages l JOIN bug_langage bl ON bl.langage_id = l.id WHERE bl.bug_id = ? ORDER BY l.nom', 'i', [$id]);
$fans = ligne($db, "SELECT COUNT(*) AS n FROM swipes WHERE bug_id = ? AND choix = 'like'", 'i', [$id])['n'];
$moi = utilisateur_connecte($db);
$titre = $bug['nom'];

require __DIR__ . '/includes/header.php';
?>
<a href="catalogue.php" class="small">← Retour au catalogue</a>
<div class="row g-4 mt-1 align-items-start">
    <div class="col-md-5">
        <div class="carte-photo rounded-4" style="--couleur: <?= e($bug['couleur']) ?>; height: 320px"><span><?= e($bug['emoji']) ?></span></div>
    </div>
    <div class="col-md-7">
        <h1 class="display-6 fw-bold mb-0"><?= e($bug['nom']) ?></h1>
        <p class="lead text-body-secondary"><?= e($bug['espece']) ?>, <?= (int) $bug['age'] ?> an<?= $bug['age'] > 1 ? 's' : '' ?></p>
        <p>Tempérament : <strong><?= e(gravite_texte($bug['gravite'])) ?></strong> <?= str_repeat('🔥', (int) $bug['gravite']) ?></p>
        <p><?= nl2br(e($bug['description'])) ?></p>
        <blockquote class="citation fs-5">« <?= e($bug['citation']) ?> »</blockquote>
        <p>Habite dans :
            <?php foreach ($langages as $l): ?>
                <span class="badge rounded-pill" style="background: <?= e($l['couleur']) ?>"><?= e($l['nom']) ?></span>
            <?php endforeach; ?>
        </p>
        <p class="small text-body-secondary">❤ <?= (int) $fans ?> personne<?= $fans > 1 ? 's ont' : ' a' ?> craqué pour ce bug.</p>

        <?php if ($bug['adoptant_id']): ?>
            <div class="alert alert-success">🏡 Adopté par <strong><?= e($bug['adoptant']) ?></strong> le <?= e(date('d/m/Y', strtotime($bug['date_adoption']))) ?>.</div>
        <?php elseif ($moi): ?>
            <a href="index.php" class="btn btn-rose btn-lg">Tenter ma chance dans le refuge</a>
        <?php else: ?>
            <a href="inscription.php" class="btn btn-rose btn-lg">Créer un compte pour l'adopter</a>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
