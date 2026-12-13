<?php
// Connexion SANS choisir de base (elle n'existe peut-être pas encore)
$db = mysqli_connect("localhost", "adopte", "adopte");
if (!$db) {
    die("Connexion impossible : " . mysqli_connect_error());
}

// La liste des requêtes à exécuter, dans l'ordre
$requetes = [
    "CREATE DATABASE IF NOT EXISTS adopte_un_bug CHARACTER SET utf8mb4",
    "USE adopte_un_bug",
    "DROP TABLE IF EXISTS bugs",
    "CREATE TABLE bugs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(60) NOT NULL,
        espece VARCHAR(60) NOT NULL,
        age INT NOT NULL
    )",
    "INSERT INTO bugs (nom, espece, age) VALUES
        ('Segfault', 'Erreur de segmentation', 3),
        ('Michel', 'Boucle infinie', 12),
        ('Kevin', 'Conflit de merge', 1)",
];

// On les lance une par une, et on s'arrête à la première erreur
foreach ($requetes as $sql) {
    if (!mysqli_query($db, $sql)) {
        die("Erreur SQL : " . mysqli_error($db));
    }
}
echo "Installation terminée !";