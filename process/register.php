<?php
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $confirmar_senha = $_POST['confirmar_senha'] ?? '';
    
    // Validações básicas
    if (empty($nome) || empty($email) || empty($telefone) || empty($senha)) {
        redirect('../cadastro.php?error=Todos os campos são obrigatórios');
    }
    
    if ($senha !== $confirmar_senha) {
        redirect('../cadastro.php?error=As senhas não coincidem');
    }
    
    if (strlen($senha) < 6) {
        redirect('../cadastro.php?error=A senha deve ter pelo menos 6 caracteres');
    }
    
    try {
        // Verificar se email já existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            redirect('../cadastro.php?error=Email já cadastrado');
        }
        
        // Inserir novo usuário
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, telefone, senha) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nome, $email, $telefone, $senha_hash]);
        
        redirect('../login.php?success=Cadastro realizado com sucesso! Faça login.');
    } catch (PDOException $e) {
        redirect('../cadastro.php?error=Erro ao cadastrar usuário');
    }
} else {
    redirect('../cadastro.php');
}
?>