<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

// Get ID from query string
$id = $_GET['id'] ?? null;

if ($id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM memberships WHERE id = ?");
        $stmt->execute([$id]);

        // Optionally add success message to session
        $_SESSION['message'] = "Membership plan deleted successfully.";
        $_SESSION['message_type'] = "success";

    } catch (PDOException $e) {
        // Handle database error
        $_SESSION['message'] = "Failed to delete membership: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
} else {
    $_SESSION['message'] = "Invalid membership ID.";
    $_SESSION['message_type'] = "error";
}

// Redirect back to list
header("Location: memberships.php");
exit();
