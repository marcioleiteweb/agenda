<?php

// Ativar a exibição de todos os erros (apenas em desenvolvimento)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);


// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'sistema_agendamento');
define('DB_USER', 'root');
define('DB_PASS', '');

// Conexão com o banco de dados
try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erro de conexão: " . $e->getMessage());
}

// Iniciar sessão
session_start();

// Função para verificar login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Função para verificar se é admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

// Função para redirecionar
function redirect($url) {
    header("Location: $url");
    exit();
}
?>