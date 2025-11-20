<?php
session_start();
// Simple test - always succeed
$_SESSION['success'] = 'BOOK BORROWED SUCCESSFULLY! Test message working.';
header("Location: catalog.php");
exit();
?>