<?php
$host = 'localhost';
$db_name = 'theacup';
$username = 'Patrick';
$password = 'cookies';

$conn = new mysqli($host, $username, $password, $db_name);

$conn->set_charset('utf8mb4');
?>