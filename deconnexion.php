<?php
require_once __DIR__ . '/includes/fonctions.php';

$_SESSION = [];
session_destroy();
session_start();                 // nouvelle session vide, juste pour le message
flash('Vous êtes déconnecté. Vos bugs vous attendent (ils ne vont nulle part).', 'info');
rediriger('index.php');
