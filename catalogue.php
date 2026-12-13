<?php
// Catalogue de tous les bugs, avec recherche et filtre par langage (relation many-to-many).
require_once __DIR__ . '/includes/auth.php';

$titre = 'Tous les bugs';
$recherche = trim($_GET['q'] ?? '');
$langage = entier($_GET['langage'] ?? 0);
$statut = $_GET['statut'] ?? '';

$sql = 'SELECT b.id, b.nom, b.espece, b.age, b.gravite, b.emoji, b.couleur, b.adoptant_id, u.pseudo AS adoptant,
               GROUP_CONCAT(l.nom ORDER BY l.nom SEPARATOR ",") AS langages
        FROM bugs b
        LEFT JOIN utilisateurs u ON u.id = b.adoptant_id
        LEFT JOIN bug_langage bl ON bl.bug_id = b.id
        LEFT JOIN langages l ON l.id = bl.langage_id
        WHERE 1 = 1';
$types = '';
$params = [];
if ($recherche !== '') {
    $sql .= ' AND (b.nom LIKE ? OR b.espece LIKE ? OR b.description LIKE ?)';
    $motif = '%' . $recherche . '%';
    $types .= 'sss';
    array_push($params, $motif, $motif, $motif);
}
if ($langage) {
    $sql .= ' AND b.id IN (SELECT bug_id FROM bug_langage WHERE langage_id = ?)';
    $types .= 'i';
    $params[] = $langage;
}
if ($statut === 'dispo') {
    $sql .= ' AND b.adoptant_id IS NULL';
} elseif ($statut === 'adoptes') {
    $sql .= ' AND b.adoptant_id IS NOT NULL';
}
$sql .= ' GROUP BY b.id ORDER BY b.adoptant_id IS NOT NULL, b.nom';
$bugs = lignes($db, $sql, $types, $params);

$langages = lignes($db, 'SELECT l.id, l.nom, COUNT(bl.bug_id) AS n FROM langages l
                         LEFT JOIN bug_langage bl ON bl.langage_id = l.id GROUP BY l.id ORDER BY l.nom');

// Bugs récemment consultés (cookie)
$vus = [];
$ids_vus = bugs_vus();
if ($ids_vus) {
    $marques = implode(',', array_fill(0, count($ids_vus), '?'));
    $vus = lignes($db, "SELECT id, nom, emoji FROM bugs WHERE id IN ($marques) ORDER BY FIELD(id, $marques)",
                  str_repeat('i', count($ids_vus) * 2), array_merge($ids_vus, $ids_vus));
}

require __DIR__ . '/includes/header.php';
?>
<h1 class="h2 mb-3">Tous les bugs du refuge</h1>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-5"><input class="form-control" name="q" placeholder="Rechercher un bug (nom, espèce…)" value="<?= e($recherche) ?>"></div>
    <div class="col-md-3"><select class="form-select" name="langage">
        <option value="0">Tous les langages</option>
        <?php foreach ($langages as $l): ?>
            <option value="<?= (int) $l['id'] ?>" <?= $langage === (int) $l['id'] ? 'selected' : '' ?>><?= e($l['nom']) ?> (<?= (int) $l['n'] ?>)</option>
        <?php endforeach; ?>
    </select></div>
    <div class="col-md-2"><select class="form-select" name="statut">
        <option value="">Tous</option>
        <option value="dispo" <?= $statut === 'dispo' ? 'selected' : '' ?>>À adopter</option>
        <option value="adoptes" <?= $statut === 'adoptes' ? 'selected' : '' ?>>Adoptés</option>
    </select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-rose">Filtrer</button></div>
</form>

<?php if ($vus): ?>
    <p class="small mb-3">Vus récemment :
        <?php foreach ($vus as $v): ?><a class="badge rounded-pill text-bg-light border text-decoration-none me-1" href="bug.php?id=<?= (int) $v['id'] ?>"><?= e($v['emoji'] . ' ' . $v['nom']) ?></a><?php endforeach; ?>
    </p>
<?php endif; ?>

<?php if (!$bugs): ?>
    <p class="text-body-secondary">Aucun bug ne correspond. C'est peut-être la première fois de l'histoire de l'informatique.</p>
<?php endif; ?>

<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
    <?php foreach ($bugs as $b): ?>
        <div class="col">
            <a href="bug.php?id=<?= (int) $b['id'] ?>" class="card h-100 text-decoration-none carte-mini <?= $b['adoptant_id'] ? 'adopte' : '' ?>" style="--couleur: <?= e($b['couleur']) ?>">
                <div class="carte-mini-photo"><?= e($b['emoji']) ?></div>
                <div class="card-body">
                    <h2 class="h6 mb-0"><?= e($b['nom']) ?>, <?= (int) $b['age'] ?> an<?= $b['age'] > 1 ? 's' : '' ?></h2>
                    <p class="small text-body-secondary mb-1"><?= e($b['espece']) ?></p>
                    <?php if ($b['adoptant_id']): ?>
                        <span class="badge text-bg-success">Adopté par <?= e($b['adoptant'] ?? '?') ?></span>
                    <?php else: ?>
                        <span class="badge text-bg-warning"><?= str_repeat('🔥', (int) $b['gravite']) ?></span>
                    <?php endif; ?>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
