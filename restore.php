<?php

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$db = 'art_db';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = file_get_contents('restore_database.sql');

if ($conn->multi_query($sql)) {
    echo "Database restored successfully";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
