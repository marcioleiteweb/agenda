<?php
require_once '../includes/config.php';

// Configurações de erro para desenvolvimento
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

// Função para formatar telefone
function formatarTelefone($telefone) {
    $telefone = preg_replace('/[^0-9]/', '', $telefone);
    $length = strlen($telefone);
    
    if ($length == 11) {
        return '('.substr($telefone, 0, 2).') '.substr($telefone, 2, 5).'-'.substr($telefone, 7);
    } elseif ($length == 10) {
        return '('.substr($telefone, 0, 2).') '.substr($telefone, 2, 4).'-'.substr($telefone, 6);
    } elseif ($length <= 9) {
        return substr($telefone, 0, $length-4).'-'.substr($telefone, -4);
    }
    
    return $telefone;
}

// Variáveis para controle
$aba_ativa = $_GET['aba'] ?? 'agendamentos';
$status = $_GET['status'] ?? 'todos';
$acao = $_GET['acao'] ?? '';
$id = $_GET['id'] ?? 0;
$pesquisa_cliente = trim($_GET['pesquisa_cliente'] ?? '');
$pesquisa_agendamento = trim($_GET['pesquisa_agendamento'] ?? '');

// Processar ações
if ($acao === 'excluir_cliente' && $id > 0) {
    try {
        // Verificar se o cliente tem agendamentos
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE cliente_id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result['total'] > 0) {
            $_SESSION['erro'] = "Não é possível excluir - cliente possui agendamentos vinculados";
        } else {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND tipo = 'cliente'");
            $stmt->execute([$id]);
            $_SESSION['sucesso'] = "Cliente excluído com sucesso";
        }
    } catch (PDOException $e) {
        $_SESSION['erro'] = "Erro ao excluir cliente: " . $e->getMessage();
    }
    redirect("admin.php?aba=clientes&pesquisa_cliente=$pesquisa_cliente");
}

// Processar exclusão de agendamento
if ($acao === 'excluir_agendamento' && $id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM agendamentos WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['sucesso'] = "Agendamento excluído com sucesso";
    } catch (PDOException $e) {
        $_SESSION['erro'] = "Erro ao excluir agendamento: " . $e->getMessage();
    }
    redirect("admin.php?aba=agendamentos&status=$status&pesquisa_agendamento=$pesquisa_agendamento");
}

// Processar edição de cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_cliente'])) {
    $id = (int)$_POST['id'];
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $telefone = trim($_POST['telefone']);
    
    // Validações básicas
    if (empty($nome) || empty($email) || empty($telefone)) {
        $_SESSION['erro'] = "Todos os campos são obrigatórios";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['erro'] = "E-mail inválido";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ?, telefone = ? WHERE id = ? AND tipo = 'cliente'");
            $stmt->execute([$nome, $email, $telefone, $id]);
            $_SESSION['sucesso'] = "Cliente atualizado com sucesso";
        } catch (PDOException $e) {
            $_SESSION['erro'] = "Erro ao atualizar cliente: " . $e->getMessage();
        }
    }
    redirect("admin.php?aba=clientes&pesquisa_cliente=$pesquisa_cliente");
}

try {
    // Buscar agendamentos
    if ($aba_ativa == 'agendamentos') {
        $query_agendamentos = "
            SELECT a.*, 
                   u.nome as cliente_nome, u.email as cliente_email,
                   p.nome as profissional_nome, 
                   s.nome as servico_nome, s.preco as servico_preco
            FROM agendamentos a
            JOIN usuarios u ON a.cliente_id = u.id AND u.tipo = 'cliente'
            JOIN profissionais p ON a.profissional_id = p.id
            JOIN servicos s ON a.servico_id = s.id
        ";
        
        $where = [];
        $params = [];
        
        if (in_array($status, ['pendente', 'confirmado', 'cancelado', 'concluido'])) {
            $where[] = "a.status = ?";
            $params[] = $status;
        }
        
        if (!empty($pesquisa_agendamento)) {
            $where[] = "(u.nome LIKE ? OR u.email LIKE ? OR p.nome LIKE ? OR s.nome LIKE ?)";
            $search_term = "%$pesquisa_agendamento%";
            $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        }
        
        if (!empty($where)) {
            $query_agendamentos .= " WHERE " . implode(" AND ", $where);
        }
        
        $query_agendamentos .= " ORDER BY a.data_agendamento DESC";
        
        $stmt = $pdo->prepare($query_agendamentos);
        $stmt->execute($params);
        $agendamentos = $stmt->fetchAll();
    }

    // Buscar clientes - CORREÇÃO: Adicionado DISTINCT para evitar duplicatas
    if ($aba_ativa == 'clientes') {
        $query = "SELECT DISTINCT u.* 
                 FROM usuarios u 
                 WHERE u.tipo = 'cliente'";
        
        $params = [];
        
        if (!empty($pesquisa_cliente)) {
            $query .= " AND (u.email LIKE ? OR u.nome LIKE ?)";
            $search_term = "%$pesquisa_cliente%";
            $params = [$search_term, $search_term];
        }
        
        $query .= " ORDER BY u.nome ASC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $clientes = $stmt->fetchAll();
        
        // Buscar contagem de agendamentos para cada cliente
        if ($clientes) {
            foreach ($clientes as &$cliente) {
                $stmt_agendamentos = $pdo->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE cliente_id = ?");
                $stmt_agendamentos->execute([$cliente['id']]);
                $cliente['total_agendamentos'] = $stmt_agendamentos->fetch()['total'];
            }
            unset($cliente); // Quebra a referência
        }
    }

} catch (PDOException $e) {
    $error = $e->getMessage();
}

// Verificar mensagens de sessão
$sucesso = $_SESSION['sucesso'] ?? '';
$erro = $_SESSION['erro'] ?? '';
unset($_SESSION['sucesso'], $_SESSION['erro']);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin - Sistema de Agendamento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
        }
        
        body {
            background-color: var(--secondary-color);
            font-family: 'Nunito', sans-serif;
        }
        
        .navbar {
            background-color: var(--primary-color) !important;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: 0.35rem 0.35rem 0 0 !important;
        }
        
        .nav-tabs .nav-link {
            color: #6e707e;
            font-weight: 600;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            border-bottom: 2px solid var(--primary-color);
        }
        
        .badge-agendamentos {
            font-size: 0.8em;
            min-width: 25px;
        }
        
        .status-pendente { color: var(--warning-color); }
        .status-confirmado { color: var(--success-color); }
        .status-cancelado { color: var(--danger-color); }
        .status-concluido { color: var(--info-color); }
        
        .search-container {
            position: relative;
            margin-bottom: 20px;
        }
        
        .search-container i {
            position: absolute;
            top: 10px;
            left: 10px;
            color: #6c757d;
        }
        
        .search-container input {
            padding-left: 35px;
            border-radius: 20px;
            border: 1px solid #d1d3e2;
        }
        
        .header-with-search {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .status-filter {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .pagination .page-link {
            color: var(--primary-color);
        }
        
        .table th {
            background-color: #f8f9fc;
            color: #4e73df;
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
        }
        
        /* Estilo para tabela rolável */
        .table-container {
            max-height: 600px;
            overflow-y: auto;
            margin-bottom: 20px;
        }
        
        .table-container thead th {
            position: sticky;
            top: 0;
            background-color: #f8f9fc;
            z-index: 10;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="bi bi-calendar-check"></i> Sistema de Agendamento
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="admin_profissionais.php">
                            <i class="bi bi-people"></i> Profissionais
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_servicos.php">
                            <i class="bi bi-list-task"></i> Serviços
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="bi bi-box-arrow-right"></i> Sair
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row">
            <div class="col-12">
                <!-- Abas de navegação -->
                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <a class="nav-link <?= $aba_ativa == 'agendamentos' ? 'active' : '' ?>" 
                           href="admin.php?aba=agendamentos">
                            <i class="bi bi-calendar-check"></i> Agendamentos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $aba_ativa == 'clientes' ? 'active' : '' ?>" 
                           href="admin.php?aba=clientes">
                            <i class="bi bi-people"></i> Clientes
                        </a>
                    </li>
                </ul>

                <!-- Mensagens de feedback -->
                <?php if ($sucesso): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle"></i> <?= $sucesso ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($erro): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle"></i> <?= $erro ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow">
                    <?php if ($aba_ativa == 'agendamentos'): ?>
                        <!-- Conteúdo da aba de agendamentos -->
                        <div class="card-header">
                            <div class="header-with-search">
                                <h3 class="mb-0"><i class="bi bi-calendar-check"></i> Agendamentos</h3>
                                <form method="get" action="admin.php" class="d-flex align-items-center">
                                    <input type="hidden" name="aba" value="agendamentos">
                                    <input type="hidden" name="status" value="<?= $status ?>">
                                    <div class="search-container me-2">
                                        <i class="bi bi-search"></i>
                                        <input type="text" class="form-control" name="pesquisa_agendamento" 
                                               placeholder="Pesquisar..." value="<?= htmlspecialchars($pesquisa_agendamento) ?>">
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-search"></i> Buscar
                                    </button>
                                    <?php if (!empty($pesquisa_agendamento)): ?>
                                        <a href="admin.php?aba=agendamentos&status=<?= $status ?>" class="btn btn-outline-light ms-2">
                                            <i class="bi bi-x-circle"></i> Limpar
                                        </a>
                                    <?php endif; ?>
                                </form>
                            </div>
                            <div class="status-filter mt-2">
                                <a href="admin.php?aba=agendamentos&status=pendente<?= !empty($pesquisa_agendamento) ? '&pesquisa_agendamento='.urlencode($pesquisa_agendamento) : '' ?>" 
                                   class="btn btn-sm btn-<?= $status == 'pendente' ? 'warning' : 'warning' ?>">
                                   <i class="bi bi-clock"></i> Pendentes
                                </a>
                                <a href="admin.php?aba=agendamentos&status=confirmado<?= !empty($pesquisa_agendamento) ? '&pesquisa_agendamento='.urlencode($pesquisa_agendamento) : '' ?>" 
                                   class="btn btn-sm btn-<?= $status == 'confirmado' ? 'success' : 'success' ?>">
                                   <i class="bi bi-check-circle"></i> Confirmados
                                </a>
                                <a href="admin.php?aba=agendamentos&status=cancelado<?= !empty($pesquisa_agendamento) ? '&pesquisa_agendamento='.urlencode($pesquisa_agendamento) : '' ?>" 
                                   class="btn btn-sm btn-<?= $status == 'cancelado' ? 'danger' : 'danger' ?>">
                                   <i class="bi bi-x-circle"></i> Cancelados
                                </a>
                                <a href="admin.php?aba=agendamentos&status=concluido<?= !empty($pesquisa_agendamento) ? '&pesquisa_agendamento='.urlencode($pesquisa_agendamento) : '' ?>" 
                                   class="btn btn-sm btn-<?= $status == 'concluido' ? 'info' : 'info' ?>">
                                   <i class="bi bi-check2-all"></i> Concluídos
                                </a>
                                <a href="admin.php?aba=agendamentos<?= !empty($pesquisa_agendamento) ? '&pesquisa_agendamento='.urlencode($pesquisa_agendamento) : '' ?>" 
                                   class="btn btn-sm btn-<?= $status == 'todos' ? 'primary' : 'primary' ?>">
                                   <i class="bi bi-list-ul"></i> Todos
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($agendamentos)): ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Nenhum agendamento encontrado<?= !empty($pesquisa_agendamento) ? ' com o termo pesquisado' : '' ?>.
                                </div>
                            <?php else: ?>
                                <div class="table-container">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Data/Hora</th>
                                                <th>Cliente</th>
                                                <th>Profissional</th>
                                                <th>Serviço</th>
                                                <th>Valor</th>
                                                <th>Status</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($agendamentos as $agendamento): ?>
                                                <tr>
                                                    <td><?= $agendamento['id'] ?></td>
                                                    <td><?= date('d/m/Y H:i', strtotime($agendamento['data_agendamento'])) ?></td>
                                                    <td>
                                                        <?= htmlspecialchars($agendamento['cliente_nome']) ?><br>
                                                        <small class="text-muted"><?= htmlspecialchars($agendamento['cliente_email']) ?></small>
                                                    </td>
                                                    <td><?= htmlspecialchars($agendamento['profissional_nome']) ?></td>
                                                    <td><?= htmlspecialchars($agendamento['servico_nome']) ?></td>
                                                    <td>R$ <?= number_format($agendamento['servico_preco'], 2, ',', '.') ?></td>
                                                    <td>
                                                        <span class="status-<?= $agendamento['status'] ?>">
                                                            <i class="bi bi-<?= 
                                                                $agendamento['status'] == 'pendente' ? 'clock' : 
                                                                ($agendamento['status'] == 'confirmado' ? 'check-circle' : 
                                                                ($agendamento['status'] == 'cancelado' ? 'x-circle' : 'check2-all')) 
                                                            ?>"></i>
                                                            <?= ucfirst($agendamento['status']) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <?php if ($agendamento['status'] == 'pendente'): ?>
                                                                <a href="admin_confirmar_agendamento.php?id=<?= $agendamento['id'] ?>" class="btn btn-sm btn-success" title="Confirmar">
                                                                    <i class="bi bi-check-circle"></i>
                                                                </a>
                                                                <a href="admin_cancelar_agendamento.php?id=<?= $agendamento['id'] ?>" class="btn btn-sm btn-danger" title="Cancelar">
                                                                    <i class="bi bi-x-circle"></i>
                                                                </a>
                                                            <?php elseif ($agendamento['status'] == 'confirmado'): ?>
                                                                <a href="admin_concluir_agendamento.php?id=<?= $agendamento['id'] ?>" class="btn btn-sm btn-primary" title="Concluir">
                                                                    <i class="bi bi-check2-all"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                            <a href="admin.php?aba=agendamentos&acao=excluir_agendamento&id=<?= $agendamento['id'] ?>&status=<?= $status ?>&pesquisa_agendamento=<?= urlencode($pesquisa_agendamento) ?>" 
                                                               class="btn btn-sm btn-outline-danger"
                                                               onclick="return confirm('Tem certeza que deseja excluir este agendamento?')"
                                                               title="Excluir">
                                                                <i class="bi bi-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($aba_ativa == 'clientes'): ?>
                        <!-- Conteúdo da aba de clientes -->
                        <div class="card-header">
                            <div class="header-with-search">
                                <h3 class="mb-0"><i class="bi bi-people"></i> Clientes Cadastrados</h3>
                                <form method="get" action="admin.php" class="d-flex align-items-center">
                                    <input type="hidden" name="aba" value="clientes">
                                    <div class="search-container me-2">
                                        <i class="bi bi-search"></i>
                                        <input type="text" class="form-control" name="pesquisa_cliente" 
                                               placeholder="Pesquisar por nome ou e-mail..." value="<?= htmlspecialchars($pesquisa_cliente) ?>">
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-search"></i> Buscar
                                    </button>
                                    <?php if (!empty($pesquisa_cliente)): ?>
                                        <a href="admin.php?aba=clientes" class="btn btn-outline-light ms-2">
                                            <i class="bi bi-x-circle"></i> Limpar
                                        </a>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($clientes)): ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Nenhum cliente encontrado<?= !empty($pesquisa_cliente) ? ' com o termo pesquisado' : '' ?>.
                                </div>
                            <?php else: ?>
                                <div class="table-container">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nome</th>
                                                <th>Email</th>
                                                <th>Telefone</th>
                                                <th>Cadastro</th>
                                                <th>Agendamentos</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($clientes as $cliente): ?>
                                                <tr>
                                                    <td><?= $cliente['id'] ?></td>
                                                    <td><?= htmlspecialchars($cliente['nome']) ?></td>
                                                    <td><?= htmlspecialchars($cliente['email']) ?></td>
                                                    <td><?= formatarTelefone(htmlspecialchars($cliente['telefone'])) ?></td>
                                                    <td><?= date('d/m/Y', strtotime($cliente['data_cadastro'])) ?></td>
                                                    <td>
                                                        <span class="badge bg-primary rounded-pill badge-agendamentos">
                                                            <?= $cliente['total_agendamentos'] ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <button class="btn btn-sm btn-warning editar-cliente" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#modalEditarCliente"
                                                                    data-id="<?= $cliente['id'] ?>"
                                                                    data-nome="<?= htmlspecialchars($cliente['nome']) ?>"
                                                                    data-email="<?= htmlspecialchars($cliente['email']) ?>"
                                                                    data-telefone="<?= htmlspecialchars($cliente['telefone']) ?>"
                                                                    title="Editar">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <a href="admin.php?aba=clientes&acao=excluir_cliente&id=<?= $cliente['id'] ?>&pesquisa_cliente=<?= urlencode($pesquisa_cliente) ?>" 
                                                               class="btn btn-sm btn-danger"
                                                               onclick="return confirm('Tem certeza que deseja excluir este cliente?')"
                                                               title="Excluir">
                                                                <i class="bi bi-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para edição de cliente -->
    <div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-labelledby="modalEditarClienteLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="admin.php">
                    <input type="hidden" name="editar_cliente">
                    <input type="hidden" name="id" id="editarClienteId">
                    <input type="hidden" name="pesquisa_cliente" value="<?= htmlspecialchars($pesquisa_cliente) ?>">
                    
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="modalEditarClienteLabel">
                            <i class="bi bi-person-gear"></i> Editar Cliente
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editarClienteNome" class="form-label">Nome</label>
                            <input type="text" class="form-control" id="editarClienteNome" name="nome" required>
                        </div>
                        <div class="mb-3">
                            <label for="editarClienteEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="editarClienteEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="editarClienteTelefone" class="form-label">Telefone</label>
                            <input type="text" class="form-control" id="editarClienteTelefone" name="telefone" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Inicializar modal de edição
        document.querySelectorAll('.editar-cliente').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const nome = this.getAttribute('data-nome');
                const email = this.getAttribute('data-email');
                const telefone = this.getAttribute('data-telefone');
                
                document.getElementById('editarClienteId').value = id;
                document.getElementById('editarClienteNome').value = nome;
                document.getElementById('editarClienteEmail').value = email;
                document.getElementById('editarClienteTelefone').value = telefone;
            });
        });

        // Máscara para telefone
        document.getElementById('editarClienteTelefone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.substring(0, 11);
            
            if (value.length > 0) {
                value = value.replace(/^(\d{2})(\d)/g, '($1) $2');
                if (value.length > 10) {
                    value = value.replace(/(\d)(\d{4})$/, '$1-$2');
                }
            }
            
            e.target.value = value;
        });
    </script>
</body>
</html>