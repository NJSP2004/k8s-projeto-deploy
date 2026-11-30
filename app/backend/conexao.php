<?php

$servername = getenv('DB_HOST') ?: 'mysql';
$username   = getenv('DB_USER') ?: 'app_user';
$password   = getenv('DB_PASSWORD') ?: '';
$database   = getenv('DB_NAME') ?: 'meubanco';

$link = new mysqli($servername, $username, $password, $database);

$link->set_charset("utf8mb4");

?>