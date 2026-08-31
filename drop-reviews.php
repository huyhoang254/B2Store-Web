<?php
require_once 'config.php';
$db = getDB();
$db->exec("DROP TABLE IF EXISTS reviews");
echo "✅ reviews table dropped successfully.";
?>
