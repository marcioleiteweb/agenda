<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin() || !isset($_GET['id'])) {
    redirect('login.php');
}

$agendamento_id = $_GET['id'];

try {
    $stmt = $pdo->prepare("
        UPDATE agendamentos 
        SET status = 'concluido' 
        WHERE id = ? AND status = 'confirmado'
    ");
    $stmt->execute([$agendamento_id]);
    
    redirect('admin.php?status=confirmado');
} catch (PDOException $e) {
    redirect('admin.php?error='.urlencode($e->getMessage()));
}
?>