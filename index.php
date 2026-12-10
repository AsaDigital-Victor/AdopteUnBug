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

    <?php $bugs = ["Segfault", "Michel", "Kevin"];
    $ages = [3,12,1]; ?>

    <ul>
        <?php foreach ($bugs as $i => $b): ?>
            <li><?= $b ?>, <?= $ages[$i] ?> ans</li>
        <?php endforeach; ?>
    </ul>

    <form method="get">
        <input name="pseudo" placeholder="Ton pseudo">
        <button>Valider</button>
    </form>

    <?php
    if (isset($_GET['pseudo'])) {
        $pseudo = trim($_GET['pseudo']);          // le pseudo tapé, sans les espaces autour
        if ($pseudo === "") {              // s'il est vide
            echo "Vous n'avez pas rentré votre pseudo !";
        }else {
            echo "Bonjour " . htmlspecialchars($pseudo) . " !";
        }
}
?>
</body>
</html>