<?php
// index.php : point d'entrée du site. Vue principale = le "swipe" des bugs à adopter.
require_once __DIR__ . '/includes/auth.php';

$titre = 'Le refuge';
$moi = utilisateur_connecte($db);

// Filtre par langage mémorisé dans un cookie (réglable dans Préférences)
$filtre = entier($_COOKIE['filtre_langage'] ?? 0);
$langage_filtre = $filtre ? ligne($db, 'SELECT id, nom FROM langages WHERE id = ?', 'i', [$filtre]) : null;
if ($filtre && !$langage_filtre) {           // langage supprimé entre-temps : on nettoie le cookie
    cookie_supprimer('filtre_langage');
    $filtre = 0;
}

// Bugs encore au refuge, que je n'ai pas encore swipés
$sql = 'SELECT b.*, GROUP_CONCAT(l.nom ORDER BY l.nom SEPARATOR ",") AS langages
        FROM bugs b
        LEFT JOIN bug_langage bl ON bl.bug_id = b.id
        LEFT JOIN langages l ON l.id = bl.langage_id
        WHERE b.adoptant_id IS NULL';
$types = '';
$params = [];
if ($moi) {
    $sql .= ' AND b.id NOT IN (SELECT bug_id FROM swipes WHERE utilisateur_id = ?)';
    $types .= 'i';
    $params[] = $moi['id'];
}
if ($filtre) {
    $sql .= ' AND b.id IN (SELECT bug_id FROM bug_langage WHERE langage_id = ?)';
    $types .= 'i';
    $params[] = $filtre;
}
$sql .= ' GROUP BY b.id ORDER BY RAND() LIMIT 20';
$pile = lignes($db, $sql, $types, $params);

$stats = ligne($db, 'SELECT COUNT(*) AS total, SUM(adoptant_id IS NOT NULL) AS adoptes FROM bugs');

require __DIR__ . '/includes/header.php';
?>

<div class="row align-items-center g-5">
    <div class="col-lg-5">
        <h1 class="display-5 fw-bold">Chaque bug mérite <span class="text-rose">un foyer</span>.</h1>
        <p class="lead">Segfaults abandonnés, fuites mémoire orphelines, boucles infinies en manque d'affection :
            <?= (int) $stats['total'] - (int) $stats['adoptes'] ?> bugs attendent encore quelqu'un pour les garder (sans jamais les corriger).</p>
        <p class="text-body-secondary">Glissez la carte vers la <strong>droite</strong> pour adopter, vers la <strong>gauche</strong> pour passer.
            Ou utilisez les flèches ← → du clavier.</p>
        <?php if ($langage_filtre): ?>
            <p><span class="badge text-bg-warning">Filtre actif : <?= e($langage_filtre['nom']) ?></span>
                <a href="preferences.php" class="small">modifier</a></p>
        <?php endif; ?>
        <p class="small text-body-secondary"><?= (int) $stats['adoptes'] ?> bugs déjà adoptés. Le refuge vous remercie.</p>
    </div>

    <div class="col-lg-7">
        <?php if (!$moi): ?>
            <div class="text-center p-5 border rounded-4 bg-body-tertiary">
                <div class="display-1 mb-3 logo-bug">🐛</div>
                <h2 class="h4">Connectez-vous pour commencer à swiper</h2>
                <p>Les bugs veulent savoir qui les adopte (et à qui envoyer leurs plaintes).</p>
                <a href="inscription.php" class="btn btn-rose btn-lg">Créer un compte</a>
                <a href="catalogue.php" class="btn btn-outline-secondary btn-lg">Voir le catalogue</a>
            </div>
        <?php else: ?>
            <div id="zone-swipe" class="zone-swipe" data-csrf="<?= e(csrf_jeton()) ?>">
                <div class="pile-vide text-center">
                    <div class="display-3">🏜️</div>
                    <p class="mb-1 fw-semibold">Plus aucun bug à vous présenter.</p>
                    <p class="small">Revenez plus tard, quelqu'un finira bien par écrire du code.</p>
                    <a href="mes_bugs.php" class="btn btn-sm btn-outline-secondary">Voir mes adoptions</a>
                </div>
                <?php foreach (array_reverse($pile) as $b): ?>
                    <article class="carte-bug" data-id="<?= (int) $b['id'] ?>" data-nom="<?= e($b['nom']) ?>" style="--couleur: <?= e($b['couleur']) ?>">
                        <div class="tampon tampon-like">ADOPTÉ</div>
                        <div class="tampon tampon-nope">NOPE</div>
                        <div class="carte-photo"><span><?= e($b['emoji']) ?></span></div>
                        <div class="carte-corps">
                            <h2 class="h3 mb-0"><?= e($b['nom']) ?>, <span class="fw-light"><?= (int) $b['age'] ?> an<?= $b['age'] > 1 ? 's' : '' ?></span></h2>
                            <p class="text-body-secondary mb-2"><?= e($b['espece']) ?> · <?= e(gravite_texte($b['gravite'])) ?> <?= str_repeat('🔥', (int) $b['gravite']) ?></p>
                            <p class="mb-2"><?= e($b['description']) ?></p>
                            <blockquote class="citation">« <?= e($b['citation']) ?> »</blockquote>
                            <div><?php foreach (explode(',', (string) $b['langages']) as $l): if ($l !== ''): ?>
                                <span class="badge rounded-pill text-bg-secondary"><?= e($l) ?></span>
                            <?php endif; endforeach; ?></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-center gap-4 mt-3">
                <button class="btn-rond btn-nope" id="bouton-nope" title="Passer (←)">✖</button>
                <button class="btn-rond btn-like" id="bouton-like" title="Adopter (→)">❤</button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Fenêtre "C'est un match !" affichée par swipe.js -->
<div id="fenetre-match" class="fenetre-match" hidden>
    <canvas id="confettis"></canvas>
    <div class="fenetre-contenu text-center">
        <h2 class="display-4 fw-bold">C'est un match !</h2>
        <p id="match-texte" class="lead"></p>
        <p class="small">Un mail de confirmation vient de partir.</p>
        <button class="btn btn-light btn-lg" id="fermer-match">Continuer à swiper</button>
    </div>
</div>
<div id="bulle-refus" class="bulle-refus" hidden></div>

<script src="assets/js/swipe.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
