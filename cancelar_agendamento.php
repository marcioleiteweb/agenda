<?php
require_once 'includes/config.php';

if (!isLoggedIn() || !isset($_GET['id'])) {
    redirect('login.php');
}

$agendamento_id = $_GET['id'];
$cliente_id = $_SESSION['user_id'];

try {
    // Verificar se o agendamento pertence ao cliente
    $stmt = $pdo->prepare("
        SELECT id 
        FROM agendamentos 
        WHERE id = ? AND cliente_id = ? 
        AND status IN ('pendente', 'confirmado')
    ");
    $stmt->execute([$agendamento_id, $cliente_id]);
    
    if ($stmt->rowCount() == 0) {
        throw new Exception("Agendamento não encontrado ou não pode ser cancelado");
    }
    
    // Atualizar status para cancelado
    $stmt = $pdo->prepare("
        UPDATE agendamentos 
        SET status = 'cancelado' 
        WHERE id = ?
    ");
    $stmt->execute([$agendamento_id]);
    
    redirect('meus_agendamentos.php?success=Agendamento cancelado com sucesso');
} catch (Exception $e) {
    redirect('meus_agendamentos.php?error='.urlencode($e->getMessage()));
}
?>