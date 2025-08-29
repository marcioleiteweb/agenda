<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin() || !isset($_GET['id'])) {
    redirect('login.php');
}

$profissional_id = (int)$_GET['id'];
$profissional = [];
$agenda = [];
$horarios = [];
$dias_bloqueados = [];

try {
    // Buscar dados do profissional
    $stmt = $pdo->prepare("SELECT * FROM profissionais WHERE id = ?");
    $stmt->execute([$profissional_id]);
    $profissional = $stmt->fetch();
    
    if (!$profissional) {
        throw new Exception("Profissional não encontrado");
    }
    
    // Buscar agenda do profissional (dias da semana)
    $stmt = $pdo->prepare("SELECT * FROM agenda_profissional WHERE profissional_id = ? ORDER BY dia_semana, hora_inicio");
    $stmt->execute([$profissional_id]);
    $agenda = $stmt->fetchAll();
    
    // Buscar horários específicos (datas exatas)
    $stmt = $pdo->prepare("SELECT * FROM agenda_especifica WHERE profissional_id = ? ORDER BY data, hora_inicio");
    $stmt->execute([$profissional_id]);
    $horarios = $stmt->fetchAll();
    
    // Buscar dias bloqueados
    $stmt = $pdo->prepare("SELECT data FROM dias_bloqueados WHERE profissional_id = ?");
    $stmt->execute([$profissional_id]);
    $dias_bloqueados = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    // Processar ações
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['adicionar_data_especifica'])) {
            // Adicionar horário em data específica
            $data = $_POST['data'];
            $hora_inicio = $_POST['hora_inicio_especifica'];
            $hora_fim = $_POST['hora_fim_especifica'];
            
            $stmt = $pdo->prepare("
                INSERT INTO agenda_especifica 
                (profissional_id, data, hora_inicio, hora_fim) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$profissional_id, $data, $hora_inicio, $hora_fim]);
            
        } elseif (isset($_POST['bloquear_dia'])) {
            // Bloquear dia específico
            $data = $_POST['data_bloqueio'];
            
            $stmt = $pdo->prepare("
                INSERT INTO dias_bloqueados 
                (profissional_id, data) 
                VALUES (?, ?)
            ");
            $stmt->execute([$profissional_id, $data]);
            
        } elseif (isset($_POST['remover_horario_especifico'])) {
            // Remover horário específico
            $horario_id = (int)$_POST['horario_id'];
            $stmt = $pdo->prepare("DELETE FROM agenda_especifica WHERE id = ? AND profissional_id = ?");
            $stmt->execute([$horario_id, $profissional_id]);
            
        } elseif (isset($_POST['desbloquear_dia'])) {
            // Desbloquear dia
            $data = $_POST['data'];
            $stmt = $pdo->prepare("DELETE FROM dias_bloqueados WHERE profissional_id = ? AND data = ?");
            $stmt->execute([$profissional_id, $data]);
        }
        
        $_SESSION['sucesso'] = "Alterações salvas com sucesso";
        redirect("admin_profissional_agenda.php?id=$profissional_id");
    }
} catch (Exception $e) {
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
    <title>Agenda do Profissional - Sistema de Agendamento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
    <style>
        .fc-daygrid-day-number {
            font-size: 1.2em;
            font-weight: bold;
        }
        .fc-event {
            font-size: 0.9em;
            padding: 2px 4px;
        }
        .fc-day-disabled {
            background-color: #f8f9fa;
            opacity: 0.6;
        }
        #calendar {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
                        <h3 class="mb-0">Agenda do Profissional: <?= htmlspecialchars($profissional['nome']) ?></h3>
                    </div>
                    <div class="card-body">
                        <a href="admin_profissionais.php" class="btn btn-secondary mb-3">Voltar</a>
                        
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
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h4>Adicionar Horário Específico</h4>
                                <form method="post" class="mb-4">
                                    <div class="mb-3">
                                        <label for="data_especifica" class="form-label">Data</label>
                                        <input type="date" class="form-control" id="data_especifica" name="data" required>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="hora_inicio_especifica" class="form-label">Hora Início</label>
                                            <input type="time" class="form-control" id="hora_inicio_especifica" name="hora_inicio_especifica" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="hora_fim_especifica" class="form-label">Hora Fim</label>
                                            <input type="time" class="form-control" id="hora_fim_especifica" name="hora_fim_especifica" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="adicionar_data_especifica" class="btn btn-primary">Adicionar</button>
                                </form>
                                
                                <h4>Bloquear Dia</h4>
                                <form method="post">
                                    <div class="mb-3">
                                        <label for="data_bloqueio" class="form-label">Data</label>
                                        <input type="date" class="form-control" id="data_bloqueio" name="data_bloqueio" required>
                                    </div>
                                    <button type="submit" name="bloquear_dia" class="btn btn-danger">Bloquear Dia</button>
                                </form>
                            </div>
                            
                            <div class="col-md-6">
                                <h4>Horários Cadastrados</h4>
                                <?php if (empty($horarios) && empty($dias_bloqueados)): ?>
                                    <div class="alert alert-info">Nenhum horário cadastrado.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Tipo</th>
                                                    <th>Data/Dia</th>
                                                    <th>Horário</th>
                                                    <th>Ações</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($horarios as $horario): ?>
                                                    <tr>
                                                        <td>Específico</td>
                                                        <td><?= date('d/m/Y', strtotime($horario['data'])) ?></td>
                                                        <td>
                                                            <?= date('H:i', strtotime($horario['hora_inicio'])) ?> 
                                                            às 
                                                            <?= date('H:i', strtotime($horario['hora_fim'])) ?>
                                                        </td>
                                                        <td>
                                                            <form method="post" style="display: inline;">
                                                                <input type="hidden" name="horario_id" value="<?= $horario['id'] ?>">
                                                                <button type="submit" name="remover_horario_especifico" class="btn btn-sm btn-danger" 
                                                                        onclick="return confirm('Deseja realmente remover este horário?')">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                
                                                <?php foreach ($dias_bloqueados as $data): ?>
                                                    <tr>
                                                        <td>Bloqueado</td>
                                                        <td><?= date('d/m/Y', strtotime($data)) ?></td>
                                                        <td colspan="2">Dia inteiro</td>
                                                        <td>
                                                            <form method="post" style="display: inline;">
                                                                <input type="hidden" name="data" value="<?= $data ?>">
                                                                <button type="submit" name="desbloquear_dia" class="btn btn-sm btn-success" 
                                                                        onclick="return confirm('Deseja realmente desbloquear este dia?')">
                                                                    <i class="bi bi-unlock"></i>
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <h4 class="mb-3">Calendário</h4>
                        <div id="calendar"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/pt-br.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Configurar o calendário
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'pt-br',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: [
                    // Horários específicos
                    <?php foreach ($horarios as $horario): ?>
                        {
                            title: 'Horário Especial: <?= date('H:i', strtotime($horario['hora_inicio'])) ?> - <?= date('H:i', strtotime($horario['hora_fim'])) ?>',
                            start: '<?= $horario['data'] ?>T<?= $horario['hora_inicio'] ?>',
                            end: '<?= $horario['data'] ?>T<?= $horario['hora_fim'] ?>',
                            color: '#17a2b8'
                        },
                    <?php endforeach; ?>
                    
                    // Dias bloqueados
                    <?php foreach ($dias_bloqueados as $data): ?>
                        {
                            title: 'Dia Bloqueado',
                            start: '<?= $data ?>',
                            allDay: true,
                            color: '#dc3545',
                            display: 'background'
                        },
                    <?php endforeach; ?>
                ],
                businessHours: {
                    daysOfWeek: [1, 2, 3, 4, 5], // Dias úteis
                    startTime: '08:00',
                    endTime: '18:00'
                },
                dayHeaderFormat: { weekday: 'long' },
                slotMinTime: '08:00',
                slotMaxTime: '20:00',
                height: 'auto',
                nowIndicator: true,
                navLinks: true,
                editable: false,
                selectable: false
            });
            
            calendar.render();
            
            // Definir data mínima para os campos de data
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('data_especifica').min = today;
            document.getElementById('data_bloqueio').min = today;
        });
    </script>
</body>
</html>