<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$profissionais = [];
$error = '';

// Processar exclusão de profissional
if (isset($_GET['acao'])) {
    if ($_GET['acao'] === 'excluir' && isset($_GET['id'])) {
        $profissional_id = (int)$_GET['id'];
        
        try {
            // Iniciar transação para garantir a integridade dos dados
            $pdo->beginTransaction();
            
            // 1. Excluir os horários do profissional
            $stmt = $pdo->prepare("DELETE FROM agenda_profissional WHERE profissional_id = ?");
            $stmt->execute([$profissional_id]);
            
            // 2. Verificar se o profissional tem agendamentos futuros
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE profissional_id = ? AND data_agendamento > NOW()");
            $stmt->execute([$profissional_id]);
            $agendamentos_futuros = $stmt->fetchColumn();
            
            if ($agendamentos_futuros > 0) {
                throw new Exception("Não é possível excluir - profissional possui agendamentos futuros");
            }
            
            // 3. Excluir o profissional
            $stmt = $pdo->prepare("DELETE FROM profissionais WHERE id = ?");
            $stmt->execute([$profissional_id]);
            
            $pdo->commit();
            $_SESSION['sucesso'] = "Profissional excluído com sucesso";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['erro'] = $e->getMessage();
        }
        
        redirect('admin_profissionais.php');
    }
}

// Processar adição/edição de profissional
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? 0;
    $nome = $_POST['nome'] ?? '';
    $especialidade = $_POST['especialidade'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    try {
        if ($id > 0) {
            // Editar profissional existente
            $stmt = $pdo->prepare("
                UPDATE profissionais 
                SET nome = ?, especialidade = ?, ativo = ? 
                WHERE id = ?
            ");
            $stmt->execute([$nome, $especialidade, $ativo, $id]);
            $_SESSION['sucesso'] = "Profissional atualizado com sucesso";
        } else {
            // Adicionar novo profissional
            $stmt = $pdo->prepare("
                INSERT INTO profissionais (nome, especialidade, ativo) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$nome, $especialidade, $ativo]);
            $_SESSION['sucesso'] = "Profissional cadastrado com sucesso";
        }
        
        redirect('admin_profissionais.php');
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

try {
    $stmt = $pdo->query("SELECT * FROM profissionais ORDER BY nome");
    $profissionais = $stmt->fetchAll();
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
    <title>Profissionais - Sistema de Agendamento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .badge-status {
            font-size: 0.85em;
            padding: 5px 8px;
        }
        .btn-action {
            width: 40px;
            padding: 0.25rem 0.5rem;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Agendamentos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_servicos.php">Serviços</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Sair</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0">Gerenciar Profissionais</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($sucesso): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <?= $sucesso ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($erro): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <?= $erro ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h4>Adicionar/Editar Profissional</h4>
                                <form method="post">
                                    <input type="hidden" name="id" id="profissional_id" value="0">
                                    <div class="mb-3">
                                        <label for="nome" class="form-label">Nome</label>
                                        <input type="text" class="form-control" id="nome" name="nome" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="especialidade" class="form-label">Especialidade</label>
                                        <input type="text" class="form-control" id="especialidade" name="especialidade" required>
                                    </div>
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="ativo" name="ativo" checked>
                                        <label class="form-check-label" for="ativo">Ativo</label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Salvar</button>
                                    <button type="button" id="btnCancelar" class="btn btn-secondary" style="display: none;">Cancelar</button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <h4>Lista de Profissionais</h4>
                                <?php if (empty($profissionais)): ?>
                                    <div class="alert alert-info">Nenhum profissional cadastrado.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Nome</th>
                                                    <th>Especialidade</th>
                                                    <th>Status</th>
                                                    <th>Ações</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($profissionais as $prof): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($prof['nome']) ?></td>
                                                        <td><?= htmlspecialchars($prof['especialidade']) ?></td>
                                                        <td>
                                                            <span class="badge rounded-pill badge-status <?= $prof['ativo'] ? 'bg-success' : 'bg-danger' ?>">
                                                                <?= $prof['ativo'] ? 'Ativo' : 'Inativo' ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex gap-1">
                                                                <button class="btn btn-sm btn-warning btn-editar" 
                                                                        data-id="<?= $prof['id'] ?>"
                                                                        data-nome="<?= htmlspecialchars($prof['nome']) ?>"
                                                                        data-especialidade="<?= htmlspecialchars($prof['especialidade']) ?>"
                                                                        data-ativo="<?= $prof['ativo'] ?>">
                                                                    <i class="bi bi-pencil"></i>
                                                                </button>
                                                                
                                                                <a href="admin_profissional_agenda.php?id=<?= $prof['id'] ?>" 
                                                                   class="btn btn-sm btn-info btn-action"
                                                                   title="Gerenciar Agenda">
                                                                    <i class="bi bi-calendar"></i>
                                                                </a>
                                                                
                                                                <a href="admin_profissionais.php?acao=excluir&id=<?= $prof['id'] ?>" 
                                                                   class="btn btn-sm btn-danger btn-action"
                                                                   title="Excluir"
                                                                   onclick="return confirm('Tem certeza que deseja excluir este profissional? Todos os horários serão removidos.')">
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Editar profissional
            document.querySelectorAll('.btn-editar').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const nome = this.getAttribute('data-nome');
                    const especialidade = this.getAttribute('data-especialidade');
                    const ativo = this.getAttribute('data-ativo') === '1';
                    
                    document.getElementById('profissional_id').value = id;
                    document.getElementById('nome').value = nome;
                    document.getElementById('especialidade').value = especialidade;
                    document.getElementById('ativo').checked = ativo;
                    
                    document.getElementById('btnCancelar').style.display = 'inline-block';
                    
                    // Rolagem suave até o formulário
                    document.querySelector('form').scrollIntoView({ 
                        behavior: 'smooth' 
                    });
                });
            });
            
            // Cancelar edição
            document.getElementById('btnCancelar').addEventListener('click', function() {
                document.getElementById('profissional_id').value = '0';
                document.getElementById('nome').value = '';
                document.getElementById('especialidade').value = '';
                document.getElementById('ativo').checked = true;
                this.style.display = 'none';
            });
        });
    </script>
</body>
</html>