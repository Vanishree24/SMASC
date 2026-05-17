<?php
// Switch between local & remote
$env = 'remote'; // change to 'remote' when uploading to InfinityFree

if ($env == 'local') {
    $host = "localhost";
    $db = "notes";      // local DB name
    $user = "root";
    $pass = "";
// db.php file-la irukkura 'else' block
// db.php file-la irukkura 'else' block
} else {
    // ⚠️ IDHU DHAN INFINITYFREE-la WORK AAGURA LOCAL HOSTNAME ⚠️
    $host = "sql307.epizy.com"; 
    $db = "if0_40158064_notes_db";
    $user = "if0_40158064";
    // 🔑 UNGA CONTROL PANEL-la irukkura DATABASE PASSWORD 🔑
    $pass = "4ytZHj8rVjvt"; 
}
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Now you can use $pdo in your project for queries
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}