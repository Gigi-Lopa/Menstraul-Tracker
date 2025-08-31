<?php
session_start();
require_once 'includes/db_connection.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_password = $result->fetch_assoc()['password'];
    
    if (password_verify($password, $user_password)) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            session_unset();
            session_destroy();
            
            session_start();
            $_SESSION['success_message'] = "Your account has been deleted successfully.";
            header("Location: index.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Failed to delete account. Please try again.";
            header("Location: settings.php");
            exit();
        }
    } else {
        $_SESSION['error_message'] = "Incorrect password. Account deletion failed.";
        header("Location: settings.php");
        exit();
    }
} else {
    header("Location: settings.php");
    exit();
}
?>
