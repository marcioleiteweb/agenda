<?php
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nome'] = $user['nome'];
            $_SESSION['user_type'] = $user['tipo'];
            
            if ($user['tipo'] == 'admin') {
                redirect('../admin/admin.php');
            } else {
                redirect('../agendar.php');
            }
        } else {
            redirect('../login.php?error=Email ou senha incorretos');
        }
    } catch (PDOException $e) {
        redirect('../login.php?error=Erro ao fazer login');
    }
} else {
    redirect('../login.php');
}
?>