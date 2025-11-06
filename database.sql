-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Tempo de geração: 23/09/2025 às 13:30
-- Versão do servidor: 11.8.3-MariaDB-log
-- Versão do PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `u333528817_escorts`
--

DELIMITER $$
--
-- Procedimentos
--
CREATE DEFINER=`u333528817_escorts`@`127.0.0.1` PROCEDURE `LogActivity` (IN `action_type` VARCHAR(50), IN `description_text` TEXT, IN `user_id_param` INT)   BEGIN
    INSERT INTO user_activity_logs (user_id, action, description, ip_address, user_agent, created_at)
    VALUES (
        user_id_param, 
        action_type, 
        description_text, 
        COALESCE(@user_ip, 'system'), 
        COALESCE(@user_agent, 'system'),
        NOW()
    );
END$$

--
-- Funções
--
CREATE DEFINER=`u333528817_escorts`@`127.0.0.1` FUNCTION `logActivity` (`action_type` VARCHAR(50), `description_text` TEXT, `user_id_param` INT) RETURNS TINYINT(1) DETERMINISTIC MODIFIES SQL DATA BEGIN
    DECLARE result BOOLEAN DEFAULT TRUE;
    
    INSERT INTO user_activity_logs (user_id, action, description, ip_address, user_agent, created_at)
    VALUES (
        user_id_param, 
        action_type, 
        description_text, 
        COALESCE(@user_ip, 'system'), 
        COALESCE(@user_agent, 'system'),
        NOW()
    );
    
    RETURN result;
END$$

CREATE DEFINER=`u333528817_escorts`@`127.0.0.1` FUNCTION `user_has_permission` (`user_id` INT, `permission_type` VARCHAR(50)) RETURNS TINYINT(1) DETERMINISTIC READS SQL DATA BEGIN
    DECLARE user_plan VARCHAR(50) DEFAULT 'free';
    DECLARE plan_features JSON;
    DECLARE has_permission BOOLEAN DEFAULT FALSE;
    
    -- Buscar plano atual do usuário
    SELECT u.current_plan INTO user_plan
    FROM users u 
    WHERE u.id = user_id 
    AND (u.plan_expires_at IS NULL OR u.plan_expires_at > NOW());
    
    -- Se não tem plano ativo, usar free
    IF user_plan IS NULL THEN
        SET user_plan = 'free';
    END IF;
    
    -- Se for free, só pode curtir (se implementarmos isso)
    IF user_plan = 'free' THEN
        SET has_permission = FALSE;
    ELSE
        -- Buscar features do plano
        SELECT sp.features INTO plan_features
        FROM subscription_plans sp
        WHERE sp.slug = user_plan;
        
        -- Verificar se tem a permissão específica
        IF plan_features IS NOT NULL THEN
            SET has_permission = JSON_EXTRACT(plan_features, CONCAT('$.', permission_type)) = true;
        END IF;
    END IF;
    
    RETURN has_permission;
END$$

CREATE DEFINER=`u333528817_escorts`@`127.0.0.1` FUNCTION `user_likes_count` (`user_id` INT, `target_type_param` ENUM('escort','user')) RETURNS INT(11) DETERMINISTIC READS SQL DATA BEGIN
    DECLARE like_count INT DEFAULT 0;
    
    SELECT COUNT(*) INTO like_count 
    FROM likes 
    WHERE user_id = user_id AND target_type = target_type_param;
    
    RETURN like_count;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `active_subscriptions`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `active_subscriptions` (
`id` int(11)
,`user_id` int(11)
,`plan_id` int(11)
,`status` enum('active','expired','cancelled','pending')
,`starts_at` datetime
,`expires_at` datetime
,`payment_method` varchar(50)
,`payment_id` varchar(100)
,`amount_paid` decimal(10,2)
,`auto_renew` tinyint(1)
,`created_at` timestamp
,`updated_at` timestamp
,`username` varchar(50)
,`email` varchar(100)
,`plan_name` varchar(50)
,`plan_features` longtext
,`plan_color` varchar(20)
,`plan_icon` varchar(50)
);

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `active_users`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `active_users` (
`id` int(11)
,`username` varchar(50)
,`email` varchar(100)
,`last_login` datetime
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Estrutura para tabela `cities`
--

CREATE TABLE `cities` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `image_url` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `cities`
--

INSERT INTO `cities` (`id`, `title`, `slug`, `image_url`, `created_at`) VALUES
(120, 'Mondragon', 'mondragon', 'https://mediaim.expedia.com/destination/3/022dacb59f63fdd2aa962b2c520e91df.jpg', '2025-09-10 20:21:33'),
(121, 'Ibiza', 'ibiza', 'https://cdn.bestbuysimtravel.com/wp-content/uploads/2024/05/Ibiza-1.jpg?strip=all&lossy=1&ssl=1', '2025-09-10 20:21:57'),
(122, 'Malaga', 'malaga', 'https://uploads.dicasbarcelona.com.br/sites/15/2017/12/catedral-de-malaga-1.jpg', '2025-09-10 20:22:40'),
(123, 'Mallorca', 'mallorca', 'https://uploads.dicasbarcelona.com.br/sites/15/2016/07/maiorca.jpg', '2025-09-10 20:23:17'),
(124, 'Caceres', 'caceres', 'https://www.spain.info/export/sites/segtur/.content/imagenes/reportajes/extremadura/arco-de-la-estrella-caceres-s519796372.jpg', '2025-09-10 20:25:05'),
(125, 'Toledo', 'toledo', 'https://imgmd.net/images/c_limit%2Cw_1200/v1/guia/2917895/toledo.jpg', '2025-09-10 20:25:44'),
(126, 'Murcia', 'murcia', 'https://www.revigorate.com/images/murcia-spain.jpg', '2025-09-10 20:26:50'),
(127, 'Zamora', 'zamora', 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5c/Catedral_de_Zamora_Es_retouched.jpg/1920px-Catedral_de_Zamora_Es_retouched.jpg', '2025-09-10 20:27:47'),
(128, 'Badajoz', 'badajoz', 'https://www.vagamundos.pt/wp-content/uploads/2021/04/1-54.jpg', '2025-09-10 20:28:44'),
(130, 'Albacete', 'albacete', 'https://www.revigorate.com/images/cathedral-in-albacete.jpg', '2025-09-10 20:31:56'),
(131, 'Las Palmas', 'las palmas', 'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/15/4d/43/e7/las-palmas-de-gran-canaria.jpg?w=1200&h=-1&s=1', '2025-09-10 20:33:16'),
(132, 'Huelva', 'huelva', 'https://a.travel-assets.com/findyours-php/viewfinder/images/res70/196000/196839-Huelva-Province.jpg', '2025-09-10 20:34:30'),
(133, 'Benavente', 'benavente', 'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/14/fd/45/2b/centro-historico-de-benavente.jpg?w=700&h=400&s=1', '2025-09-10 20:35:22'),
(134, 'Ordizia', 'ordizia', 'https://cdn.getyourguide.com/image/format=auto,fit=contain,gravity=auto,quality=60,width=1440,height=650,dpr=1/tour_img/9244125248a9c9aea87d78c1e95a221b20b4bad395ae7d989ce28f21b077c182.jpeg', '2025-09-10 20:36:37'),
(135, 'Catellon de La Plana', 'castellon de la plana', 'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/0b/13/c8/37/img-20160501-182345124.jpg?w=600&h=500&s=1', '2025-09-10 20:40:50'),
(136, 'Pontevedra', 'pontevedra', 'https://www.vagamundos.pt/wp-content/uploads/2022/11/1-87.jpeg', '2025-09-10 21:02:58'),
(137, 'Figueres', 'figueres', 'https://media-cdn.tripadvisor.com/media/attractions-splice-spp-720x480/07/99/38/69.jpg', '2025-09-10 21:03:41'),
(138, 'Tarragona', 'tarragona', 'https://content.r9cdn.net/rimg/dimg/8a/55/f710b8f3-city-40385-1717ca7b5af.jpg?crop=true&width=1020&height=498', '2025-09-10 21:04:12'),
(139, 'Oviedo', 'oviedo', 'https://www.turismoasturias.es/o/adaptive-media/image/217935/3/958e14b2-3cde-e9ab-1e70-ba268ec5b738?t=1674189057415', '2025-09-10 21:05:08'),
(140, 'Lleida', 'lleida', 'https://www.spain.info/export/sites/segtur/.content/imagenes/reportajes/cataluna/lleida-s1449543344.jpg', '2025-09-10 21:05:37'),
(141, 'Ourense', 'ourense', 'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/0b/80/05/6b/20150525-192331-largejpg.jpg?w=600&h=500&s=1', '2025-09-10 21:06:08'),
(142, 'Lugo', 'lugo', 'https://visiteomundo.com/wp-content/uploads/2020/09/Lugo-1-860x860.jpg.webp', '2025-09-10 21:06:31'),
(143, 'Girona', 'girona', 'https://midias-turismo.eurodicas.com.br/wp-content/uploads/2025/02/girona-na-espanha-1-1-1200x800.jpg.webp', '2025-09-10 21:06:58'),
(144, 'Valladolid', 'valladolid', 'https://www.revigorate.com/images/valladolid-spain1.jpg', '2025-09-10 21:07:25'),
(145, 'Salamanca', 'salamanca', 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/04/Reflejos_de_la_Catedrales_de_Salamanca.jpg/1280px-Reflejos_de_la_Catedrales_de_Salamanca.jpg', '2025-09-10 21:07:57'),
(146, 'Santiago de Compostela', 'santiago de compostela', 'https://www.vagamundos.pt/wp-content/uploads/2021/02/1-88.jpg', '2025-09-10 21:08:45'),
(147, 'Leon', 'leon', 'https://a.travel-assets.com/findyours-php/viewfinder/images/res70/224000/224238-Castilla-Leon.jpg', '2025-09-10 21:09:32'),
(148, 'Burgos', 'burgos', 'https://a.travel-assets.com/findyours-php/viewfinder/images/res70/221000/221153-Burgos-Esp.jpg', '2025-09-10 21:10:10'),
(149, 'Alicante', 'alicante', 'https://a.travel-assets.com/findyours-php/viewfinder/images/res70/50000/50826-Alicante.jpg', '2025-09-10 21:10:51'),
(150, 'Coruna', 'coruna', 'https://uploads.dicasbarcelona.com.br/sites/15/2017/09/A-Coruna-1.jpg', '2025-09-10 21:11:17'),
(151, 'Sevilla', 'sevilla', 'https://cdn-clubecandeias.s3.sa-east-1.amazonaws.com/uploads/2018/07/melhor-roteiro-de-sevilha-na-espanha.jpg?w=680', '2025-09-10 21:11:44'),
(152, 'Marbella', 'marbella', 'https://images.interhome.group/travelguide/spain-marbella.jpg?tr=w-1240', '2025-09-10 21:12:12'),
(153, 'Vigo', 'vigo', 'https://www.revigorate.com/images/vigor-castelo-de-sstro.jpg', '2025-09-10 21:12:45'),
(154, 'Valencia', 'valencia', 'https://uploads.dicasbarcelona.com.br/sites/15/2015/09/TorresdeSerranosemValencia.jpg', '2025-09-10 21:13:27'),
(155, 'Barcelona', 'barcelona', 'https://uploads.dicasbarcelona.com.br/sites/15/2017/09/Vista-da-Sagrada-Familia.jpeg', '2025-09-10 21:13:58'),
(156, 'Madrid', 'madrid', 'https://a.travel-assets.com/findyours-php/viewfinder/images/res70/348000/348698-Madrid.jpg', '2025-09-10 21:14:25'),
(157, 'Zaragoza', 'zaragoza', 'https://www.revigorate.com/images/zaragoza-cathedral1.jpg', '2025-09-10 21:15:13'),
(158, 'Logrono', 'logrono', 'https://visiteomundo.com/wp-content/uploads/2020/09/Logro%C3%B1o-860x860.jpg.webp', '2025-09-10 21:15:47'),
(159, 'Santander', 'santander', 'https://www.spain.info/export/sites/segtur/.content/imagenes/rutas/santander-dos-dias/santander-s1056323522.jpg_1911827709.jpg', '2025-09-10 21:16:28'),
(160, 'Irun', 'irun', 'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/14/95/9a/88/photo0jpg.jpg?w=1200&h=-1&s=1', '2025-09-10 21:17:20'),
(161, 'Pamplona', 'pamplona', 'https://www.revigorate.com/images/pamplona-spain-europe.jpg', '2025-09-10 21:17:49'),
(162, 'San Sebastian', 'san sebastian', 'https://midias-turismo.eurodicas.com.br/wp-content/uploads/2025/02/san-sebastian-na-espanha-1-1200x800.jpg.webp', '2025-09-10 21:18:23'),
(163, 'Gijon', 'gijon', 'https://www.revigorate.com/images/Gijon-spain1.jpg', '2025-09-10 21:18:48'),
(164, 'Vitoria', 'vitoria', 'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/0e/b2/47/e3/plaza-de-la-virgen-blanca.jpg?w=600&h=500&s=1', '2025-09-10 21:19:22'),
(165, 'Bilbao', 'bilbao', 'https://uploads.dicasbarcelona.com.br/sites/15/2019/09/Vista-de-Bilbao-e1571177099370.jpg', '2025-09-10 21:19:48');

-- --------------------------------------------------------

--
-- Estrutura para tabela `comments`
--

CREATE TABLE `comments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `target_type` enum('escort','user') NOT NULL,
  `target_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `content` text NOT NULL,
  `has_emoji` tinyint(1) DEFAULT 0,
  `is_highlighted` tinyint(1) DEFAULT 0,
  `user_plan` varchar(50) DEFAULT 'free',
  `is_approved` tinyint(1) DEFAULT 1,
  `is_hidden` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `comments`
--

INSERT INTO `comments` (`id`, `user_id`, `target_type`, `target_id`, `parent_id`, `content`, `has_emoji`, `is_highlighted`, `user_plan`, `is_approved`, `is_hidden`, `created_at`, `updated_at`) VALUES
(24, 1, 'escort', 42, NULL, 'teste', 0, 0, 'platinum', 1, 0, '2025-09-13 04:27:08', '2025-09-13 04:27:08'),
(25, 1, 'escort', 42, NULL, 'teste', 0, 0, 'platinum', 1, 0, '2025-09-13 04:27:12', '2025-09-13 04:27:12'),
(26, 11, 'escort', 42, NULL, 'teste3', 0, 0, 'platinum', 1, 0, '2025-09-13 04:27:47', '2025-09-13 04:27:47');

-- --------------------------------------------------------

--
-- Estrutura para tabela `comment_stats`
--

CREATE TABLE `comment_stats` (
  `target_type` enum('escort','user') NOT NULL,
  `target_id` int(11) NOT NULL,
  `total_comments` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `comment_stats`
--

INSERT INTO `comment_stats` (`target_type`, `target_id`, `total_comments`, `updated_at`) VALUES
('escort', 42, 3, '2025-09-15 21:51:39');

-- --------------------------------------------------------

--
-- Estrutura para tabela `escorts`
--

CREATE TABLE `escorts` (
  `id` int(11) NOT NULL,
  `escort_user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `age` int(11) DEFAULT NULL,
  `image_url` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `zone` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `nationality` varchar(10) DEFAULT NULL,
  `vip` tinyint(1) DEFAULT 0,
  `top` tinyint(1) DEFAULT 0,
  `super_vip` tinyint(1) DEFAULT 0,
  `verificado` tinyint(1) DEFAULT 0,
  `telegram` tinyint(1) DEFAULT 0,
  `city_id` int(11) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `map_address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `type` enum('chica','chico','trans') DEFAULT 'chica',
  `whatsapp` tinyint(1) NOT NULL,
  `status` enum('draft','pending','approved','rejected') DEFAULT 'draft',
  `is_approved` tinyint(1) DEFAULT 0,
  `approval_notes` text DEFAULT NULL,
  `last_updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `escorts`
--

INSERT INTO `escorts` (`id`, `escort_user_id`, `name`, `age`, `image_url`, `location`, `zone`, `description`, `phone`, `nationality`, `vip`, `top`, `super_vip`, `verificado`, `telegram`, `city_id`, `latitude`, `longitude`, `map_address`, `created_at`, `updated_at`, `type`, `whatsapp`, `status`, `is_approved`, `approval_notes`, `last_updated_by`) VALUES
(46, 1, 'Alicia', 19, 'https://tocameya.com/uploads/profiles/profile_1_1758574851_07209680100b331f.jpeg', 'Logrono', 'Centro', 'Hola guapos! soy alicia, una brasileña preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'br', 1, 0, 0, 1, 0, 158, 42.46612000, -2.43966800, 'Logroño, calle huesca 82, Espanha', '2025-09-16 23:28:26', '2025-09-22 21:06:06', 'chica', 0, 'approved', 1, '', 1),
(47, 22, 'Melani', 25, 'https://tocameya.com/uploads/profiles/profile_1_1758132529_1280a494cc57665f.jpg', 'Logrono', 'Centro', 'Hola guapos! soy Melani, una colombiana preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'co', 0, 1, 0, 1, 0, 158, 42.46612000, -2.43966800, 'Logroño, Rua Huesca 82, Espanha', '2025-09-17 18:08:36', '2025-09-19 22:16:42', 'chica', 0, 'approved', 1, '', 1),
(48, 23, 'Paula', 21, 'https://tocameya.com/uploads/profiles/profile_1_1758135439_ce0166ea710df5c7.jpg', 'Logrono', 'Centro', 'Hola guapos! soy Paula, una paraguaia preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'py', 0, 0, 1, 1, 0, 158, NULL, NULL, 'Logroño, Rua Huesca 82, Espanha', '2025-09-17 18:57:04', '2025-09-19 22:15:27', 'chica', 0, 'approved', 1, '', 1),
(49, 5, 'Danna', 29, 'https://tocameya.com/uploads/profiles/profile_1_1758140253_bd589dd36dd2fa60.jpg', 'Logrono', 'Centro', 'Hola guapos! soy Danna, una brasileña preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'br', 0, 1, 0, 1, 0, 158, NULL, NULL, 'Logroño, Rua Huesca 82, Espanha', '2025-09-17 20:16:56', '2025-09-19 22:14:36', 'chica', 0, 'approved', 1, '', 1),
(50, 11, 'Daniele', 28, 'https://tocameya.com/uploads/profiles/profile_1_1758143379_ebd723c3ce668a3a.jpg', 'Logrono', 'Centro', 'Hola guapos! soy daniele, una brasileña preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'br', 1, 0, 0, 1, 0, 158, NULL, NULL, 'Logroño, Rua Huesca 82, Espanha', '2025-09-17 21:09:27', '2025-09-19 22:13:37', 'chica', 0, 'approved', 1, '', 1),
(51, 12, 'Graze', 28, 'https://tocameya.com/uploads/profiles/profile_1_1758298434_1ec173bae0f8860d.jpg', 'Logroño', 'Centro', 'Hola guapos! soy graze, una paraguaia preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'br', 0, 0, 1, 1, 0, 158, NULL, NULL, 'Logroño, Rua Huesca 82, Espanha', '2025-09-19 16:13:43', '2025-09-19 22:12:13', 'chica', 0, 'approved', 1, '', 1),
(52, 24, 'Naomi', 26, 'https://tocameya.com/uploads/profiles/profile_1_1758298984_d94b463c73ad1f0c.jpg', 'Logrono', 'Centro', 'Hola guapos! soy Naomi, una brasileña preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'br', 1, 0, 0, 1, 0, 158, NULL, NULL, 'Logroño, Rua Huesca 82, Espanha', '2025-09-19 16:21:55', '2025-09-19 22:10:39', 'chica', 0, 'approved', 1, '', 1),
(53, 25, 'Talía', 19, 'https://tocameya.com/uploads/profiles/profile_1_1758299465_bd40b61d70a6426e.jpg', 'Logrono', 'Centro', 'Hola guapos! soy talia, una colombiana preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'co', 0, 0, 1, 1, 0, 158, 42.45898500, -2.44871800, 'Calle Huesca, El Carmen, Las Gaunas, Logroño, La Rioja, 26002, Espanha', '2025-09-19 16:30:53', '2025-09-19 22:08:52', 'chica', 0, 'approved', 1, '', 1),
(54, 26, 'Iris', 25, 'https://tocameya.com/uploads/profiles/profile_1_1758299846_4648d64b3e2dfb5d.jpg', 'Logrono', 'Centro', 'Hola guapos! soy iris, una brasileña preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', 'br', 1, 0, 0, 1, 0, 158, 42.45984200, -2.45227800, '82 Calle Huesca, Logroño, La Rioja, 26002, Espanha', '2025-09-19 16:37:12', '2025-09-19 22:06:08', 'chica', 0, 'approved', 1, '', 1);

--
-- Acionadores `escorts`
--
DELIMITER $$
CREATE TRIGGER `escorts_updated_at_trigger` BEFORE UPDATE ON `escorts` FOR EACH ROW BEGIN
    SET NEW.updated_at = CURRENT_TIMESTAMP;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `escort_approval_stats`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `escort_approval_stats` (
`total` bigint(21)
,`pending` bigint(21)
,`approved` bigint(21)
,`rejected` bigint(21)
,`drafts` bigint(21)
);

-- --------------------------------------------------------

--
-- Estrutura para tabela `escort_auth_tokens`
--

CREATE TABLE `escort_auth_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `type` enum('email_verification','password_reset','remember_me') NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `escort_gallery`
--

CREATE TABLE `escort_gallery` (
  `id` int(11) NOT NULL,
  `escort_id` int(11) NOT NULL,
  `image_url` text NOT NULL,
  `image_title` varchar(100) DEFAULT NULL,
  `image_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image_type` enum('gallery','profile') DEFAULT 'gallery'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `escort_gallery`
--

INSERT INTO `escort_gallery` (`id`, `escort_id`, `image_url`, `image_title`, `image_order`, `created_at`, `image_type`) VALUES
(46, 47, 'https://tocameya.com/uploads/gallery/gallery_47_1758132553_1b22d949aad97098.jpg', 'melani3', 0, '2025-09-17 18:09:13', 'gallery'),
(47, 47, 'https://tocameya.com/uploads/gallery/gallery_47_1758132561_395fac89f1cc5257.jpg', 'melani2', 0, '2025-09-17 18:09:22', 'gallery'),
(48, 48, 'https://tocameya.com/uploads/gallery/gallery_48_1758135489_aeaf698cb3d31560.jpg', 'leticia 5', 0, '2025-09-17 18:58:09', 'gallery'),
(49, 48, 'https://tocameya.com/uploads/gallery/gallery_48_1758135497_4600b83f7488b68c.jpg', 'leticia4', 0, '2025-09-17 18:58:17', 'gallery'),
(50, 48, 'https://tocameya.com/uploads/gallery/gallery_48_1758135500_ea70a24352e900e6.jpg', 'leticia3', 0, '2025-09-17 18:58:20', 'gallery'),
(51, 48, 'https://tocameya.com/uploads/gallery/gallery_48_1758135504_c382363098894d00.jpg', 'leticia2', 0, '2025-09-17 18:58:24', 'gallery'),
(52, 48, 'https://tocameya.com/uploads/gallery/gallery_48_1758135511_032bfeccb1e80ba2.jpg', 'leticia6', 0, '2025-09-17 18:58:32', 'gallery'),
(53, 48, 'https://tocameya.com/uploads/gallery/gallery_48_1758135535_ef136fc7409e3666.jpg', 'leticia', 0, '2025-09-17 18:58:55', 'gallery'),
(54, 49, 'https://tocameya.com/uploads/gallery/gallery_49_1758140262_4d04ea58ee63cdb8.jpg', 'danna2', 0, '2025-09-17 20:17:42', 'gallery'),
(55, 49, 'https://tocameya.com/uploads/gallery/gallery_49_1758140269_9b72472551f629db.jpg', 'danna1', 0, '2025-09-17 20:17:49', 'gallery'),
(56, 50, 'https://tocameya.com/uploads/gallery/gallery_50_1758143390_0d378e67e80102b1.jpg', 'dani1', 0, '2025-09-17 21:09:50', 'gallery'),
(57, 50, 'https://tocameya.com/uploads/gallery/gallery_50_1758143395_f07ec0b43d113506.jpg', 'dani2', 0, '2025-09-17 21:09:55', 'gallery'),
(58, 51, 'https://tocameya.com/uploads/gallery/gallery_51_1758298449_ac641c7c1960e8b9.jpg', 'paula2', 0, '2025-09-19 16:14:09', 'gallery'),
(59, 52, 'https://tocameya.com/uploads/gallery/gallery_52_1758298996_67148c7476559f78.jpg', 'naomi2', 0, '2025-09-19 16:23:16', 'gallery'),
(60, 52, 'https://tocameya.com/uploads/gallery/gallery_52_1758299001_102017c0ff108627.jpg', 'naomi3', 0, '2025-09-19 16:23:21', 'gallery'),
(61, 52, 'https://tocameya.com/uploads/gallery/gallery_52_1758299011_b39d48be01300371.jpg', 'naomi4', 0, '2025-09-19 16:23:31', 'gallery'),
(62, 53, 'https://tocameya.com/uploads/gallery/gallery_53_1758299477_8ff1c05155268bb2.jpg', 'talia1', 0, '2025-09-19 16:31:17', 'gallery'),
(63, 53, 'https://tocameya.com/uploads/gallery/gallery_53_1758299481_c4f7bbec5f04426f.jpg', 'talia2', 0, '2025-09-19 16:31:21', 'gallery'),
(64, 53, 'https://tocameya.com/uploads/gallery/gallery_53_1758299485_67d9b2a70f19aff6.jpg', 'talia3', 0, '2025-09-19 16:31:25', 'gallery'),
(66, 53, 'https://tocameya.com/uploads/gallery/gallery_53_1758299502_78c4f26fa74ab48d.jpg', 'talia6', 0, '2025-09-19 16:31:42', 'gallery'),
(67, 53, 'https://tocameya.com/uploads/gallery/gallery_53_1758299512_407dc6c07d7452c4.jpg', 'talia4', 0, '2025-09-19 16:31:52', 'gallery'),
(68, 54, 'https://tocameya.com/uploads/gallery/gallery_54_1758299861_56fd2061f4ee3c30.jpg', 'iris2', 0, '2025-09-19 16:37:41', 'gallery'),
(69, 54, 'https://tocameya.com/uploads/gallery/gallery_54_1758299864_2e7200c90c493fdb.jpg', 'iris3', 0, '2025-09-19 16:37:44', 'gallery'),
(71, 46, 'https://tocameya.com/uploads/gallery/gallery_46_1758574785_5eaf92c2fb4f9fa7.jpeg', 'WhatsApp Image 2025-09-22 at 17', 1, '2025-09-22 20:59:45', 'gallery'),
(72, 46, 'https://tocameya.com/uploads/gallery/gallery_46_1758574785_8670100ff0cc298c.jpeg', 'WhatsApp Image 2025-09-22 at 17', 2, '2025-09-22 20:59:45', 'gallery'),
(73, 46, 'https://tocameya.com/uploads/gallery/gallery_46_1758574786_2aaf45a8b0b2c147.jpeg', 'WhatsApp Image 2025-09-22 at 17', 4, '2025-09-22 20:59:46', 'gallery'),
(74, 46, 'https://tocameya.com/uploads/gallery/gallery_46_1758574786_2824c82aaea3782e.jpeg', 'WhatsApp Image 2025-09-22 at 17', 3, '2025-09-22 20:59:46', 'gallery'),
(75, 46, 'https://tocameya.com/uploads/gallery/gallery_46_1758574869_199f6401bcd57843.jpeg', 'WhatsApp Image 2025-09-22 at 17', 0, '2025-09-22 21:01:09', 'gallery');

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `escort_like_stats`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `escort_like_stats` (
`id` int(11)
,`name` varchar(100)
,`image_url` text
,`location` varchar(100)
,`type` enum('chica','chico','trans')
,`total_likes` bigint(21)
,`likes_this_week` bigint(21)
,`likes_today` bigint(21)
);

-- --------------------------------------------------------

--
-- Estrutura para tabela `escort_notifications`
--

CREATE TABLE `escort_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `escort_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `escort_notifications`
--

INSERT INTO `escort_notifications` (`id`, `user_id`, `escort_id`, `type`, `title`, `message`, `is_read`, `created_at`, `updated_at`) VALUES
(3, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-08-26 21:41:22', '2025-08-26 21:41:22'),
(5, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-08-27 01:58:46', '2025-08-27 01:58:46'),
(6, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-08-27 02:00:00', '2025-08-27 02:00:00'),
(7, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-08-27 02:05:23', '2025-08-27 02:05:23'),
(8, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-08-27 02:20:47', '2025-08-27 02:20:47'),
(9, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-08-27 02:25:43', '2025-08-27 02:25:43'),
(10, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-09-02 16:54:16', '2025-09-02 16:54:16'),
(11, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-09-02 17:01:31', '2025-09-02 17:01:31'),
(12, 11, NULL, 'profile_rejected', '❌ Perfil Rejeitado', 'Seu perfil foi rejeitado. Motivo: não aceitamos torcida organizada, vai trabalhar na obra.', 0, '2025-09-03 08:53:51', '2025-09-03 08:53:51'),
(26, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-09-03 13:02:51', '2025-09-03 13:02:51'),
(35, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-09-03 14:14:48', '2025-09-03 14:14:48'),
(39, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-09-04 14:05:39', '2025-09-04 14:05:39'),
(40, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-09-04 18:32:02', '2025-09-04 18:32:02'),
(41, 11, NULL, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-09-08 03:20:57', '2025-09-08 03:20:57'),
(47, 1, 46, 'profile_approved', '✅ Perfil Aprovado!', 'Parabéns! Seu perfil foi aprovado e já está disponível no site.', 0, '2025-09-22 21:06:06', '2025-09-22 21:06:06');

-- --------------------------------------------------------

--
-- Estrutura para tabela `escort_presentation_videos`
--

CREATE TABLE `escort_presentation_videos` (
  `id` int(11) NOT NULL,
  `escort_id` int(11) NOT NULL,
  `video_url` text NOT NULL,
  `video_title` varchar(255) DEFAULT 'Vídeo de Apresentação',
  `video_duration` int(11) DEFAULT NULL COMMENT 'Duração em segundos',
  `file_size` int(11) DEFAULT NULL COMMENT 'Tamanho em bytes',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `escort_private_media`
--

CREATE TABLE `escort_private_media` (
  `id` int(11) NOT NULL,
  `escort_id` int(11) NOT NULL,
  `media_type` enum('photo','video') NOT NULL,
  `media_url` text NOT NULL,
  `thumbnail_url` text DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `required_plan` varchar(50) NOT NULL DEFAULT 'silver_plus',
  `media_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `escort_subscriptions`
--

CREATE TABLE `escort_subscriptions` (
  `id` int(11) NOT NULL,
  `escort_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `plan_type` enum('top','vip','super_vip') NOT NULL,
  `duration_days` int(11) NOT NULL,
  `status` enum('active','expired','cancelled','pending') DEFAULT 'pending',
  `starts_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `payment_method` varchar(50) DEFAULT 'stripe',
  `stripe_payment_intent_id` varchar(200) DEFAULT NULL,
  `stripe_subscription_id` varchar(200) DEFAULT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'EUR',
  `auto_renew` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `likes`
--

CREATE TABLE `likes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `target_type` enum('escort','user','comment') NOT NULL,
  `target_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `likes`
--

INSERT INTO `likes` (`id`, `user_id`, `target_type`, `target_id`, `created_at`) VALUES
(2, 5, 'escort', 42, '2025-09-13 04:26:13'),
(3, 1, 'escort', 42, '2025-09-15 21:51:51');

-- --------------------------------------------------------

--
-- Estrutura para tabela `like_stats`
--

CREATE TABLE `like_stats` (
  `target_type` enum('escort','user','comment') NOT NULL,
  `target_id` int(11) NOT NULL,
  `total_likes` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `like_stats`
--

INSERT INTO `like_stats` (`target_type`, `target_id`, `total_likes`, `updated_at`) VALUES
('escort', 42, 1000, '2025-09-15 21:52:36');

-- --------------------------------------------------------

--
-- Estrutura para tabela `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `from_user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `payment_transactions`
--

CREATE TABLE `payment_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subscription_id` int(11) DEFAULT NULL,
  `plan_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'EUR',
  `payment_method` varchar(50) NOT NULL,
  `payment_provider` varchar(50) NOT NULL,
  `provider_transaction_id` varchar(200) DEFAULT NULL,
  `status` enum('pending','completed','failed','refunded','cancelled') DEFAULT 'pending',
  `payment_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payment_data`)),
  `notes` text DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `pending_escort_approvals`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `pending_escort_approvals` (
`id` int(11)
,`escort_user_id` int(11)
,`name` varchar(100)
,`age` int(11)
,`image_url` text
,`location` varchar(100)
,`zone` varchar(100)
,`description` text
,`phone` varchar(20)
,`nationality` varchar(10)
,`vip` tinyint(1)
,`top` tinyint(1)
,`super_vip` tinyint(1)
,`verificado` tinyint(1)
,`telegram` tinyint(1)
,`city_id` int(11)
,`latitude` decimal(10,8)
,`longitude` decimal(11,8)
,`map_address` varchar(255)
,`created_at` timestamp
,`updated_at` timestamp
,`type` enum('chica','chico','trans')
,`whatsapp` tinyint(1)
,`status` enum('draft','pending','approved','rejected')
,`is_approved` tinyint(1)
,`approval_notes` text
,`last_updated_by` int(11)
,`username` varchar(50)
,`email` varchar(100)
,`user_registered` timestamp
,`city_name` varchar(100)
);

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `plan_statistics`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `plan_statistics` (
`plan_name` varchar(50)
,`plan_slug` varchar(50)
,`price` decimal(10,2)
,`total_subscribers` bigint(21)
,`active_subscribers` bigint(21)
,`monthly_revenue` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `popular_escorts`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `popular_escorts` (
`id` int(11)
,`name` varchar(100)
,`image_url` text
,`location` varchar(100)
,`total_likes` int(11)
);

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `popular_users`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `popular_users` (
`id` int(11)
,`username` varchar(50)
,`email` varchar(100)
,`total_likes` int(11)
);

-- --------------------------------------------------------

--
-- Estrutura stand-in para view `recent_activity`
-- (Veja abaixo para a visão atual)
--
CREATE TABLE `recent_activity` (
`id` int(11)
,`username` varchar(50)
,`email` varchar(100)
,`action` varchar(50)
,`description` text
,`ip_address` varchar(45)
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Estrutura para tabela `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan_name` varchar(50) NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `status` enum('active','expired') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL DEFAULT 30,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`features`)),
  `color` varchar(20) DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `name`, `slug`, `price`, `duration_days`, `features`, `color`, `icon`, `is_active`, `sort_order`, `created_at`) VALUES
(1, 'Bronze', 'bronze', 5.99, 30, '{\"likes\": true, \"comments\": false, \"private_photos\": false, \"private_videos\": false, \"emoji_comments\": false, \"highlighted_comments\": false}', '#CD7F32', 'fas fa-medal', 1, 1, '2025-08-21 20:04:02'),
(2, 'Silver', 'silver', 9.99, 30, '{\"likes\": true, \"comments\": true, \"private_photos\": false, \"private_videos\": false, \"emoji_comments\": false, \"highlighted_comments\": false}', '#C0C0C0', 'fas fa-gem', 1, 2, '2025-08-21 20:04:02'),
(3, 'Silver+', 'silver_plus', 14.99, 30, '{\"likes\": true, \"comments\": true, \"private_photos\": true, \"private_videos\": false, \"emoji_comments\": false, \"highlighted_comments\": false}', '#E6E6FA', 'fas fa-star', 1, 3, '2025-08-21 20:04:02'),
(4, 'Gold', 'gold', 19.99, 30, '{\"likes\": true, \"comments\": true, \"private_photos\": true, \"private_videos\": true, \"emoji_comments\": false, \"highlighted_comments\": false}', '#FFD700', 'fas fa-crown', 1, 4, '2025-08-21 20:04:02'),
(5, 'Platinum', 'platinum', 29.99, 30, '{\"likes\": true, \"comments\": true, \"private_photos\": true, \"private_videos\": true, \"emoji_comments\": true, \"highlighted_comments\": true}', '#E5E4E2', 'fas fa-diamond', 1, 5, '2025-08-21 20:04:02');

-- --------------------------------------------------------

--
-- Estrutura para tabela `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `is_escort` tinyint(1) DEFAULT 0,
  `user_type` enum('admin','escort','client') DEFAULT 'client',
  `current_plan` varchar(50) DEFAULT 'free',
  `plan_expires_at` datetime DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `avatar` text DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `telegram` varchar(50) DEFAULT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(64) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `is_admin`, `is_escort`, `user_type`, `current_plan`, `plan_expires_at`, `active`, `avatar`, `bio`, `phone`, `telegram`, `reset_token`, `reset_expires`, `email_verified`, `verification_token`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@citasnortes.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1, 'escort', 'vip', '2025-10-16 23:28:26', 1, NULL, '', '', '', NULL, NULL, 1, NULL, '2025-09-22 20:52:30', '2025-07-24 04:49:54', '2025-09-22 20:52:30'),
(5, 'vt04767', 'lino04761314@gmail.com', '$2y$10$GFyk17pERTGBHT7p4bmlh.qdUobo2j8MizwPB8hsG7dgMpBRangZ6', 0, 1, 'escort', 'top', '2025-10-17 20:16:56', 1, NULL, '', '', '', NULL, NULL, 0, NULL, '2025-09-04 19:36:11', '2025-08-25 22:36:07', '2025-09-17 20:16:56'),
(11, 'HabboHote3', 'thiago2015jp@outlook.com', '$2y$10$YT.wcgovHkY4veZTShNYZuDfKzlsQSEwYPhOXLHpIkvRFFJRroVaW', 0, 1, 'escort', 'vip', '2025-10-17 21:09:27', 1, NULL, 'sobre', '+21972361998', '@teste', NULL, NULL, 1, NULL, '2025-09-17 15:31:29', '2025-08-26 15:48:24', '2025-09-17 21:09:27'),
(12, 'HabboHote322', 'thiago2014jp@hotmail.com', '$2y$10$CTatKV9jasc7PMEEcId.hOhDhv10RnWcw6cRvLw23udHTu./RNawa', 0, 1, 'escort', 'super_vip', '2025-10-19 16:13:43', 1, NULL, '', '', '', NULL, NULL, 1, '9fee6c81200803914850ef89795e0e72138efd2f3a76e313ce1d03a953a5047d', '2025-08-26 21:42:04', '2025-08-26 16:16:20', '2025-09-19 16:13:43'),
(22, 'Melani', 'marciolindo2314@gmail.com', '$2y$10$AL/4nFfp6IpxL7ikuwVlveAp3JGmj1arxA8drDnO8P.3mp4FL/MIq', 0, 1, 'escort', 'top', '2025-10-17 18:08:36', 1, NULL, 'Hola guapos! soy ........, una colombiana preciosa y vengo a pasar unos días a casa de una amiga, no pierdas la oportunidad de conocerme!! Llámame, muchos besitos.', '+34 624 69 41 00', '', NULL, NULL, 1, NULL, '2025-09-17 18:04:30', '2025-09-17 18:01:34', '2025-09-17 18:08:36'),
(23, 'Paula', 'marciogostoso2314@gmail.com', '$2y$10$wJJCuLsiOi43KxfgE8/MHerFKaPbniNYHABqi.Gey.hUk5HVKNvJG', 0, 1, 'escort', 'super_vip', '2025-10-17 18:57:04', 1, NULL, '', '+34 624 69 41 00', '', NULL, NULL, 1, NULL, '2025-09-17 18:53:10', '2025-09-17 18:51:46', '2025-09-17 18:57:04'),
(24, 'Michele Loters', 'flu.mayke@gmail.com', '$2y$10$W5g225aGB79CTc.tE8A5U.E4iSzLF/1b/qsmMeud4IklXl4I1x2Ie', 0, 1, 'escort', 'vip', '2025-10-19 16:21:55', 1, NULL, '', '', '', NULL, NULL, 1, 'c030799fb003c2d222e3cd5ac5d935ceabccea75133171eaea3cb58282396754', NULL, '2025-09-19 09:11:35', '2025-09-19 16:21:55'),
(25, 'Talia', 'kaiosilva.0476@gmail.com', '$2y$10$EfkJIQTvWeSDvwMkmr0MSuLZQFqPxoEbV2M263.LEwleBM8TmUUXC', 0, 1, 'escort', 'super_vip', '2025-10-19 16:30:53', 1, NULL, '', '', '', NULL, NULL, 1, NULL, '2025-09-19 16:27:05', '2025-09-19 16:26:19', '2025-09-19 16:30:53'),
(26, 'Iris', 'caiosssss04@gmail.com', '$2y$10$lrRY6fMRUm3YcWjB9r00yuzHxXxcMr6Uw7wU6ZTYgIqHVq8A2V7ou', 0, 1, 'escort', 'vip', '2025-10-19 16:37:12', 1, NULL, '', '', '', NULL, NULL, 1, NULL, '2025-09-19 16:34:22', '2025-09-19 16:34:02', '2025-09-19 16:37:12');

-- --------------------------------------------------------

--
-- Estrutura para tabela `user_activity_logs`
--

CREATE TABLE `user_activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `user_activity_logs`
--

INSERT INTO `user_activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, NULL, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 04:56:23'),
(2, NULL, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 05:09:09'),
(3, NULL, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 05:20:48'),
(4, NULL, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 05:22:56'),
(5, NULL, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 14:41:28'),
(6, 1, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 17:43:42'),
(7, 1, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 17:45:39'),
(8, NULL, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 19:15:55'),
(9, 1, 'escort_created', 'Criou escort: Teste', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 19:57:24'),
(10, 1, 'escort_deleted', 'Deletou escort ID: 11', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 20:09:20'),
(11, 1, 'logout', 'Usuário fez logout', '192.141.146.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-07-24 20:09:26'),
(12, NULL, 'register', 'Nova escort registrada: HabboHote', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:39:48'),
(13, NULL, 'login', 'Escort fez login', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:39:56'),
(14, NULL, 'profile_created', 'Criou perfil: Thiago De Oliveira Queiroz', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:48:30'),
(15, NULL, 'logout', 'Escort fez logout', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:49:09'),
(16, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queirozz', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:49:38'),
(17, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queirozz', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:49:57'),
(18, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queirozz', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:50:11'),
(19, 1, 'escort_approved', 'Aprovou perfil ID: 12', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:50:58'),
(20, 1, 'logout', 'Usuário fez logout', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 13:52:55'),
(21, 1, 'escort_updated', 'Atualizou escort: Adri', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 14:16:48'),
(22, 1, 'logout', 'Usuário fez logout', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-25 21:27:53'),
(23, NULL, 'logout', 'Usuário fez logout', '79.116.111.156', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-25 22:32:47'),
(24, 1, 'logout', 'Usuário fez logout', '200.205.161.194', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-25 22:35:27'),
(25, 5, 'logout', 'Usuário fez logout', '200.205.161.194', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-25 22:36:58'),
(26, NULL, 'register', 'Nova escort registrada: HabboHote', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 02:42:54'),
(27, NULL, 'login', 'Escort fez login', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 02:42:59'),
(28, NULL, 'profile_created', 'Criou perfil: Thiago De Oliveira Queiroz', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 02:44:02'),
(29, 1, 'escort_deleted', 'Deletou escort ID: 13', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 03:06:13'),
(30, 1, 'logout', 'Usuário fez logout', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 03:06:15'),
(31, NULL, 'login', 'Escort fez login', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 03:06:40'),
(32, NULL, 'login', 'Escort fez login', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 03:35:27'),
(33, NULL, 'login', 'Escort fez login', '192.141.146.126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 03:36:30'),
(34, 1, 'logout', 'Usuário fez logout', '192.141.146.126', 'Mozilla/5.0 (Linux; Android 8.0.0; SM-G955U Build/R16NW) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-26 09:36:22'),
(35, 1, 'logout', 'Usuário fez logout', '192.141.146.126', 'Mozilla/5.0 (Linux; Android 8.0.0; SM-G955U Build/R16NW) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-26 09:49:04'),
(36, NULL, 'register', 'Nova escort registrada: teste23', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:30:44'),
(37, NULL, 'register', 'Nova escort registrada: teste23', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:34:39'),
(38, NULL, 'register', 'Nova escort registrada: HabboHote2', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:38:53'),
(39, NULL, 'email_verified', 'Email verificado: thiago2015jp@outlook.com', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:39:44'),
(40, NULL, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:40:06'),
(41, NULL, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:43:06'),
(42, NULL, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Linux; Android 8.0.0; SM-G955U Build/R16NW) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Mobile Safari/537.36', '2025-08-26 15:43:56'),
(43, NULL, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:44:07'),
(44, NULL, 'register', 'Novo usuário registrado: HabboHote33 (Tipo: client)', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:46:09'),
(45, NULL, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:46:17'),
(46, 11, 'register', 'Nova escort registrada: HabboHote3', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:48:24'),
(47, 11, 'email_verified', 'Email verificado: thiago2015jp@outlook.com', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 15:49:32'),
(48, 1, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 16:06:05'),
(49, 1, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 16:06:46'),
(50, 11, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 16:06:55'),
(51, 11, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 16:15:37'),
(52, 12, 'register', 'Novo usuário registrado: HabboHote322 (Tipo: client)', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 16:16:20'),
(53, 12, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 16:16:53'),
(54, 11, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 16:16:59'),
(56, 11, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 21:40:32'),
(57, 1, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 21:40:37'),
(58, 1, 'escort_approved', 'Aprovou perfil ID: 14', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 21:41:22'),
(59, 1, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 21:41:26'),
(60, 12, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 21:42:04'),
(61, 12, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 21:42:37'),
(62, 11, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-26 21:42:44'),
(63, 11, 'login', 'Escort fez login', '200.205.161.194', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-26 23:51:38'),
(64, 11, 'logout', 'Escort fez logout', '200.205.161.194', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-26 23:51:49'),
(65, 11, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:51:36'),
(66, 1, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:51:47'),
(67, 1, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:55:34'),
(68, 11, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:55:44'),
(70, 11, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:58:13'),
(71, 1, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:58:20'),
(72, 1, 'escort_approved', 'Aprovou perfil ID: 15', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:58:46'),
(73, 1, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:59:14'),
(74, 11, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:59:22'),
(76, 11, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:59:39'),
(77, 1, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 01:59:46'),
(78, 1, 'escort_approved', 'Aprovou perfil ID: 15', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:00:00'),
(79, 1, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:00:07'),
(80, 11, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:04:32'),
(82, 11, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:04:46'),
(83, 1, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:04:59'),
(84, 1, 'escort_approved', 'Aprovou perfil ID: 15', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:05:23'),
(85, 1, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:19:49'),
(86, 11, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:19:56'),
(88, 11, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:20:05'),
(89, 1, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:20:29'),
(90, 1, 'escort_approved', 'Aprovou perfil ID: 15', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:20:47'),
(91, 1, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:20:50'),
(92, 1, 'login', 'Usuario fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:24:18'),
(93, 1, 'escort_approved', 'Aprovou perfil ID: 15', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:25:43'),
(94, 1, 'logout', 'Usuario fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:33:20'),
(95, 11, 'login', 'Escort fez login', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-27 02:33:28'),
(96, 13, 'register', 'Novo usuário registrado: marciolopss (Tipo: client)', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-27 18:31:46'),
(97, 1, 'login', 'Usuario fez login', '2804:14d:5cae:1504:fd21:d5e:ae52:af78', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.3.1 Mobile/15E148 Safari/604.1', '2025-08-27 21:11:09'),
(98, 1, 'logout', 'Usuario fez logout', '2804:14d:5cae:1504:fd21:d5e:ae52:af78', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.3.1 Mobile/15E148 Safari/604.1', '2025-08-27 21:11:14'),
(99, 5, 'login', 'Usuario fez login', '2804:14d:5cae:1504:fd21:d5e:ae52:af78', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.3.1 Mobile/15E148 Safari/604.1', '2025-08-27 21:11:30'),
(100, 11, 'logout', 'Escort fez logout', '192.141.145.115', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-28 00:57:21'),
(101, 5, 'login', 'Usuario fez login', '2804:14d:5cae:1504:111f:5e68:ee2:edc9', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-29 13:22:36'),
(102, 1, 'login', 'Usuario fez login', '192.141.146.249', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 13:38:47'),
(103, 5, 'login', 'Usuario fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 13:39:00'),
(104, 1, 'logout', 'Usuario fez logout', '192.141.146.249', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-29 13:46:53'),
(105, 14, 'register', 'Nova escort registrada: marciolops', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 13:49:06'),
(106, 14, 'email_verified', 'Email verificado: marciolopss23@gmail.com', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-08-29 13:53:49'),
(107, 14, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 13:56:23'),
(108, 14, 'login', 'Escort fez login', '79.116.244.212', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:07:02'),
(109, 14, 'logout', 'Escort fez logout', '79.116.244.212', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-29 15:17:27'),
(110, 11, 'login', 'Escort fez login', '192.141.146.249', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-30 13:25:57'),
(114, 5, 'login', 'Usuario fez login', '2804:14d:5cae:1504:cd7e:ede8:ccae:5f11', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-30 14:11:43'),
(115, 5, 'logout', 'Usuario fez logout', '2804:14d:5cae:1504:cd7e:ede8:ccae:5f11', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-30 14:11:58'),
(119, 11, 'logout', 'Escort fez logout', '192.141.146.249', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-30 14:13:44'),
(120, 15, 'register', 'Nova escort registrada: vt004', '2804:14d:5cae:1504:cd7e:ede8:ccae:5f11', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-30 14:14:13'),
(121, 15, 'email_verified', 'Email verificado: kaiosilva.0476@gmail.com', '2804:14d:5cae:1504:cd7e:ede8:ccae:5f11', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-30 14:14:28'),
(122, 15, 'login', 'Escort fez login', '2804:14d:5cae:1504:cd7e:ede8:ccae:5f11', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-30 14:16:09'),
(123, 11, 'login', 'Escort fez login', '192.141.146.249', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-30 16:24:54'),
(124, 11, 'login', 'Escort fez login', '192.141.146.249', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-08-30 17:26:06'),
(132, 11, 'login', 'Escort fez login', '192.141.146.249', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-30 19:44:29'),
(133, 11, 'logout', 'Escort fez logout', '192.141.146.249', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-08-30 19:45:19'),
(135, 5, 'login', 'Usuario fez login', '200.205.161.194', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-01 22:18:05'),
(136, 5, 'logout', 'Usuario fez logout', '200.205.161.194', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-01 22:52:39'),
(137, 11, 'login', 'Escort fez login', '200.205.161.194', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-01 22:52:52'),
(138, 11, 'logout', 'Escort fez logout', '192.141.146.71', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 03:07:05'),
(139, 1, 'login', 'Usuario fez login', '192.141.146.71', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 03:07:20'),
(140, 1, 'logout', 'Usuario fez logout', '192.141.146.71', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 03:07:26'),
(141, 11, 'login', 'Escort fez login', '192.141.146.71', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 03:10:02'),
(144, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:25:35'),
(145, 11, 'logout', 'Escort fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:25:49'),
(146, 1, 'login', 'Usuario fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:25:53'),
(147, 1, 'logout', 'Usuario fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:34:02'),
(148, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:34:08'),
(149, 11, 'logout', 'Escort fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:44:16'),
(150, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:44:22'),
(151, 11, 'logout', 'Escort fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:49:03'),
(152, 1, 'login', 'Usuario fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:49:08'),
(153, 1, 'logout', 'Usuario fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:49:11'),
(154, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:50:50'),
(155, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:51:34'),
(156, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:54:56'),
(157, 11, 'logout', 'Escort fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:57:33'),
(158, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 15:59:21'),
(164, 11, 'logout', 'Escort fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 16:54:03'),
(165, 1, 'login', 'Usuario fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 16:54:08'),
(166, 1, 'escort_approved', 'Aprovou perfil ID: 15', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 16:54:16'),
(167, 1, 'logout', 'Usuario fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 16:59:13'),
(168, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 16:59:18'),
(170, 11, 'logout', 'Escort fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 17:00:51'),
(171, 1, 'login', 'Usuario fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 17:00:56'),
(172, 1, 'escort_approved', 'Aprovou perfil ID: 15', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 17:01:31'),
(173, 1, 'logout', 'Usuario fez logout', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 17:04:03'),
(174, 11, 'login', 'Escort fez login', '192.141.144.131', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36 OPR/120.0.0.0', '2025-09-02 17:04:23'),
(175, 1, 'login', 'Usuario fez login', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-02 19:09:02'),
(176, 1, 'logout', 'Usuario fez logout', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-02 19:16:04'),
(178, 5, 'login', 'Usuario fez login', '200.205.161.194', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-02 22:11:47'),
(179, 5, 'logout', 'Usuario fez logout', '200.205.161.194', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-02 22:13:29'),
(180, 11, 'login', 'Escort fez login', '200.205.161.194', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-02 22:13:46'),
(181, 1, 'login', 'Usuario fez login', '200.205.161.194', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-02 22:19:40'),
(182, 11, 'login', 'Escort fez login', '200.205.161.194', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-02 22:37:47'),
(183, 1, 'login', 'Usuario fez login', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 08:51:56'),
(184, 1, 'escort_rejected', 'Rejeitou perfil ID: 15', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 08:53:51'),
(185, 1, 'logout', 'Usuario fez logout', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 08:57:02'),
(186, 16, 'register', 'Nova escort registrada: Luiza medeiros', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 08:59:46'),
(187, 16, 'email_verified', 'Email verificado: luhmnaraujoo23@gmail.com', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 09:00:12'),
(188, 16, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 09:02:27'),
(189, 16, 'logout', 'Escort fez logout', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 09:25:18'),
(190, 16, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 09:25:30'),
(191, 16, 'logout', 'Escort fez logout', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 09:25:44'),
(192, 1, 'login', 'Usuario fez login', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 09:26:01'),
(193, 1, 'login', 'Usuario fez login', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 11:58:13'),
(194, 16, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:00:37'),
(196, 1, 'escort_approved', 'Aprovou perfil ID: 16', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:06:54'),
(197, 1, 'escort_updated', 'Atualizou escort: Daniela', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:12:21'),
(198, 1, 'escort_deleted', 'Deletou escort ID: 15', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:14:31'),
(199, 1, 'escort_deleted', 'Deletou escort ID: 7', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:14:39'),
(200, 1, 'escort_deleted', 'Deletou escort ID: 3', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:14:47'),
(201, 1, 'escort_deleted', 'Deletou escort ID: 4', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:14:56'),
(202, 1, 'escort_deleted', 'Deletou escort ID: 5', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:15:04'),
(203, 1, 'escort_deleted', 'Deletou escort ID: 6', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:15:11'),
(204, 17, 'register', 'Nova escort registrada: paula', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:17:25'),
(205, 17, 'email_verified', 'Email verificado: marciolopes22552255@gmail.com', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:17:46'),
(206, 17, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:18:05'),
(209, 1, 'escort_approved', 'Aprovou perfil ID: 18', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:24:44'),
(210, 18, 'register', 'Nova escort registrada: Naomi', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:36:02'),
(211, 18, 'email_verified', 'Email verificado: marciolindo2314@gmail.com', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:36:15'),
(213, 18, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:39:01'),
(215, 1, 'escort_approved', 'Aprovou perfil ID: 20', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:43:40'),
(216, 18, 'logout', 'Escort fez logout', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:43:44'),
(217, 19, 'register', 'Nova escort registrada: Graze', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:45:09'),
(218, 19, 'email_verified', 'Email verificado: marciogostoso2314@gmail.com', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:45:48'),
(219, 19, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:46:17'),
(221, 19, 'logout', 'Escort fez logout', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:49:10'),
(222, 20, 'register', 'Nova escort registrada: Julia', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:51:03'),
(223, 20, 'email_verified', 'Email verificado: marciomaravilhoso2314@gmail.com', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:51:39'),
(224, 20, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 12:51:59'),
(226, 1, 'escort_approved', 'Aprovou perfil ID: 21', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:55:44'),
(227, 1, 'escort_approved', 'Aprovou perfil ID: 22', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:55:50'),
(228, 1, 'escort_updated', 'Atualizou escort: Julia', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:57:24'),
(229, 1, 'escort_updated', 'Atualizou escort: Graze', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:58:09'),
(230, 1, 'escort_updated', 'Atualizou escort: Paula', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 12:59:30'),
(231, 1, 'escort_updated', 'Atualizou escort: Naomi', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 13:00:25'),
(233, 1, 'escort_approved', 'Aprovou perfil ID: 23', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 13:02:51'),
(247, 11, 'login', 'Escort fez login', '192.141.147.111', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-03 14:09:10'),
(248, 11, 'logout', 'Escort fez logout', '192.141.147.111', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-03 14:14:31'),
(249, 18, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-03 14:14:35'),
(250, 1, 'login', 'Usuario fez login', '192.141.147.111', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-03 14:14:41'),
(251, 1, 'escort_approved', 'Aprovou perfil ID: 31', '192.141.147.111', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-03 14:14:48'),
(252, 1, 'logout', 'Usuario fez logout', '192.141.147.111', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-03 14:14:54'),
(253, 11, 'login', 'Escort fez login', '192.141.147.111', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-03 14:15:07'),
(266, 11, 'login', 'Escort fez login', '192.141.147.111', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-03 15:07:47'),
(273, 11, 'logout', 'Escort fez logout', '192.141.147.111', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-03 18:23:31'),
(274, 11, 'login', 'Escort fez login', '192.141.147.111', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-03 18:39:51'),
(278, 1, 'logout', 'Usuario fez logout', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-03 23:09:32'),
(281, 11, 'logout', 'Escort fez logout', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 02:56:57'),
(282, 1, 'login', 'Usuario fez login', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 02:57:06'),
(283, 1, 'logout', 'Usuario fez logout', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 03:57:21'),
(284, 11, 'login', 'Escort fez login', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 04:18:27'),
(285, 11, 'video_removed', 'Removeu vídeo de apresentação: Roblox-2025-09-03T00_33_40.884Z (online-video-cutter.com)', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 04:27:50'),
(288, 11, 'video_removed', 'Removeu vídeo de apresentação: man-sitting-on-car-floating-in-the-ocean.3840x2160', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 04:32:36'),
(298, 11, 'video_removed', 'Removeu vídeo de apresentação: man-sitting-on-car-floating-in-the-ocean.3840x2160', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 04:50:04'),
(303, 11, 'video_removed', 'Removeu vídeo de apresentação: Roblox-2025-09-03T00_33_40.884Z (online-video-cutter.com)', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 05:03:38'),
(304, 11, 'video_removed', 'Removeu vídeo de apresentação: Roblox-2025-09-03T00_33_40.884Z (online-video-cutter.com)', '192.141.146.183', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 05:04:12'),
(305, 11, 'login', 'Escort fez login', '192.141.146.183', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-04 05:04:55'),
(310, 11, 'login', 'Escort fez login', '192.141.147.216', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-04 13:11:10'),
(311, 11, 'logout', 'Escort fez logout', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 13:33:03'),
(312, 1, 'login', 'Usuario fez login', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 13:33:10'),
(313, 1, 'logout', 'Usuario fez logout', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 13:41:02'),
(314, 1, 'login', 'Usuario fez login', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 13:46:37'),
(315, 1, 'logout', 'Usuario fez logout', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 13:49:46'),
(316, 1, 'login', 'Usuario fez login', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 14:05:16'),
(317, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 14:05:33'),
(318, 1, 'escort_approved', 'Aprovou perfil ID: 36', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 14:05:39'),
(319, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 14:54:11'),
(320, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 14:57:31'),
(321, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 14:57:37');
INSERT INTO `user_activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(322, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 14:57:57'),
(323, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:02:29'),
(324, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:02:41'),
(325, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:02:42'),
(326, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:06:06'),
(327, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:06:11'),
(328, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:11:53'),
(329, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:12:48'),
(330, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:13:57'),
(331, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:14:18'),
(332, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:14:41'),
(333, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:15:01'),
(334, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:19:07'),
(335, 1, 'escort_updated', 'Atualizou escort: Thiago De Oliveira Queiroz', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:22:03'),
(336, 1, 'logout', 'Usuario fez logout', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 15:52:44'),
(337, 5, 'login', 'Usuario fez login', '2804:14d:5cae:1504:f442:8ec1:dd4:79ba', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-04 16:29:06'),
(338, 5, 'login', 'Usuario fez login', '2804:14d:5cae:1504:f442:8ec1:dd4:79ba', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-04 16:35:29'),
(339, 5, 'logout', 'Usuario fez logout', '2804:14d:5cae:1504:f442:8ec1:dd4:79ba', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-04 16:41:19'),
(340, 11, 'login', 'Escort fez login', '2804:14d:5cae:1504:f442:8ec1:dd4:79ba', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-04 16:43:19'),
(341, 5, 'login', 'Usuario fez login', '2804:14d:5cae:1504:f442:8ec1:dd4:79ba', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-04 18:14:38'),
(342, 11, 'login', 'Escort fez login', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 18:31:14'),
(344, 11, 'logout', 'Escort fez logout', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 18:31:43'),
(345, 1, 'login', 'Usuario fez login', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 18:31:52'),
(346, 1, 'escort_approved', 'Aprovou perfil ID: 36', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 18:32:02'),
(347, 1, 'logout', 'Usuario fez logout', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 19:08:15'),
(348, 11, 'login', 'Escort fez login', '192.141.147.216', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-04 19:08:22'),
(349, 5, 'login', 'Usuario fez login', '2804:14d:5cae:1504:f442:8ec1:dd4:79ba', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/139.0.7258.76 Mobile/15E148 Safari/604.1', '2025-09-04 19:36:11'),
(350, 11, 'logout', 'Escort fez logout', '192.141.145.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-05 20:38:29'),
(351, 1, 'login', 'Usuario fez login', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-06 09:16:13'),
(352, 1, 'logout', 'Usuario fez logout', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-06 09:17:06'),
(353, 18, 'login', 'Escort fez login', '213.177.194.224', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-06 09:20:18'),
(354, 11, 'login', 'Escort fez login', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 02:44:12'),
(355, 11, 'logout', 'Escort fez logout', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 02:48:15'),
(356, 11, 'login', 'Escort fez login', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 02:52:37'),
(357, 11, 'video_removed', 'Removeu vídeo de apresentação: 1251B3E7-EF61-4419-B527-713C97483C41', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 02:54:08'),
(358, 11, 'video_removed', 'Removeu vídeo de apresentação: man-sitting-on-car-floating-in-the-ocean.3840x2160', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 02:54:10'),
(360, 11, 'logout', 'Escort fez logout', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 03:20:45'),
(361, 1, 'login', 'Usuario fez login', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 03:20:51'),
(362, 1, 'escort_approved', 'Aprovou perfil ID: 36', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 03:20:57'),
(363, 1, 'logout', 'Usuario fez logout', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 03:21:47'),
(364, 11, 'login', 'Escort fez login', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 03:21:53'),
(365, 11, 'logout', 'Escort fez logout', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 03:37:07'),
(366, 11, 'login', 'Escort fez login', '192.141.145.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 03:40:00'),
(367, 11, 'logout', 'Escort fez logout', '2001:67c:2628:647:32:804:0:360', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:07:55'),
(368, 18, 'login', 'Escort fez login', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 15:27:51'),
(369, 11, 'login', 'Escort fez login', '2001:67c:2628:647:32:804:0:360', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:38:00'),
(370, 11, 'logout', 'Escort fez logout', '2001:67c:2628:647:32:804:0:360', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:40:10'),
(371, 11, 'login', 'Escort fez login', '2001:67c:2628:647:32:804:0:360', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:41:08'),
(372, 18, 'logout', 'Escort fez logout', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 15:41:46'),
(373, 11, 'logout', 'Escort fez logout', '2001:67c:2628:647:32:804:0:360', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:41:51'),
(374, 18, 'login', 'Escort fez login', '2001:67c:2628:647:32:804:0:360', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:42:51'),
(375, 18, 'login', 'Escort fez login', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 15:42:57'),
(376, 18, 'logout', 'Escort fez logout', '2001:67c:2628:647:32:804:0:360', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:44:06'),
(377, 18, 'logout', 'Escort fez logout', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 15:44:53'),
(378, 20, 'login', 'Escort fez login', '2001:67c:2628:647:32:804:0:360', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:45:29'),
(379, 1, 'login', 'Usuario fez login', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 15:45:51'),
(380, 20, 'logout', 'Escort fez logout', '192.141.147.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:46:20'),
(381, 19, 'login', 'Escort fez login', '192.141.147.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:46:38'),
(382, 19, 'logout', 'Escort fez logout', '192.141.147.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:47:08'),
(383, 1, 'login', 'Usuario fez login', '192.141.147.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 15:50:30'),
(384, 1, 'logout', 'Usuario fez logout', '192.141.147.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 16:01:37'),
(385, 1, 'escort_updated', 'Atualizou escort: Julia', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-08 20:38:35'),
(386, 11, 'login', 'Escort fez login', '192.141.147.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-08 20:52:27'),
(387, 11, 'login', 'Escort fez login', '192.141.147.66', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-09 18:34:24'),
(388, 11, 'logout', 'Escort fez logout', '192.141.147.66', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-09 18:35:04'),
(389, 11, 'login', 'Escort fez login', '192.141.147.66', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-09 19:23:53'),
(391, 1, 'login', 'Usuario fez login', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:26:00'),
(392, 1, 'logout', 'Usuario fez logout', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:36:00'),
(393, 16, 'login', 'Escort fez login', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:36:18'),
(394, 16, 'logout', 'Escort fez logout', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:41:37'),
(395, 1, 'login', 'Usuario fez login', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:42:09'),
(396, 1, 'escort_created', 'Criou escort: MARCIO ALMEIDA LOPES', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:49:02'),
(397, 1, 'escort_created', 'Criou escort: alicia', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:50:25'),
(398, 1, 'logout', 'Usuario fez logout', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:53:41'),
(399, 21, 'register', 'Nova escort registrada: marcio', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:57:53'),
(400, 21, 'email_verified', 'Email verificado: marcioreliquiabarra@gmail.com', '62.57.88.63', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36', '2025-09-09 23:59:11'),
(401, 21, 'login', 'Escort fez login', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-09 23:59:34'),
(402, 21, 'logout', 'Escort fez logout', '62.57.88.63', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 00:01:27'),
(403, 1, 'login', 'Usuario fez login', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 12:06:34'),
(404, 1, 'login', 'Usuario fez login', '192.141.145.171', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-10 12:41:19'),
(405, 1, 'login', 'Usuario fez login', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 15:58:13'),
(406, 18, 'login', 'Escort fez login', '2804:14d:5cae:1504:eca8:6cd4:25cc:747a', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.101 Mobile/15E148 Safari/604.1', '2025-09-10 16:47:47'),
(407, 18, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:eca8:6cd4:25cc:747a', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.101 Mobile/15E148 Safari/604.1', '2025-09-10 16:52:03'),
(408, 18, 'login', 'Escort fez login', '2804:14d:5cae:1504:eca8:6cd4:25cc:747a', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.101 Mobile/15E148 Safari/604.1', '2025-09-10 16:52:11'),
(411, 1, 'escort_approved', 'Aprovou perfil ID: 20', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 16:58:11'),
(412, 1, 'escort_approved', 'Aprovou perfil ID: 20', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 17:43:05'),
(413, 1, 'escort_deleted', 'Deletou escort ID: 39', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 18:44:15'),
(414, 1, 'escort_deleted', 'Deletou escort ID: 38', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 18:44:19'),
(415, 1, 'escort_deleted', 'Deletou escort ID: 36', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 18:44:22'),
(416, 1, 'escort_deleted', 'Deletou escort ID: 22', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 18:44:26'),
(417, 1, 'escort_deleted', 'Deletou escort ID: 21', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 18:44:29'),
(418, 1, 'escort_deleted', 'Deletou escort ID: 20', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 18:44:32'),
(419, 1, 'escort_deleted', 'Deletou escort ID: 18', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 18:44:35'),
(420, 1, 'escort_deleted', 'Deletou escort ID: 16', '2804:14d:5cae:1504:b0ad:fe64:e6b2:306', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 18:44:38'),
(421, 18, 'login', 'Escort fez login', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-10 22:42:33'),
(424, 1, 'escort_approved', 'Aprovou perfil ID: 40', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 17:05:12'),
(425, 1, 'escort_updated', 'Admin actualizó escort: marcio', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 17:27:34'),
(426, 1, 'escort_updated', 'Admin actualizó escort: marcio', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 19:16:10'),
(427, 1, 'escort_approved', 'Aprovou perfil ID: 40', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 19:16:22'),
(428, 1, 'escort_created', 'Admin criou escort: Teste', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 19:17:10'),
(429, 1, 'logout', 'Usuario fez logout', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 19:21:32'),
(430, 1, 'login', 'Usuario fez login', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 21:37:13'),
(431, 1, 'logout', 'Usuario fez logout', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 21:40:34'),
(432, 1, 'login', 'Usuario fez login', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 21:56:43'),
(433, 1, 'escort_updated', 'Admin atualizó escort: marcio', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 21:57:02'),
(434, 1, 'escort_updated', 'Admin atualizó escort: marcio', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 21:57:06'),
(435, 1, 'escort_updated', 'Admin atualizó escort: marcio', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 21:57:25'),
(436, 1, 'escort_updated', 'Admin atualizó escort: Teste', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 21:59:35'),
(437, 1, 'escort_created', 'Admin criou escort: Thiago Queiroz', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 22:00:17'),
(438, 1, 'logout', 'Usuario fez logout', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 22:01:01'),
(439, 11, 'login', 'Escort fez login', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 22:01:17'),
(440, 11, 'logout', 'Escort fez logout', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 22:01:45'),
(441, 1, 'login', 'Usuario fez login', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 22:01:53'),
(442, 1, 'escort_updated', 'Admin atualizó escort: Thiago Queiroz', '192.141.147.96', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-11 22:08:36'),
(443, 1, 'login', 'Usuario fez login', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-12 22:26:18'),
(444, 1, 'login', 'Usuario fez login', '192.141.146.26', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 03:52:02'),
(445, 1, 'video_removed', 'Removeu vídeo de apresentação: Roblox-2025-09-03T00_33_40.884Z (online-video-cutter.com)', '192.141.146.26', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 04:00:01'),
(446, 1, 'escort_updated', 'Admin atualizó escort: Thiago Queiroz', '192.141.146.26', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 04:49:59'),
(447, 1, 'escort_deleted', 'Admin deletou escort: marcio', '192.141.146.26', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-13 04:51:54'),
(448, 1, 'logout', 'Usuario fez logout', '192.141.146.221', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 21:48:18'),
(449, 1, 'login', 'Usuario fez login', '192.141.146.221', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-15 21:49:07'),
(450, 1, 'login', 'Usuario fez login', '213.177.194.48', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36', '2025-09-16 14:15:34'),
(451, 1, 'logout', 'Usuario fez logout', '213.177.194.48', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36', '2025-09-16 14:17:09'),
(452, 1, 'login', 'Usuario fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 18:05:34'),
(453, 1, 'login', 'Usuario fez login', '192.141.146.50', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 OPR/121.0.0.0', '2025-09-16 18:22:53'),
(454, 1, 'escort_created', 'Admin criou escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 20:34:58'),
(455, 1, 'escort_deleted', 'Admin deletou escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 20:35:40'),
(456, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:348c:58c6:d2c0:beed', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-16 20:43:30'),
(457, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:348c:58c6:d2c0:beed', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-16 21:45:22'),
(458, 1, 'logout', 'Usuario fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 22:26:55'),
(459, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 22:28:56'),
(460, 1, 'escort_created', 'Admin criou escort: Alicia', '2804:14d:5cae:1504:348c:58c6:d2c0:beed', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-16 22:33:54'),
(461, 1, 'escort_deleted', 'Admin deletou escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 22:34:13'),
(462, 1, 'escort_created', 'Admin criou escort: Alicia', '2804:14d:5cae:1504:348c:58c6:d2c0:beed', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-16 22:34:34'),
(463, 1, 'escort_deleted', 'Admin deletou escort: ID: 44', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 22:34:49'),
(464, 1, 'escort_deleted', 'Admin deletou escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 22:34:53'),
(465, 1, 'escort_deleted', 'Admin deletou escort: ID: 45', '2804:14d:5cae:1504:348c:58c6:d2c0:beed', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-16 22:35:02'),
(466, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:348c:58c6:d2c0:beed', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-16 22:38:04'),
(467, 1, 'escort_created', 'Admin criou escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 23:28:26'),
(468, 1, 'escort_updated', 'Admin atualizó escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 23:29:40'),
(469, 1, 'escort_updated', 'Admin atualizó escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-16 23:30:03'),
(470, 1, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:348c:58c6:d2c0:beed', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-16 23:32:58'),
(471, 1, 'login', 'Escort fez login', '213.177.194.48', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36', '2025-09-16 23:56:49'),
(472, 1, 'escort_updated', 'Admin atualizó escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 00:00:36'),
(473, 1, 'login', 'Escort fez login', '79.117.66.244', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36', '2025-09-17 09:16:53'),
(474, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:e8f0:8125:9425:e002', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-17 15:11:00'),
(477, 11, 'login', 'Escort fez login', '2804:42ec:45:a200:3563:c957:35f4:9fec', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-17 15:31:29'),
(478, 11, 'logout', 'Escort fez logout', '2804:42ec:45:a200:3563:c957:35f4:9fec', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-17 15:31:43'),
(479, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 16:36:43'),
(480, 1, 'escort_approved', 'Admin aprovou escort ID: 46', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 16:38:14'),
(481, 1, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 17:49:47'),
(482, 22, 'register', 'Nova escort registrada: Melani', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:01:34'),
(483, 22, 'email_verified', 'Email verificado: marciolindo2314@gmail.com', '79.116.145.64', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36', '2025-09-17 18:04:07'),
(484, 22, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:04:30'),
(485, 22, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:05:13'),
(486, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:05:28'),
(487, 1, 'escort_created', 'Admin criou escort: Melani', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:08:36'),
(488, 1, 'escort_updated', 'Admin atualizó escort: Melani', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:08:50'),
(489, 1, 'escort_updated', 'Admin atualizó escort: Melani', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:09:28'),
(490, 1, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:19:35'),
(491, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:21:17'),
(495, 1, 'escort_approved', 'Admin aprovou escort ID: 46', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:27:28'),
(496, 1, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:48:28'),
(497, 23, 'register', 'Nova escort registrada: Paula', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:51:46'),
(498, 23, 'email_verified', 'Email verificado: marciogostoso2314@gmail.com', '213.177.194.48', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36', '2025-09-17 18:52:56'),
(499, 23, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:53:10'),
(500, 23, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:53:14'),
(501, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:53:17'),
(502, 1, 'escort_created', 'Admin criou escort: Paula', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:57:04'),
(503, 1, 'escort_updated', 'Admin atualizó escort: Paula', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:57:20'),
(504, 1, 'escort_updated', 'Admin atualizó escort: Paula', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 18:59:02'),
(505, 1, 'escort_updated', 'Admin atualizó escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:05:34'),
(506, 1, 'escort_updated', 'Admin atualizó escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:05:39'),
(507, 1, 'escort_updated', 'Admin atualizó escort: Alicia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:06:58'),
(508, 1, 'escort_updated', 'Admin atualizó escort: Melani', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:10:09'),
(509, 1, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:11:52'),
(510, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:12:56'),
(511, 1, 'escort_deleted', 'Admin deletou escort: Teste', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:13:15'),
(512, 1, 'escort_deleted', 'Admin deletou escort: Thiago Queiroz', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:13:21'),
(513, 1, 'escort_created', 'Admin criou escort: Danna', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:16:56'),
(514, 1, 'escort_updated', 'Admin atualizó escort: Danna', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:17:09'),
(515, 1, 'escort_updated', 'Admin atualizó escort: Danna', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:17:34'),
(516, 1, 'escort_updated', 'Admin atualizó escort: Danna', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 20:17:59'),
(517, 1, 'escort_created', 'Admin criou escort: Daniele', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 21:09:27'),
(518, 1, 'escort_updated', 'Admin atualizó escort: Daniele', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 21:09:40'),
(519, 1, 'escort_updated', 'Admin atualizó escort: Daniele', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-17 21:09:58'),
(520, 24, 'register', 'Novo usuário registrado: Michele Loters (Tipo: client)', '2804:14d:688e:4938:b4d9:8b02:7b8a:b359', 'Mozilla/5.0 (iPhone; CPU iPhone OS 26_0_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-19 09:11:35'),
(521, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:09:05'),
(522, 1, 'escort_created', 'Admin criou escort: Paula', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:13:43'),
(523, 1, 'escort_updated', 'Admin atualizó escort: Paula', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:13:56'),
(524, 1, 'escort_updated', 'Admin atualizó escort: Paula', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:16:26'),
(525, 1, 'escort_updated', 'Admin atualizó escort: Graze', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:18:57'),
(526, 1, 'escort_created', 'Admin criou escort: Naomi', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:21:55'),
(527, 1, 'escort_updated', 'Admin atualizó escort: Naomi', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:23:05'),
(528, 1, 'escort_updated', 'Admin atualizó escort: Naomi', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:23:37'),
(529, 1, 'escort_updated', 'Admin atualizó escort: Naomi', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:23:46'),
(530, 1, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:25:15'),
(531, 25, 'register', 'Nova escort registrada: Talia', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:26:19'),
(532, 25, 'email_verified', 'Email verificado: kaiosilva.0476@gmail.com', '2804:14d:5cae:1504:2d78:c80c:c9e1:ee8b', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-19 16:26:58'),
(533, 25, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:27:05'),
(534, 25, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:27:08'),
(535, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:27:17'),
(536, 1, 'escort_created', 'Admin criou escort: Talía', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:30:53'),
(537, 1, 'escort_updated', 'Admin atualizó escort: Talía', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:31:06'),
(538, 1, 'escort_updated', 'Admin atualizó escort: Talía', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:32:07'),
(539, 1, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:32:23'),
(540, 26, 'register', 'Nova escort registrada: Iris', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:34:02'),
(541, 26, 'email_verified', 'Email verificado: caiosssss04@gmail.com', '2804:14d:5cae:1504:2d78:c80c:c9e1:ee8b', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', '2025-09-19 16:34:16'),
(542, 26, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:34:22'),
(543, 26, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:34:25'),
(544, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:34:33'),
(545, 1, 'escort_created', 'Admin criou escort: Iris', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:37:12'),
(546, 1, 'escort_updated', 'Admin atualizó escort: Iris', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:37:27'),
(547, 1, 'escort_updated', 'Admin atualizó escort: Iris', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:37:46'),
(548, 1, 'logout', 'Escort fez logout', '2804:14d:5cae:1504:6c01:dcaf:eb11:df3e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 16:38:07'),
(549, 1, 'login', 'Escort fez login', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 21:55:47'),
(550, 1, 'escort_updated', 'Admin atualizó escort: Graze', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 21:59:50'),
(551, 1, 'escort_updated', 'Admin atualizó escort: Alicia', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:01:08'),
(552, 1, 'escort_updated', 'Admin atualizó escort: Iris', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:01:46'),
(553, 1, 'escort_updated', 'Admin atualizó escort: Iris', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:02:33');
INSERT INTO `user_activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(554, 1, 'escort_updated', 'Admin atualizó escort: Iris', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:06:01'),
(555, 1, 'escort_updated', 'Admin atualizó escort: Iris', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:06:08'),
(556, 1, 'escort_updated', 'Admin atualizó escort: Talía', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:08:52'),
(557, 1, 'escort_updated', 'Admin atualizó escort: Naomi', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:10:39'),
(558, 1, 'escort_updated', 'Admin atualizó escort: Graze', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:12:13'),
(559, 1, 'escort_updated', 'Admin atualizó escort: Daniele', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:13:37'),
(560, 1, 'escort_updated', 'Admin atualizó escort: Danna', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:14:36'),
(561, 1, 'escort_updated', 'Admin atualizó escort: Paula', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:15:27'),
(562, 1, 'escort_updated', 'Admin atualizó escort: Melani', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-19 22:16:42'),
(563, 1, 'login', 'Escort fez login', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-22 20:41:40'),
(565, 1, 'login', 'Escort fez login', '2804:14d:5cae:1504:25d1:d58f:d340:97d2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-22 20:52:30'),
(580, 1, 'escort_approved', 'Aprovou perfil ID: 46', '213.177.194.48', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-22 21:06:06');

-- --------------------------------------------------------

--
-- Estrutura para tabela `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_token` varchar(128) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `user_subscriptions`
--

CREATE TABLE `user_subscriptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `status` enum('active','expired','cancelled','pending') DEFAULT 'pending',
  `starts_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_id` varchar(100) DEFAULT NULL,
  `amount_paid` decimal(10,2) DEFAULT NULL,
  `auto_renew` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `vip_plans`
--

CREATE TABLE `vip_plans` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL DEFAULT 30,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `stripe_price_id` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `cities`
--
ALTER TABLE `cities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Índices de tabela `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `target_type_id` (`target_type`,`target_id`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Índices de tabela `comment_stats`
--
ALTER TABLE `comment_stats`
  ADD PRIMARY KEY (`target_type`,`target_id`);

--
-- Índices de tabela `escorts`
--
ALTER TABLE `escorts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `city_id` (`city_id`),
  ADD KEY `idx_escorts_status` (`status`),
  ADD KEY `idx_escorts_user_id` (`escort_user_id`),
  ADD KEY `idx_escorts_updated_by` (`last_updated_by`);

--
-- Índices de tabela `escort_auth_tokens`
--
ALTER TABLE `escort_auth_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `token` (`token`),
  ADD KEY `type` (`type`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Índices de tabela `escort_gallery`
--
ALTER TABLE `escort_gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `escort_id` (`escort_id`),
  ADD KEY `image_order` (`image_order`);

--
-- Índices de tabela `escort_notifications`
--
ALTER TABLE `escort_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `escort_id` (`escort_id`),
  ADD KEY `type` (`type`),
  ADD KEY `is_read` (`is_read`);

--
-- Índices de tabela `escort_presentation_videos`
--
ALTER TABLE `escort_presentation_videos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_escort_videos` (`escort_id`,`is_active`);

--
-- Índices de tabela `escort_private_media`
--
ALTER TABLE `escort_private_media`
  ADD PRIMARY KEY (`id`),
  ADD KEY `escort_id` (`escort_id`),
  ADD KEY `media_type` (`media_type`),
  ADD KEY `required_plan` (`required_plan`);

--
-- Índices de tabela `escort_subscriptions`
--
ALTER TABLE `escort_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `escort_id` (`escort_id`),
  ADD KEY `plan_id` (`plan_id`),
  ADD KEY `status` (`status`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Índices de tabela `likes`
--
ALTER TABLE `likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_like` (`user_id`,`target_type`,`target_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `target_type_id` (`target_type`,`target_id`);

--
-- Índices de tabela `like_stats`
--
ALTER TABLE `like_stats`
  ADD PRIMARY KEY (`target_type`,`target_id`);

--
-- Índices de tabela `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `from_user_id` (`from_user_id`),
  ADD KEY `read_at` (`read_at`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`read_at`);

--
-- Índices de tabela `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `subscription_id` (`subscription_id`),
  ADD KEY `plan_id` (`plan_id`),
  ADD KEY `status` (`status`);

--
-- Índices de tabela `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Índices de tabela `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Índices de tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `reset_token` (`reset_token`),
  ADD KEY `verification_token` (`verification_token`),
  ADD KEY `idx_users_email_active` (`email`,`active`),
  ADD KEY `idx_users_username_active` (`username`,`active`),
  ADD KEY `idx_users_last_login` (`last_login`),
  ADD KEY `idx_users_is_escort` (`is_escort`);

--
-- Índices de tabela `user_activity_logs`
--
ALTER TABLE `user_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_activity_logs_user_action` (`user_id`,`action`);

--
-- Índices de tabela `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `session_token` (`session_token`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Índices de tabela `user_subscriptions`
--
ALTER TABLE `user_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `plan_id` (`plan_id`),
  ADD KEY `status` (`status`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Índices de tabela `vip_plans`
--
ALTER TABLE `vip_plans`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `cities`
--
ALTER TABLE `cities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=166;

--
-- AUTO_INCREMENT de tabela `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de tabela `escorts`
--
ALTER TABLE `escorts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT de tabela `escort_auth_tokens`
--
ALTER TABLE `escort_auth_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `escort_gallery`
--
ALTER TABLE `escort_gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT de tabela `escort_notifications`
--
ALTER TABLE `escort_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT de tabela `escort_presentation_videos`
--
ALTER TABLE `escort_presentation_videos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de tabela `escort_private_media`
--
ALTER TABLE `escort_private_media`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `escort_subscriptions`
--
ALTER TABLE `escort_subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `likes`
--
ALTER TABLE `likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `payment_transactions`
--
ALTER TABLE `payment_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de tabela `user_activity_logs`
--
ALTER TABLE `user_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=581;

--
-- AUTO_INCREMENT de tabela `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `user_subscriptions`
--
ALTER TABLE `user_subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `vip_plans`
--
ALTER TABLE `vip_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Estrutura para view `active_subscriptions`
--
DROP TABLE IF EXISTS `active_subscriptions`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `active_subscriptions`  AS SELECT `us`.`id` AS `id`, `us`.`user_id` AS `user_id`, `us`.`plan_id` AS `plan_id`, `us`.`status` AS `status`, `us`.`starts_at` AS `starts_at`, `us`.`expires_at` AS `expires_at`, `us`.`payment_method` AS `payment_method`, `us`.`payment_id` AS `payment_id`, `us`.`amount_paid` AS `amount_paid`, `us`.`auto_renew` AS `auto_renew`, `us`.`created_at` AS `created_at`, `us`.`updated_at` AS `updated_at`, `u`.`username` AS `username`, `u`.`email` AS `email`, `sp`.`name` AS `plan_name`, `sp`.`features` AS `plan_features`, `sp`.`color` AS `plan_color`, `sp`.`icon` AS `plan_icon` FROM ((`user_subscriptions` `us` join `users` `u` on(`us`.`user_id` = `u`.`id`)) join `subscription_plans` `sp` on(`us`.`plan_id` = `sp`.`id`)) WHERE `us`.`status` = 'active' AND `us`.`expires_at` > current_timestamp() ;

-- --------------------------------------------------------

--
-- Estrutura para view `active_users`
--
DROP TABLE IF EXISTS `active_users`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `active_users`  AS SELECT `users`.`id` AS `id`, `users`.`username` AS `username`, `users`.`email` AS `email`, `users`.`last_login` AS `last_login`, `users`.`created_at` AS `created_at` FROM `users` WHERE `users`.`active` = 1 ;

-- --------------------------------------------------------

--
-- Estrutura para view `escort_approval_stats`
--
DROP TABLE IF EXISTS `escort_approval_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `escort_approval_stats`  AS SELECT count(0) AS `total`, count(case when `escorts`.`status` = 'pending' then 1 end) AS `pending`, count(case when `escorts`.`status` = 'approved' then 1 end) AS `approved`, count(case when `escorts`.`status` = 'rejected' then 1 end) AS `rejected`, count(case when `escorts`.`status` = 'draft' then 1 end) AS `drafts` FROM `escorts` ;

-- --------------------------------------------------------

--
-- Estrutura para view `escort_like_stats`
--
DROP TABLE IF EXISTS `escort_like_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `escort_like_stats`  AS SELECT `e`.`id` AS `id`, `e`.`name` AS `name`, `e`.`image_url` AS `image_url`, `e`.`location` AS `location`, `e`.`type` AS `type`, count(`l`.`id`) AS `total_likes`, count(case when `l`.`created_at` >= current_timestamp() - interval 7 day then 1 end) AS `likes_this_week`, count(case when `l`.`created_at` >= current_timestamp() - interval 1 day then 1 end) AS `likes_today` FROM (`escorts` `e` left join `likes` `l` on(`l`.`target_type` = 'escort' and `l`.`target_id` = `e`.`id`)) GROUP BY `e`.`id`, `e`.`name`, `e`.`image_url`, `e`.`location`, `e`.`type` ;

-- --------------------------------------------------------

--
-- Estrutura para view `pending_escort_approvals`
--
DROP TABLE IF EXISTS `pending_escort_approvals`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `pending_escort_approvals`  AS SELECT `e`.`id` AS `id`, `e`.`escort_user_id` AS `escort_user_id`, `e`.`name` AS `name`, `e`.`age` AS `age`, `e`.`image_url` AS `image_url`, `e`.`location` AS `location`, `e`.`zone` AS `zone`, `e`.`description` AS `description`, `e`.`phone` AS `phone`, `e`.`nationality` AS `nationality`, `e`.`vip` AS `vip`, `e`.`top` AS `top`, `e`.`super_vip` AS `super_vip`, `e`.`verificado` AS `verificado`, `e`.`telegram` AS `telegram`, `e`.`city_id` AS `city_id`, `e`.`latitude` AS `latitude`, `e`.`longitude` AS `longitude`, `e`.`map_address` AS `map_address`, `e`.`created_at` AS `created_at`, `e`.`updated_at` AS `updated_at`, `e`.`type` AS `type`, `e`.`whatsapp` AS `whatsapp`, `e`.`status` AS `status`, `e`.`is_approved` AS `is_approved`, `e`.`approval_notes` AS `approval_notes`, `e`.`last_updated_by` AS `last_updated_by`, `u`.`username` AS `username`, `u`.`email` AS `email`, `u`.`created_at` AS `user_registered`, `c`.`title` AS `city_name` FROM ((`escorts` `e` join `users` `u` on(`e`.`escort_user_id` = `u`.`id`)) left join `cities` `c` on(`e`.`city_id` = `c`.`id`)) WHERE `e`.`status` in ('pending','draft') ORDER BY `e`.`created_at` ASC ;

-- --------------------------------------------------------

--
-- Estrutura para view `plan_statistics`
--
DROP TABLE IF EXISTS `plan_statistics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `plan_statistics`  AS SELECT `sp`.`name` AS `plan_name`, `sp`.`slug` AS `plan_slug`, `sp`.`price` AS `price`, count(`us`.`id`) AS `total_subscribers`, count(case when `us`.`status` = 'active' then 1 end) AS `active_subscribers`, sum(case when `us`.`status` = 'active' then `sp`.`price` else 0 end) AS `monthly_revenue` FROM (`subscription_plans` `sp` left join `user_subscriptions` `us` on(`sp`.`id` = `us`.`plan_id`)) GROUP BY `sp`.`id`, `sp`.`name`, `sp`.`slug`, `sp`.`price` ORDER BY `sp`.`sort_order` ASC ;

-- --------------------------------------------------------

--
-- Estrutura para view `popular_escorts`
--
DROP TABLE IF EXISTS `popular_escorts`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `popular_escorts`  AS SELECT `e`.`id` AS `id`, `e`.`name` AS `name`, `e`.`image_url` AS `image_url`, `e`.`location` AS `location`, coalesce(`ls`.`total_likes`,0) AS `total_likes` FROM (`escorts` `e` left join `like_stats` `ls` on(`ls`.`target_type` = 'escort' and `ls`.`target_id` = `e`.`id`)) ORDER BY coalesce(`ls`.`total_likes`,0) DESC ;

-- --------------------------------------------------------

--
-- Estrutura para view `popular_users`
--
DROP TABLE IF EXISTS `popular_users`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `popular_users`  AS SELECT `u`.`id` AS `id`, `u`.`username` AS `username`, `u`.`email` AS `email`, coalesce(`ls`.`total_likes`,0) AS `total_likes` FROM (`users` `u` left join `like_stats` `ls` on(`ls`.`target_type` = 'user' and `ls`.`target_id` = `u`.`id`)) WHERE `u`.`active` = 1 ORDER BY coalesce(`ls`.`total_likes`,0) DESC ;

-- --------------------------------------------------------

--
-- Estrutura para view `recent_activity`
--
DROP TABLE IF EXISTS `recent_activity`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u333528817_escorts`@`127.0.0.1` SQL SECURITY DEFINER VIEW `recent_activity`  AS SELECT `ual`.`id` AS `id`, `u`.`username` AS `username`, `u`.`email` AS `email`, `ual`.`action` AS `action`, `ual`.`description` AS `description`, `ual`.`ip_address` AS `ip_address`, `ual`.`created_at` AS `created_at` FROM (`user_activity_logs` `ual` left join `users` `u` on(`ual`.`user_id` = `u`.`id`)) ORDER BY `ual`.`created_at` DESC LIMIT 0, 100 ;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `escorts`
--
ALTER TABLE `escorts`
  ADD CONSTRAINT `escorts_ibfk_1` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`),
  ADD CONSTRAINT `fk_escorts_updated_by` FOREIGN KEY (`last_updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_escorts_user` FOREIGN KEY (`escort_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Restrições para tabelas `escort_auth_tokens`
--
ALTER TABLE `escort_auth_tokens`
  ADD CONSTRAINT `escort_auth_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `escort_gallery`
--
ALTER TABLE `escort_gallery`
  ADD CONSTRAINT `escort_gallery_ibfk_1` FOREIGN KEY (`escort_id`) REFERENCES `escorts` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `escort_notifications`
--
ALTER TABLE `escort_notifications`
  ADD CONSTRAINT `escort_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `escort_notifications_ibfk_2` FOREIGN KEY (`escort_id`) REFERENCES `escorts` (`id`) ON DELETE SET NULL;

--
-- Restrições para tabelas `escort_presentation_videos`
--
ALTER TABLE `escort_presentation_videos`
  ADD CONSTRAINT `fk_presentation_video_escort` FOREIGN KEY (`escort_id`) REFERENCES `escorts` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `escort_private_media`
--
ALTER TABLE `escort_private_media`
  ADD CONSTRAINT `escort_private_media_ibfk_1` FOREIGN KEY (`escort_id`) REFERENCES `escorts` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
