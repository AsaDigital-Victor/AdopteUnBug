<?php
$nom = "Segfault";   
$age = 3;    
$db = mysqli_connect("localhost", "adopte", "adopte", "adopte_un_bug");
    if (!$db) {
        die("Connexion impossible : " . mysqli_connect_error());
    }
    mysqli_set_charset($db, "utf8mb4");   // pour les accents

    // 2. On envoie une requête SQL et on garde le résultat
    $resultat = mysqli_query($db, "SELECT * FROM bugs ORDER BY nom");        
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Adopte un Bug</title></head>
<body>
    <h1>Bug du jour : <?= $nom ?></h1>
    <p>Il a <?= $age ?> ans.</p>



    <ul>
    <?php while ($bug = mysqli_fetch_assoc($resultat)): ?>
        <li><?= htmlspecialchars($bug['nom']) ?>, <?= $bug['age'] ?> ans (<?= htmlspecialchars($bug['espece']) ?>)</li>
    <?php endwhile; ?>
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