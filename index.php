<?php
$nom = "Segfault";   
$age = 3;            
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Adopte un Bug</title></head>
<body>
    <h1>Bug du jour : <?= $nom ?></h1>
    <p>Il a <?= $age ?> ans.</p>

    <?php $bugs = ["Segfault", "Michel", "Kevin"]; ?>
    <ul>
    <?php foreach ($bugs as $b): ?>
        <li><?= $b ?></li>
    <?php endforeach; ?>
</ul>
</body>
</html>