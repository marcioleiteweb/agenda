<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$agendamentos = [];

try {
    $stmt = $pdo->prepare("
        SELECT a.*, p.nome as profissional_nome, s.nome as servico_nome, s.preco as servico_preco
        FROM agendamentos a
        JOIN profissionais p ON a.profissional_id = p.id
        JOIN servicos s ON a.servico_id = s.id
        WHERE a.cliente_id = ?
        ORDER BY a.data_agendamento DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $agendamentos = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Agendamentos - Sistema de Agendamento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Agendamento</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="agendar.php">Novo Agendamento</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Sair</a>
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
                        <h3 class="mb-0">Meus Agendamentos</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <?php if (empty($agendamentos)): ?>
                            <div class="alert alert-info">Você não possui agendamentos.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Data/Hora</th>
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
                                                <td><?php echo date('d/m/Y H:i', strtotime($agendamento['data_agendamento'])); ?></td>
                                                <td><?php echo htmlspecialchars($agendamento['profissional_nome']); ?></td>
                                                <td><?php echo htmlspecialchars($agendamento['servico_nome']); ?></td>
                                                <td>R$ <?php echo number_format($agendamento['servico_preco'], 2, ',', '.'); ?></td>
                                                <td>
                                                    <?php 
                                                    $status_class = '';
                                                    switch ($agendamento['status']) {
                                                        case 'pendente': $status_class = 'text-warning'; break;
                                                        case 'confirmado': $status_class = 'text-success'; break;
                                                        case 'cancelado': $status_class = 'text-danger'; break;
                                                        case 'concluido': $status_class = 'text-primary'; break;
                                                    }
                                                    ?>
                                                    <span class="<?php echo $status_class; ?>">
                                                        <?php echo ucfirst($agendamento['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($agendamento['status'] == 'pendente' || $agendamento['status'] == 'confirmado'): ?>
                                                        <a href="cancelar_agendamento.php?id=<?php echo $agendamento['id']; ?>" 
                                                           class="btn btn-sm btn-danger" 
                                                           onclick="return confirm('Deseja realmente cancelar este agendamento?')">
                                                            Cancelar
                                                        </a>
                                                    <?php endif; ?>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>