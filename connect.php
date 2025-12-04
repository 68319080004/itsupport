<?php
$servername = "localhost";
$username = "root"; 
$password = "";   // ไม่มีเว้นวรรค!
$dbname = "itsdb";  
$port = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

?>
