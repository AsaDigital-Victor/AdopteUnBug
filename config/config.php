<?php
// ------------------------------------------------------------
// Configuration du site "Adopte un Bug"
// Pour vos vrais identifiants (mot de passe MySQL, SMTP), créez
// config/config.local.php (ignoré par Git) en copiant
// config/config.local.example.php : ses valeurs remplacent celles-ci.
// ------------------------------------------------------------

$CONFIG = [
    // Base de données MySQL / MariaDB
    'db_host' => 'localhost',
    'db_user' => 'adopte',          // utilisateur MySQL créé à l'installation (voir README)
    'db_pass' => 'adopte',
    'db_name' => 'adopte_un_bug',

    // Envoi de mails par SMTP (ex : Gmail avec un "mot de passe d'application")
    'smtp_actif' => false,          // false = les mails sont écrits dans logs/mails.log
    'smtp_host'  => 'smtp.gmail.com',
    'smtp_port'  => 587,            // 587 = STARTTLS
    'smtp_user'  => '',
    'smtp_pass'  => '',
    'smtp_from'  => '',
    'smtp_nom'   => 'Adopte un Bug',

    // Adresse du site (utilisée dans les liens des mails)
    'url_site' => 'http://localhost/adopte-un-bug',
];

if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
