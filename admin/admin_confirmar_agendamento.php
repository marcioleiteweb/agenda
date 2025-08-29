<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin() || !isset($_GET['id'])) {
    redirect('login.php');
}

$agendamento_id = $_GET['id'];

try {
    $stmt = $pdo->prepare("
        UPDATE agendamentos 
        SET status = 'confirmado' 
        WHERE id = ? AND status = 'pendente'
    ");
    $stmt->execute([$agendamento_id]);
    
    redirect('admin.php?status=pendente');
} catch (PDOException $e) {
    redirect('admin.php?error='.urlencode($e->getMessage()));
}
?>