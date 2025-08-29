<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$profissionais = [];
$servicos = [];
$horarios_disponiveis = [];
$error = '';

try {
    // Buscar profissionais ativos
    $stmt = $pdo->query("
        SELECT p.* 
        FROM profissionais p
        WHERE p.ativo = TRUE
        ORDER BY p.nome
    ");
    $profissionais = $stmt->fetchAll();
    
    // Buscar serviços disponíveis
    $stmt = $pdo->query("SELECT * FROM servicos ORDER BY nome");
    $servicos = $stmt->fetchAll();
    
    // Se foi enviado um profissional e data, buscar horários disponíveis
    if (isset($_GET['profissional_id']) && isset($_GET['data'])) {
        $profissional_id = (int)$_GET['profissional_id'];
        $data = $_GET['data'];
        
        // Validar data (formato dd/mm/aaaa)
        $data_obj = DateTime::createFromFormat('d/m/Y', $data);
        if (!$data_obj) {
            throw new Exception("Data inválida. Por favor, use o formato dd/mm/aaaa");
        }
        
        $data_formatada = $data_obj->format('Y-m-d');
        $dia_semana = $data_obj->format('N'); // 1 (segunda) a 7 (domingo)
        
        // Verificar se o dia está bloqueado
        $stmt = $pdo->prepare("
            SELECT 1 FROM dias_bloqueados 
            WHERE profissional_id = ? AND data = ?
        ");
        $stmt->execute([$profissional_id, $data_formatada]);
        
        if ($stmt->fetch()) {
            throw new Exception("Este dia está bloqueado para agendamentos");
        }
        
        // Buscar agenda do profissional (horários regulares e específicos)
        $stmt = $pdo->prepare("
            (
                -- Horários regulares (por dia da semana)
                SELECT 
                    hora_inicio, 
                    hora_fim,
                    NULL as data_especifica
                FROM agenda_profissional 
                WHERE profissional_id = ? AND dia_semana = ?
            )
            UNION
            (
                -- Horários específicos para esta data
                SELECT 
                    hora_inicio, 
                    hora_fim,
                    data as data_especifica
                FROM agenda_especifica
                WHERE profissional_id = ? AND data = ?
            )
            ORDER BY hora_inicio
        ");
        $stmt->execute([$profissional_id, $dia_semana, $profissional_id, $data_formatada]);
        $agenda = $stmt->fetchAll();
        
        if ($agenda) {
            // Buscar agendamentos já marcados para esse profissional nesse dia
            $stmt = $pdo->prepare("
                SELECT TIME(data_agendamento) as hora 
                FROM agendamentos 
                WHERE profissional_id = ? 
                AND DATE(data_agendamento) = ?
                AND status IN ('pendente', 'confirmado')
            ");
            $stmt->execute([$profissional_id, $data_formatada]);
            $agendamentos = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            
            // Gerar horários disponíveis
            foreach ($agenda as $bloco) {
                $inicio = new DateTime($bloco['hora_inicio']);
                $fim = new DateTime($bloco['hora_fim']);
                
                $intervalo = new DateInterval('PT30M');
                $periodo = new DatePeriod($inicio, $intervalo, $fim);
                
                foreach ($periodo as $hora) {
                    $hora_formatada = $hora->format('H:i:s');
                    if (!in_array($hora_formatada, $agendamentos)) {
                        $horarios_disponiveis[] = [
                            'hora' => $hora_formatada,
                            'tipo' => $bloco['data_especifica'] ? 'especifico' : 'regular'
                        ];
                    }
                }
            }
        }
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
    <title>Agendamento - Sistema de Agendamento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <style>
        .horario-especial {
            background-color: #e7f5ff;
            border-left: 3px solid #339af0;
        }
        .horario-regular {
            background-color: #ebfbee;
            border-left: 3px solid #40c057;
        }
        .card-horario {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
        }
        .badge-tipo {
            font-size: 0.75em;
        }
    </style>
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
                        <a class="nav-link" href="meus_agendamentos.php">Meus Agendamentos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Sair</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0">Agendar Consulta</h3>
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
                        
                        <form id="formAgendamento" method="get" action="agendar.php">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="profissional_id" class="form-label">Profissional</label>
                                    <select class="form-select" id="profissional_id" name="profissional_id" required>
                                        <option value="">Selecione um profissional</option>
                                        <?php foreach ($profissionais as $prof): ?>
                                            <option value="<?= $prof['id'] ?>" <?= isset($_GET['profissional_id']) && $_GET['profissional_id'] == $prof['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($prof['nome']) ?> - <?= htmlspecialchars($prof['especialidade']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="data" class="form-label">Data</label>
                                    <input type="text" class="form-control" id="data" name="data" 
                                           placeholder="dd/mm/aaaa"
                                           value="<?= $_GET['data'] ?? '' ?>" required>
                                </div>
                            </div>
                            <div class="text-center mb-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Verificar Disponibilidade
                                </button>
                            </div>
                        </form>
                        
                        <?php if (!empty($horarios_disponiveis)): ?>
                            <hr>
                            <h4 class="mb-3">Horários Disponíveis - <?= $_GET['data'] ?></h4>
                            
                            <form method="post" action="process/processar_agendamento.php">
                                <input type="hidden" name="profissional_id" value="<?= $_GET['profissional_id'] ?>">
                                <input type="hidden" name="data" value="<?= $data_formatada ?>">
                                
                                <div class="mb-3">
                                    <label for="servico_id" class="form-label">Serviço</label>
                                    <select class="form-select" id="servico_id" name="servico_id" required>
                                        <option value="">Selecione um serviço</option>
                                        <?php foreach ($servicos as $servico): 
                                            // Verificar se o profissional oferece este serviço
                                            $stmt = $pdo->prepare("
                                                SELECT 1 FROM profissional_servico 
                                                WHERE profissional_id = ? AND servico_id = ?
                                            ");
                                            $stmt->execute([$_GET['profissional_id'], $servico['id']]);
                                            if ($stmt->fetch()): ?>
                                                <option value="<?= $servico['id'] ?>">
                                                    <?= htmlspecialchars($servico['nome']) ?> - R$ <?= number_format($servico['preco'], 2, ',', '.') ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Selecione um horário disponível</label>
                                    <div class="row">
                                        <?php foreach ($horarios_disponiveis as $horario): 
                                            $hora_formatada = date('H:i', strtotime($horario['hora']));
                                            $tipo = $horario['tipo'];
                                        ?>
                                            <div class="col-md-6 mb-2">
                                                <div class="card-horario <?= $tipo == 'especifico' ? 'horario-especial' : 'horario-regular' ?>">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="hora" 
                                                               id="hora<?= str_replace(':', '', $horario['hora']) ?>" 
                                                               value="<?= $horario['hora'] ?>" required>
                                                        <label class="form-check-label d-flex justify-content-between align-items-center" 
                                                               for="hora<?= str_replace(':', '', $horario['hora']) ?>">
                                                            <span>
                                                                <i class="bi bi-clock"></i> <?= $hora_formatada ?>
                                                            </span>
                                                            <span class="badge bg-<?= $tipo == 'especifico' ? 'info' : 'success' ?> badge-tipo">
                                                                <?= $tipo == 'especifico' ? 'Horário especial' : 'Horário regular' ?>
                                                            </span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="observacoes" class="form-label">Observações</label>
                                    <textarea class="form-control" id="observacoes" name="observacoes" rows="3"></textarea>
                                </div>
                                
                                <div class="text-center">
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-calendar-check"></i> Confirmar Agendamento
                                    </button>
                                </div>
                            </form>
                        <?php elseif (isset($_GET['profissional_id'])): ?>
                            <div class="alert alert-warning mt-3">
                                <i class="bi bi-exclamation-triangle"></i> 
                                Nenhum horário disponível para esta data. Por favor, selecione outra data.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Configuração do datepicker em português
            flatpickr("#data", {
                locale: "pt",
                dateFormat: "d/m/Y",
                minDate: "today",
                // Removida a restrição de fins de semana
                onChange: function(selectedDates, dateStr, instance) {
                    // Se já tiver um profissional selecionado, submeter o form automaticamente
                    if (document.getElementById('profissional_id').value) {
                        document.getElementById('formAgendamento').submit();
                    }
                }
            });
            
            // Submeter form quando selecionar um profissional (se já tiver data)
            document.getElementById('profissional_id').addEventListener('change', function() {
                if (document.getElementById('data').value) {
                    document.getElementById('formAgendamento').submit();
                }
            });
        });
    </script>
</body>
</html>