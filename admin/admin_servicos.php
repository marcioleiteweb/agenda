<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$servicos = [];
$profissionais = [];
$error = '';

// Processar exclusão de serviço
if (isset($_GET['acao'])) {
    if ($_GET['acao'] === 'excluir' && isset($_GET['id'])) {
        $servico_id = (int)$_GET['id'];
        
        try {
            // Verificar se o serviço está vinculado a agendamentos
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE servico_id = ?");
            $stmt->execute([$servico_id]);
            $agendamentos = $stmt->fetchColumn();
            
            if ($agendamentos > 0) {
                throw new Exception("Não é possível excluir - serviço possui agendamentos vinculados");
            }
            
            // Remover associações com profissionais primeiro
            $stmt = $pdo->prepare("DELETE FROM profissional_servico WHERE servico_id = ?");
            $stmt->execute([$servico_id]);
            
            // Excluir o serviço
            $stmt = $pdo->prepare("DELETE FROM servicos WHERE id = ?");
            $stmt->execute([$servico_id]);
            
            $_SESSION['sucesso'] = "Serviço excluído com sucesso";
        } catch (Exception $e) {
            $_SESSION['erro'] = $e->getMessage();
        }
        
        redirect('admin_servicos.php');
    }
}

// Processar adição/edição de serviço
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? 0;
    $nome = $_POST['nome'] ?? '';
    $descricao = $_POST['descricao'] ?? '';
    $duracao = $_POST['duracao'] ?? 30;
    $preco = $_POST['preco'] ?? 0;
    $profissionais_ids = $_POST['profissionais'] ?? [];
    
    try {
        $pdo->beginTransaction();
        
        if ($id > 0) {
            // Editar serviço existente
            $stmt = $pdo->prepare("
                UPDATE servicos 
                SET nome = ?, descricao = ?, duracao = ?, preco = ? 
                WHERE id = ?
            ");
            $stmt->execute([$nome, $descricao, $duracao, $preco, $id]);
        } else {
            // Adicionar novo serviço
            $stmt = $pdo->prepare("
                INSERT INTO servicos (nome, descricao, duracao, preco) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$nome, $descricao, $duracao, $preco]);
            $id = $pdo->lastInsertId();
        }
        
        // Atualizar associações com profissionais
        if ($id > 0) {
            // Remover associações existentes
            $stmt = $pdo->prepare("DELETE FROM profissional_servico WHERE servico_id = ?");
            $stmt->execute([$id]);
            
            // Adicionar novas associações
            if (!empty($profissionais_ids)) {
                $stmt = $pdo->prepare("INSERT INTO profissional_servico (profissional_id, servico_id) VALUES (?, ?)");
                foreach ($profissionais_ids as $prof_id) {
                    $stmt->execute([$prof_id, $id]);
                }
            }
        }
        
        $pdo->commit();
        $_SESSION['sucesso'] = "Serviço salvo com sucesso";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
    
    redirect('admin_servicos.php');
}

try {
    // Buscar serviços
    $stmt = $pdo->query("
        SELECT s.*, 
               GROUP_CONCAT(ps.profissional_id) AS profissionais_ids
        FROM servicos s
        LEFT JOIN profissional_servico ps ON s.id = ps.servico_id
        GROUP BY s.id
        ORDER BY s.nome
    ");
    $servicos = $stmt->fetchAll();
    
    // Buscar profissionais para o select
    $stmt = $pdo->query("SELECT id, nome, especialidade FROM profissionais WHERE ativo = 1 ORDER BY nome");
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
    <title>Serviços - Sistema de Agendamento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
            padding: 5px;
        }
        .badge-profissional {
            background-color: #6c757d;
            margin-right: 5px;
            margin-bottom: 5px;
        }
        .profissional-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        .profissional-card:hover {
            border-color: #0d6efd;
            box-shadow: 0 0 10px rgba(13, 110, 253, 0.2);
        }
        .profissional-card.selected {
            background-color: #e7f1ff;
            border-color: #0d6efd;
        }
        .profissional-img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
        }
        .profissional-info {
            flex: 1;
        }
        .profissional-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        .profissional-especialidade {
            color: #6c757d;
            font-size: 0.9em;
        }
        .profissionais-container {
            max-height: 400px;
            overflow-y: auto;
            padding-right: 10px;
        }
        .profissionais-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .search-container {
            position: relative;
            margin-bottom: 15px;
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
                        <a class="nav-link" href="admin_profissionais.php">Profissionais</a>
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
                        <h3 class="mb-0">Gerenciar Serviços</h3>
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
                                <h4>Adicionar/Editar Serviço</h4>
                                <form method="post">
                                    <input type="hidden" name="id" id="servico_id" value="0">
                                    <div class="mb-3">
                                        <label for="nome" class="form-label">Nome</label>
                                        <input type="text" class="form-control" id="nome" name="nome" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="descricao" class="form-label">Descrição</label>
                                        <textarea class="form-control" id="descricao" name="descricao" rows="3"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="duracao" class="form-label">Duração (minutos)</label>
                                        <input type="number" class="form-control" id="duracao" name="duracao" min="15" step="15" value="30" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="preco" class="form-label">Preço (R$)</label>
                                        <input type="number" class="form-control" id="preco" name="preco" min="0" step="0.01" value="0" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Profissionais</label>
                                        <div class="profissionais-container">
                                            <div class="profissionais-header">
                                                <h5>Selecione os profissionais</h5>
                                                <small class="text-muted" id="selected-count">0 selecionados</small>
                                            </div>
                                            <div class="search-container">
                                                <i class="bi bi-search"></i>
                                                <input type="text" class="form-control" id="profissional-search" placeholder="Buscar profissionais...">
                                            </div>
                                            <div id="profissionais-list">
                                                <?php foreach ($profissionais as $prof): ?>
                                                    <div class="profissional-card d-flex align-items-center mb-2" data-id="<?= $prof['id'] ?>">
                                                        <img src="../uploads/profissionais/<?= $prof['id'] ?>.jpg" class="profissional-img" onerror="this.src='../img/default-profile.jpg'">
                                                        <div class="profissional-info">
                                                            <div class="profissional-name"><?= htmlspecialchars($prof['nome']) ?></div>
                                                            <div class="profissional-especialidade"><?= htmlspecialchars($prof['especialidade']) ?></div>
                                                        </div>
                                                        <input type="checkbox" name="profissionais[]" value="<?= $prof['id'] ?>" class="profissional-checkbox d-none">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Salvar</button>
                                    <button type="button" id="btnCancelar" class="btn btn-secondary" style="display: none;">Cancelar</button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <h4>Lista de Serviços</h4>
                                <?php if (empty($servicos)): ?>
                                    <div class="alert alert-info">Nenhum serviço cadastrado.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Nome</th>
                                                    <th>Duração</th>
                                                    <th>Preço</th>
                                                    <th>Profissionais</th>
                                                    <th>Ações</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($servicos as $servico): 
                                                    // Buscar profissionais associados a este serviço
                                                    $stmt = $pdo->prepare("
                                                        SELECT p.id, p.nome, p.especialidade 
                                                        FROM profissionais p
                                                        JOIN profissional_servico ps ON p.id = ps.profissional_id
                                                        WHERE ps.servico_id = ?
                                                    ");
                                                    $stmt->execute([$servico['id']]);
                                                    $profissionais_servico = $stmt->fetchAll();
                                                ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?= htmlspecialchars($servico['nome']) ?></strong><br>
                                                            <small><?= htmlspecialchars($servico['descricao']) ?></small>
                                                        </td>
                                                        <td><?= $servico['duracao'] ?> min</td>
                                                        <td>R$ <?= number_format($servico['preco'], 2, ',', '.') ?></td>
                                                        <td>
                                                            <?php foreach ($profissionais_servico as $prof): ?>
                                                                <div class="d-flex align-items-center mb-1">
                                                                    <img src="../uploads/profissionais/<?= $prof['id'] ?>.jpg" class="profissional-img" style="width: 30px; height: 30px;" onerror="this.src='../img/default-profile.jpg'">
                                                                    <div>
                                                                        <div><?= htmlspecialchars($prof['nome']) ?></div>
                                                                        <small class="text-muted"><?= htmlspecialchars($prof['especialidade']) ?></small>
                                                                    </div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group">
                                                                <button class="btn btn-sm btn-warning btn-editar" 
                                                                        data-id="<?= $servico['id'] ?>"
                                                                        data-nome="<?= htmlspecialchars($servico['nome']) ?>"
                                                                        data-descricao="<?= htmlspecialchars($servico['descricao']) ?>"
                                                                        data-duracao="<?= $servico['duracao'] ?>"
                                                                        data-preco="<?= $servico['preco'] ?>"
                                                                        data-profissionais="<?= $servico['profissionais_ids'] ?>">
                                                                    <i class="bi bi-pencil"></i> Editar
                                                                </button>
                                                                <a href="admin_servicos.php?acao=excluir&id=<?= $servico['id'] ?>" 
                                                                   class="btn btn-sm btn-danger"
                                                                   onclick="return confirm('Tem certeza que deseja excluir este serviço?')">
                                                                    <i class="bi bi-trash"></i> Excluir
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
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script>
        $(document).ready(function() {
            // Seleção de profissionais
            $('.profissional-card').on('click', function() {
                const checkbox = $(this).find('.profissional-checkbox');
                checkbox.prop('checked', !checkbox.prop('checked'));
                $(this).toggleClass('selected');
                updateSelectedCount();
            });

            // Busca de profissionais
            $('#profissional-search').on('keyup', function() {
                const searchTerm = $(this).val().toLowerCase();
                $('#profissionais-list .profissional-card').each(function() {
                    const name = $(this).find('.profissional-name').text().toLowerCase();
                    const specialty = $(this).find('.profissional-especialidade').text().toLowerCase();
                    if (name.includes(searchTerm) || specialty.includes(searchTerm)) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            });

            // Atualizar contador de selecionados
            function updateSelectedCount() {
                const count = $('.profissional-checkbox:checked').length;
                $('#selected-count').text(count + ' selecionado' + (count !== 1 ? 's' : ''));
            }

            // Editar serviço
            $('.btn-editar').on('click', function() {
                const id = $(this).data('id');
                const nome = $(this).data('nome');
                const descricao = $(this).data('descricao');
                const duracao = $(this).data('duracao');
                const preco = $(this).data('preco');
                const profissionais = $(this).data('profissionais') ? $(this).data('profissionais').split(',') : [];
                
                $('#servico_id').val(id);
                $('#nome').val(nome);
                $('#descricao').val(descricao);
                $('#duracao').val(duracao);
                $('#preco').val(preco);
                
                // Desmarcar todos
                $('.profissional-checkbox').prop('checked', false);
                $('.profissional-card').removeClass('selected');
                
                // Marcar os profissionais associados
                profissionais.forEach(profId => {
                    $(`.profissional-card[data-id="${profId}"]`).addClass('selected').find('.profissional-checkbox').prop('checked', true);
                });
                
                updateSelectedCount();
                $('#btnCancelar').show();
                
                // Rolagem suave até o formulário
                $('html, body').animate({
                    scrollTop: $('form').offset().top - 20
                }, 500);
            });
            
            // Cancelar edição
            $('#btnCancelar').on('click', function() {
                $('#servico_id').val('0');
                $('#nome').val('');
                $('#descricao').val('');
                $('#duracao').val('30');
                $('#preco').val('0');
                $('.profissional-checkbox').prop('checked', false);
                $('.profissional-card').removeClass('selected');
                updateSelectedCount();
                $(this).hide();
            });

            // Inicializar contador
            updateSelectedCount();
        });
    </script>
</body>
</html>