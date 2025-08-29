<?php
require_once '../includes/config.php';

if (!isLoggedIn() || $_SERVER['REQUEST_METHOD'] != 'POST') {
    redirect('login.php');
}

$profissional_id = $_POST['profissional_id'] ?? '';
$servico_id = $_POST['servico_id'] ?? '';
$data = $_POST['data'] ?? '';
$hora = $_POST['hora'] ?? '';
$observacoes = $_POST['observacoes'] ?? '';
$cliente_id = $_SESSION['user_id'];

try {
    // Validar dados
    if (empty($profissional_id) || empty($servico_id) || empty($data) || empty($hora)) {
        throw new Exception("Todos os campos são obrigatórios");
    }
    
    // Verificar se o horário ainda está disponível
    $data_hora = "$data $hora";
    $stmt = $pdo->prepare("
        SELECT id 
        FROM agendamentos 
        WHERE profissional_id = ? 
        AND data_agendamento = ? 
        AND status IN ('pendente', 'confirmado')
    ");
    $stmt->execute([$profissional_id, $data_hora]);
    
    if ($stmt->rowCount() > 0) {
        throw new Exception("Este horário já foi reservado. Por favor, selecione outro.");
    }
    
    // Inserir agendamento
    $stmt = $pdo->prepare("
        INSERT INTO agendamentos 
        (cliente_id, profissional_id, servico_id, data_agendamento, observacoes) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $cliente_id,
        $profissional_id,
        $servico_id,
        $data_hora,
        $observacoes
    ]);
    
    redirect('../meus_agendamentos.php?success=Agendamento realizado com sucesso! Aguarde confirmação.');
} catch (Exception $e) {
    redirect('../agendar.php?profissional_id='.$profissional_id.'&data='.$data.'&error='.urlencode($e->getMessage()));
}
?>