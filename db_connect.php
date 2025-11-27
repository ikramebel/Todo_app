<?php
// Configuration de la base de données
define('DB_SERVER', '127.0.0.1');
define('DB_PORT', 3302);          
define('DB_USERNAME', 'root');    
define('DB_PASSWORD', '');        
define('DB_NAME', 'todo_app_db');  


$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);

// Vérifier la connexion
if ($conn->connect_error) {
    die("ERREUR DE CONNEXION À LA BASE DE DONNÉES: " . $conn->connect_error);
}


$conn->set_charset("utf8mb4");


?>