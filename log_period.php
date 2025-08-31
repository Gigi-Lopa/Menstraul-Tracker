<?php
session_start();
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['start_date'];
    $flow = $_POST['flow'];
    $symptoms = isset($_POST['symptoms']) ? $_POST['symptoms'] : '';
    
    if (logPeriod($user_id, $start_date, $flow, $symptoms)) {
        $_SESSION['success_message'] = "Period logged successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to log period. Please try again.";
    }
    
    $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'dashboard.php';
    header("Location: $redirect");
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}
?>
