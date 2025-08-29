-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 02-Maio-2025 às 21:17
-- Versão do servidor: 10.4.21-MariaDB
-- versão do PHP: 7.4.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `sistema_agendamento`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `agendamentos`
--

CREATE TABLE `agendamentos` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `profissional_id` int(11) NOT NULL,
  `servico_id` int(11) NOT NULL,
  `data_agendamento` datetime NOT NULL,
  `status` enum('pendente','confirmado','cancelado','concluido') DEFAULT 'pendente',
  `data_criacao` datetime DEFAULT current_timestamp(),
  `observacoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Extraindo dados da tabela `agendamentos`
--

INSERT INTO `agendamentos` (`id`, `cliente_id`, `profissional_id`, `servico_id`, `data_agendamento`, `status`, `data_criacao`, `observacoes`) VALUES
(4, 6, 7, 7, '2025-05-02 10:00:00', 'confirmado', '2025-04-29 20:23:08', 'aqui as observações'),
(6, 6, 8, 8, '2025-05-06 10:30:00', 'confirmado', '2025-04-29 20:24:12', 'aqui'),
(7, 8, 8, 8, '2025-05-06 10:00:00', 'pendente', '2025-04-29 22:05:27', '');

-- --------------------------------------------------------

--
-- Estrutura da tabela `agenda_especifica`
--

CREATE TABLE `agenda_especifica` (
  `id` int(11) NOT NULL,
  `profissional_id` int(11) NOT NULL,
  `data` date NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fim` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Extraindo dados da tabela `agenda_especifica`
--

INSERT INTO `agenda_especifica` (`id`, `profissional_id`, `data`, `hora_inicio`, `hora_fim`) VALUES
(5, 7, '2025-05-02', '09:00:00', '12:00:00'),
(6, 7, '2025-05-09', '12:00:00', '15:00:00'),
(7, 8, '2025-05-06', '08:00:00', '11:00:00'),
(8, 8, '2025-05-08', '09:00:00', '15:00:00');

-- --------------------------------------------------------

--
-- Estrutura da tabela `agenda_profissional`
--

CREATE TABLE `agenda_profissional` (
  `id` int(11) NOT NULL,
  `profissional_id` int(11) NOT NULL,
  `dia_semana` int(11) NOT NULL COMMENT '1=Dom, 2=Seg, ..., 7=Sab',
  `hora_inicio` time NOT NULL,
  `hora_fim` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Estrutura da tabela `dias_bloqueados`
--

CREATE TABLE `dias_bloqueados` (
  `id` int(11) NOT NULL,
  `profissional_id` int(11) NOT NULL,
  `data` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Estrutura da tabela `profissionais`
--

CREATE TABLE `profissionais` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `especialidade` varchar(100) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Extraindo dados da tabela `profissionais`
--

INSERT INTO `profissionais` (`id`, `nome`, `especialidade`, `foto`, `ativo`) VALUES
(7, 'Nayra Marinho', 'Progressiva e Escova', NULL, 1),
(8, 'Paula Oliveira', 'Manicure', NULL, 1);

-- --------------------------------------------------------

--
-- Estrutura da tabela `profissional_servico`
--

CREATE TABLE `profissional_servico` (
  `profissional_id` int(11) NOT NULL,
  `servico_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Extraindo dados da tabela `profissional_servico`
--

INSERT INTO `profissional_servico` (`profissional_id`, `servico_id`) VALUES
(7, 7),
(8, 8);

-- --------------------------------------------------------

--
-- Estrutura da tabela `servicos`
--

CREATE TABLE `servicos` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `descricao` text DEFAULT NULL,
  `duracao` int(11) NOT NULL COMMENT 'Duração em minutos',
  `preco` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Extraindo dados da tabela `servicos`
--

INSERT INTO `servicos` (`id`, `nome`, `descricao`, `duracao`, `preco`) VALUES
(7, 'Progressiva e Cabelos', 'sem quimica', 45, '150.00'),
(8, 'Manicure', 'unhas Gel', 30, '140.00');

-- --------------------------------------------------------

--
-- Estrutura da tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `tipo` enum('cliente','admin') DEFAULT 'cliente',
  `telefone` varchar(20) DEFAULT NULL,
  `data_cadastro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Extraindo dados da tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `tipo`, `telefone`, `data_cadastro`) VALUES
(1, 'Administrador', 'admin@admin.com', '$2y$10$koi5eTBp5QFzPkIYF7J4huZy5kHhR5K6FNneo8m1gRancfAapaniy', 'admin', NULL, '2025-04-28 19:03:41'),
(6, 'Roberta Vieira', 'beta@cliente.com', '$2y$10$M2F2k1ftq5IS6GpezU9CQObkYZKOiQs4bNSUIqCZuuZLUX8y3pWKi', 'cliente', '11 95547-8855', '2025-04-29 20:22:14'),
(7, 'Marcio Leite', 'marcio@cliente.com', '$2y$10$bb1kJCqe9wcd.NHWmlfqYO5LRcuazziepdSEziB/HXxNz6jTbnG5G', 'cliente', '11 94823-1840', '2025-04-29 21:33:14'),
(8, 'Odete Ela', 'odete@cliente.com', '$2y$10$qPkosNRZaq4GXxeyRCgj6e1qYbCHd5ipwKCDNUGyQhrkBya99u31O', 'cliente', '11 97516-3216', '2025-04-29 21:33:58'),
(9, 'Maraisa', 'mara@cliente.com', '$2y$10$Xzj5kmFv8yQxFBsM.edGOOUy5IuqDBMfpI344slKvntsPtXSviJne', 'cliente', '11 93214-7854', '2025-04-29 21:34:38');

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `profissional_id` (`profissional_id`),
  ADD KEY `servico_id` (`servico_id`);

--
-- Índices para tabela `agenda_especifica`
--
ALTER TABLE `agenda_especifica`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profissional_id` (`profissional_id`);

--
-- Índices para tabela `agenda_profissional`
--
ALTER TABLE `agenda_profissional`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profissional_id` (`profissional_id`);

--
-- Índices para tabela `dias_bloqueados`
--
ALTER TABLE `dias_bloqueados`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `profissional_id` (`profissional_id`,`data`);

--
-- Índices para tabela `profissionais`
--
ALTER TABLE `profissionais`
  ADD PRIMARY KEY (`id`);

--
-- Índices para tabela `profissional_servico`
--
ALTER TABLE `profissional_servico`
  ADD PRIMARY KEY (`profissional_id`,`servico_id`),
  ADD KEY `servico_id` (`servico_id`);

--
-- Índices para tabela `servicos`
--
ALTER TABLE `servicos`
  ADD PRIMARY KEY (`id`);

--
-- Índices para tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de tabela `agenda_especifica`
--
ALTER TABLE `agenda_especifica`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `agenda_profissional`
--
ALTER TABLE `agenda_profissional`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `dias_bloqueados`
--
ALTER TABLE `dias_bloqueados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `profissionais`
--
ALTER TABLE `profissionais`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `servicos`
--
ALTER TABLE `servicos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD CONSTRAINT `agendamentos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `agendamentos_ibfk_2` FOREIGN KEY (`profissional_id`) REFERENCES `profissionais` (`id`),
  ADD CONSTRAINT `agendamentos_ibfk_3` FOREIGN KEY (`servico_id`) REFERENCES `servicos` (`id`);

--
-- Limitadores para a tabela `agenda_especifica`
--
ALTER TABLE `agenda_especifica`
  ADD CONSTRAINT `agenda_especifica_ibfk_1` FOREIGN KEY (`profissional_id`) REFERENCES `profissionais` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `agenda_profissional`
--
ALTER TABLE `agenda_profissional`
  ADD CONSTRAINT `agenda_profissional_ibfk_1` FOREIGN KEY (`profissional_id`) REFERENCES `profissionais` (`id`);

--
-- Limitadores para a tabela `dias_bloqueados`
--
ALTER TABLE `dias_bloqueados`
  ADD CONSTRAINT `dias_bloqueados_ibfk_1` FOREIGN KEY (`profissional_id`) REFERENCES `profissionais` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `profissional_servico`
--
ALTER TABLE `profissional_servico`
  ADD CONSTRAINT `profissional_servico_ibfk_1` FOREIGN KEY (`profissional_id`) REFERENCES `profissionais` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `profissional_servico_ibfk_2` FOREIGN KEY (`servico_id`) REFERENCES `servicos` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
