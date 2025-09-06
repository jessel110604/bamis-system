<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

// Get trainer ID from trainers table
$stmt = $pdo->prepare("SELECT id FROM trainers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$trainer = $stmt->fetch(PDO::FETCH_ASSOC);
$trainer_id = $trainer['id'] ?? 0;

$progress_id = $_GET['id'] ?? 0;

if ($progress_id) {
    try {
        // Verify ownership and get member_id for redirect
        $stmt = $pdo->prepare("SELECT member_id FROM progress_logs WHERE id = ? AND trainer_id = ?");
        $stmt->execute([$progress_id, $trainer_id]);
        $progress = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($progress) {
            // Delete the progress log
            $stmt = $pdo->prepare("DELETE FROM progress_logs WHERE id = ? AND trainer_id = ?");
            $stmt->execute([$progress_id, $trainer_id]);
            
            // Redirect back to progress page
            header("Location: progress.php?member_id=" . $progress['member_id'] . "&success=deleted");
            exit();
        }
    } catch (PDOException $e) {
        // Handle error silently and redirect
    }
}

// If something goes wrong, redirect to progress page
header("Location: progress.php");
exit();
?> 