<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

$id = $_GET['id'] ?? 0;

if ($id) {
    try {
        // First get the user_id to delete from users table
        $stmt = $pdo->prepare("SELECT user_id FROM trainers WHERE id = ?");
        $stmt->execute([$id]);
        $trainer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($trainer) {
            // Delete from trainers table
            $stmt = $pdo->prepare("DELETE FROM trainers WHERE id = ?");
            $stmt->execute([$id]);
            
            // Delete from users table
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$trainer['user_id']]);
        }
    } catch (PDOException $e) {
        // Handle error silently and redirect
    }
}

header("Location: trainers.php?success=deleted");
exit();
?>