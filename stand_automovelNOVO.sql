-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 11-Dez-2026 às 11:58
-- Versão do servidor: 10.4.32-MariaDB
-- versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `stand_automovel`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `logs`
--

INSERT INTO `logs` (`id`, `user_id`, `action`, `description`, `created_at`) VALUES
(1, 5, 'vehicle_created', 'Criou o veículo ID 9 (Honda Civic Type R)', '2026-12-11 09:46:30'),
(2, 5, 'vehicle_created', 'Criou o veículo ID 10 (TESTE TESTE)', '2026-12-11 09:48:36'),
(3, 5, 'vehicle_created', 'Criou o veículo ID 11 (teste2 teste2)', '2026-12-11 09:55:42'),
(4, 5, 'vehicle_updated', 'Alterou o veículo ID 10 (TESTE TESTE)', '2026-12-11 09:58:03'),
(5, 4, 'reservation_created', 'Criou uma reserva para o veículo ID 2 no dia 2026-12-12 às 11:00', '2026-12-11 10:03:17'),
(6, 4, 'reservation_created', 'Criou uma reserva para o veículo ID 2 no dia 2026-12-11 às 16:00', '2026-12-11 10:04:16'),
(7, 4, 'reservation_created', 'Criou uma reserva para o veículo ID 2 no dia 2026-12-11 às 12:00', '2026-12-11 10:04:39'),
(8, 5, 'vehicle_updated', 'Alterou o veículo ID 6 (Audi A3)', '2026-12-11 10:05:51');

-- --------------------------------------------------------

--
-- Estrutura da tabela `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `reservation_date` date NOT NULL,
  `reservation_time` time NOT NULL,
  `status` enum('active','completed','cancelled') NOT NULL DEFAULT 'active',
  `active_slot` varchar(30) GENERATED ALWAYS AS (if(`status` = 'cancelled',NULL,concat(`reservation_date`,' ',`reservation_time`))) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `reservations`
--

INSERT INTO `reservations` (`id`, `user_id`, `vehicle_id`, `reservation_date`, `reservation_time`, `status`) VALUES
(1, 4, 2, '2026-12-12', '11:00:00', 'active'),
(3, 4, 2, '2026-12-11', '16:00:00', 'active'),
(4, 4, 2, '2026-12-11', '12:00:00', 'active');

-- --------------------------------------------------------

--
-- Estrutura da tabela `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `photo` varchar(255) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `reset_link_token` varchar(64) DEFAULT NULL,
  `expiry_date` datetime DEFAULT NULL,
  `login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `photo`, `profile_image`, `reset_link_token`, `expiry_date`, `login_attempts`, `locked_until`) VALUES
(2, 'Jorge', 'jorge@gmail.com', '$2y$10$icMbGAZwKoBQFqiJEVfwk.PBTC51RhjFq/4F/vKidfjtoXRIbNKGa', 'user', 'assets/profile/user_2_ecbfc1220b8d8fc1.png', NULL, '883b055f9ada03883e80a73cef534d0acd0e30e84fbb6286c2da08bdb8750e6c', '2026-12-10 13:25:00', 0, NULL),
(3, 'Jorge Leite', 'xxxjorgex@gmail.com', '$2y$10$xUyTa8FAjGUZlJxHBUgATOfb7AmMBsgWt0ygYXoarSbUSmTqIsajq', 'user', NULL, NULL, '8675baeb7801308e35661c1f3d68ac154f61ef9d80c75256fdcdb3af90f2a0e5', '2026-12-05 17:58:46', 0, NULL),
(4, 'André Santiago', 'andresantiagoverdadeiro@gmail.com', '$2y$10$Wb1qa3EXUpvwl6JeFe.HFe79jPRzUpclvNmQicbca/4hnL4el1Wlm', 'user', 'assets/profile/user_4_20fa1c2fa30cbc95.webp', NULL, NULL, NULL, 0, NULL),
(5, 'admin', 'admin@gmail.com', '$2y$10$yw6PlNtYNr42hbS01XmHZO/6o9gxJqWQF5eDF5pI.g7DggacnOjeC', 'admin', NULL, NULL, NULL, NULL, 0, NULL),
(6, 'Mauro', 'mauro@gmail.com', '$2y$10$tj/K.UHaIGb8a074/2/uu.w8KEnrE2rm.BQsUD75k7f5WyLpOLXtq', 'user', 'assets/profile/user_6_0d5c073f5d46fd3c.jpg', NULL, NULL, NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Estrutura da tabela `vehicles`
--

CREATE TABLE `vehicles` (
  `id` int(11) NOT NULL,
  `brand` varchar(50) NOT NULL,
  `model` varchar(100) NOT NULL,
  `color` varchar(50) NOT NULL,
  `fuel` varchar(30) NOT NULL,
  `year` int(11) NOT NULL,
  `km` int(11) NOT NULL,
  `doors` int(11) NOT NULL,
  `seats` int(11) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('available','unavailable','soon','sold') NOT NULL DEFAULT 'available',
  `condition_status` enum('excellent','good','fair','poor') NOT NULL DEFAULT 'good'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `vehicles`
--

INSERT INTO `vehicles` (`id`, `brand`, `model`, `color`, `fuel`, `year`, `km`, `doors`, `seats`, `image`, `status`, `condition_status`) VALUES
(1, 'BMW', '320d', 'Preto', 'Diesel', 2021, 65000, 4, 5, NULL, 'available', 'good'),
(2, 'Audi', 'A3', 'Branco', 'Gasolina', 2022, 32000, 5, 5, NULL, 'available', 'good'),
(3, 'Mercedes-Benz', 'A180', 'Cinzento', 'Gasolina', 2020, 48000, 5, 5, NULL, 'soon', 'good'),
(4, 'Volkswagen', 'Golf', 'Azul', 'Diesel', 2019, 87000, 5, 5, NULL, 'unavailable', 'good'),
(5, 'BMW', '320d', 'Preto', 'Diesel', 2021, 65000, 4, 5, NULL, 'available', 'good'),
(6, 'Audi', 'A3', 'Branco', 'Gasolina', 2022, 32000, 5, 5, 'vehicle_11bb5f116ce3ee7a.webp', 'available', 'good'),
(7, 'Mercedes-Benz', 'A180', 'Cinzento', 'Gasolina', 2020, 48000, 5, 5, NULL, 'soon', 'good'),
(8, 'Volkswagen', 'Golf', 'Azul', 'Diesel', 2019, 87000, 5, 5, NULL, 'unavailable', 'good'),
(9, 'Honda Civic', 'Type R', 'Branco', 'Gasolina', 2000, 10000, 4, 4, '', 'available', 'fair'),
(10, 'TESTE', 'TESTE', 'TESTE', 'Gasolina', 1967, 67000, 4, 5, 'vehicle_bab0a136bff2e267.png', 'unavailable', 'poor'),
(11, 'teste2', 'teste2', 'teste2', 'Gass', 1999, 423, 4, 4, '', 'available', 'good');

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_vehicle` (`user_id`,`vehicle_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- Índices para tabela `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Índices para tabela `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_active_slot` (`active_slot`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- Índices para tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Índices para tabela `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
