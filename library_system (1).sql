-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3307
-- Час створення: Трв 19 2025 р., 04:53
-- Версія сервера: 8.0.30
-- Версія PHP: 8.0.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База даних: `library_system`
--

-- --------------------------------------------------------

--
-- Структура таблиці `books`
--

CREATE TABLE `books` (
  `id` int NOT NULL,
  `library_id` int NOT NULL,
  `title` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `author` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb3_unicode_ci,
  `image_path` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `times_borrowed` int DEFAULT '0',
  `times_reserved` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `books`
--

INSERT INTO `books` (`id`, `library_id`, `title`, `author`, `description`, `image_path`, `times_borrowed`, `times_reserved`) VALUES
(13, 1, '1984', 'Джордж Орвелл', 'Антиутопічний роман, який описує тоталітарне суспільство, в якому панує партія, що контролює кожен аспект життя громадян.', 'images/1984.jpg', 150, 35),
(14, 2, 'Убік', 'Філіп Дік', 'Науково-фантастичний роман, що розглядає проблеми реальності, часу та свідомості у майбутньому світі.', 'images/ubik.jpg', 120, 45),
(15, 3, 'Великий Гетсбі', 'Френсіс Скотт Фіцджеральд', 'Роман, що описує життя американської еліти в період 1920-х років і ставить питання про справжнє значення американської мрії.', 'images/gatsby.jpg', 200, 50),
(16, 4, 'Мобі Дік', 'Герман Мелвілл', 'Роман, який описує мандрівку на кораблі \"Пекод\" і переслідування величезного білого кита Мобі Діка.', 'images/moby_dick.jpg', 86, 26),
(17, 5, 'Убивця', 'Ернест Хемінгуей', 'Історія про катастрофічний конфлікт між головним героєм і його внутрішнім \"я\", що представляє уособлення страждання та боротьби.', 'images/hemingway_killer.jpg', 60, 20);

-- --------------------------------------------------------

--
-- Структура таблиці `book_genres`
--

CREATE TABLE `book_genres` (
  `book_id` int NOT NULL,
  `genre_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблиці `borrowed_books`
--

CREATE TABLE `borrowed_books` (
  `id` int NOT NULL,
  `reader_id` int NOT NULL,
  `book_id` int NOT NULL,
  `borrow_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `returned_late` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблиці `email_notifications`
--

CREATE TABLE `email_notifications` (
  `id` int NOT NULL,
  `reader_id` int NOT NULL,
  `notification_type` enum('new_genre_books','popular_book','top5_reader') COLLATE utf8mb3_unicode_ci NOT NULL,
  `book_id` int DEFAULT NULL,
  `genre_id` int DEFAULT NULL,
  `sent_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `email_notifications`
--

INSERT INTO `email_notifications` (`id`, `reader_id`, `notification_type`, `book_id`, `genre_id`, `sent_date`) VALUES
(1, 1, 'top5_reader', NULL, NULL, '2025-05-19 01:14:30');

-- --------------------------------------------------------

--
-- Структура таблиці `genres`
--

CREATE TABLE `genres` (
  `id` int NOT NULL,
  `name` varchar(50) COLLATE utf8mb3_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `genres`
--

INSERT INTO `genres` (`id`, `name`) VALUES
(1, 'Фантастика'),
(2, 'Детектив'),
(3, 'Роман'),
(4, 'Поезія'),
(5, 'Історичний'),
(6, 'Наукова література'),
(7, 'Біографія'),
(8, 'Фентезі'),
(9, 'Трилер'),
(10, 'Дитяча література');

-- --------------------------------------------------------

--
-- Структура таблиці `libraries`
--

CREATE TABLE `libraries` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `libraries`
--

INSERT INTO `libraries` (`id`, `name`, `address`, `phone`, `email`) VALUES
(1, 'Центральна бібліотека', 'м. Київ, вул. Хрещатик, 1', '+380441234567', 'central@library.ua'),
(2, 'Наукова бібліотека', 'м. Київ, вул. Грушевського, 5', '+380445678901', 'science@library.ua'),
(3, 'Дитяча бібліотека', 'м. Київ, вул. Лисенка, 12', '+380449876543', 'kids@library.ua'),
(4, 'Університетська бібліотека', 'м. Київ, вул. Володимирська, 58', '+380443214567', 'university@library.ua'),
(5, 'Районна бібліотека', 'м. Київ, вул. Богдана Хмельницького, 25', '+380447654321', 'district@library.ua');

-- --------------------------------------------------------

--
-- Структура таблиці `readers`
--

CREATE TABLE `readers` (
  `id` int NOT NULL,
  `library_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL,
  `photo_path` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `total_books_taken` int DEFAULT '0',
  `books_returned` int DEFAULT '0',
  `books_not_returned` int DEFAULT '0',
  `books_returned_late` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `is_in_top5` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `readers`
--

INSERT INTO `readers` (`id`, `library_id`, `name`, `email`, `phone`, `photo_path`, `total_books_taken`, `books_returned`, `books_not_returned`, `books_returned_late`, `rating`, `is_in_top5`) VALUES
(1, 4, 'Іван', 'gfgfgk@gmail.com', '+38056548788', NULL, 0, 0, 0, 0, 0, 1),
(2, 1, 'Іван Петренко', 'ivan.petrenko@example.com', '+380441234567', 'images/ivan.jpg', 15, 12, 3, 2, 4, 1),
(3, 2, 'Марія Іванова', 'maria.ivanova@example.com', '+380445678901', 'images/maria.jpg', 22, 20, 2, 1, 5, 1),
(4, 3, 'Олександр Сидоренко', 'alex.sydorenko@example.com', '+380449876543', 'images/alex.jpg', 10, 8, 2, 0, 3, 0),
(5, 4, 'Тетяна Ковальчук', 'tetiana.kovalchuk@example.com', '+380443214567', 'images/tetiana.jpg', 30, 28, 2, 3, 5, 1);

-- --------------------------------------------------------

--
-- Структура таблиці `reader_favorite_books`
--

CREATE TABLE `reader_favorite_books` (
  `reader_id` int NOT NULL,
  `book_id` int NOT NULL,
  `interest_count` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `reader_favorite_books`
--

INSERT INTO `reader_favorite_books` (`reader_id`, `book_id`, `interest_count`) VALUES
(1, 16, 1);

-- --------------------------------------------------------

--
-- Структура таблиці `reader_favorite_genres`
--

CREATE TABLE `reader_favorite_genres` (
  `reader_id` int NOT NULL,
  `genre_id` int NOT NULL,
  `interest_count` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `reader_favorite_genres`
--

INSERT INTO `reader_favorite_genres` (`reader_id`, `genre_id`, `interest_count`) VALUES
(2, 2, 8),
(3, 3, 5);

-- --------------------------------------------------------

--
-- Структура таблиці `reader_history`
--

CREATE TABLE `reader_history` (
  `id` int NOT NULL,
  `reader_id` int NOT NULL,
  `action_type` enum('borrowed','returned','returned_late','interested_book','interested_genre') COLLATE utf8mb3_unicode_ci NOT NULL,
  `book_id` int DEFAULT NULL,
  `genre_id` int DEFAULT NULL,
  `action_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `reader_history`
--

INSERT INTO `reader_history` (`id`, `reader_id`, `action_type`, `book_id`, `genre_id`, `action_date`) VALUES
(1, 1, 'borrowed', 16, NULL, '2025-05-19 01:14:30'),
(2, 1, 'returned_late', 16, NULL, '2025-05-19 01:15:57');

-- --------------------------------------------------------

--
-- Структура таблиці `reserved_books`
--

CREATE TABLE `reserved_books` (
  `id` int NOT NULL,
  `reader_id` int NOT NULL,
  `book_id` int NOT NULL,
  `reserve_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблиці `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb3_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Дамп даних таблиці `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `created_at`) VALUES
(1, 'admin', 'admin123', 'admin@library.ua', '2025-05-18 22:51:42');

--
-- Індекси збережених таблиць
--

--
-- Індекси таблиці `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `library_id` (`library_id`);

--
-- Індекси таблиці `book_genres`
--
ALTER TABLE `book_genres`
  ADD PRIMARY KEY (`book_id`,`genre_id`),
  ADD KEY `genre_id` (`genre_id`);

--
-- Індекси таблиці `borrowed_books`
--
ALTER TABLE `borrowed_books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reader_id` (`reader_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Індекси таблиці `email_notifications`
--
ALTER TABLE `email_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reader_id` (`reader_id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `genre_id` (`genre_id`);

--
-- Індекси таблиці `genres`
--
ALTER TABLE `genres`
  ADD PRIMARY KEY (`id`);

--
-- Індекси таблиці `libraries`
--
ALTER TABLE `libraries`
  ADD PRIMARY KEY (`id`);

--
-- Індекси таблиці `readers`
--
ALTER TABLE `readers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `library_id` (`library_id`);

--
-- Індекси таблиці `reader_favorite_books`
--
ALTER TABLE `reader_favorite_books`
  ADD PRIMARY KEY (`reader_id`,`book_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Індекси таблиці `reader_favorite_genres`
--
ALTER TABLE `reader_favorite_genres`
  ADD PRIMARY KEY (`reader_id`,`genre_id`),
  ADD KEY `genre_id` (`genre_id`);

--
-- Індекси таблиці `reader_history`
--
ALTER TABLE `reader_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reader_id` (`reader_id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `genre_id` (`genre_id`);

--
-- Індекси таблиці `reserved_books`
--
ALTER TABLE `reserved_books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reader_id` (`reader_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Індекси таблиці `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT для збережених таблиць
--

--
-- AUTO_INCREMENT для таблиці `books`
--
ALTER TABLE `books`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT для таблиці `borrowed_books`
--
ALTER TABLE `borrowed_books`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблиці `email_notifications`
--
ALTER TABLE `email_notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблиці `genres`
--
ALTER TABLE `genres`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT для таблиці `libraries`
--
ALTER TABLE `libraries`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблиці `readers`
--
ALTER TABLE `readers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблиці `reader_history`
--
ALTER TABLE `reader_history`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблиці `reserved_books`
--
ALTER TABLE `reserved_books`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблиці `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Обмеження зовнішнього ключа збережених таблиць
--

--
-- Обмеження зовнішнього ключа таблиці `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`library_id`) REFERENCES `libraries` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `book_genres`
--
ALTER TABLE `book_genres`
  ADD CONSTRAINT `book_genres_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `book_genres_ibfk_2` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `borrowed_books`
--
ALTER TABLE `borrowed_books`
  ADD CONSTRAINT `borrowed_books_ibfk_1` FOREIGN KEY (`reader_id`) REFERENCES `readers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `borrowed_books_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `email_notifications`
--
ALTER TABLE `email_notifications`
  ADD CONSTRAINT `email_notifications_ibfk_1` FOREIGN KEY (`reader_id`) REFERENCES `readers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `email_notifications_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `email_notifications_ibfk_3` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`) ON DELETE SET NULL;

--
-- Обмеження зовнішнього ключа таблиці `readers`
--
ALTER TABLE `readers`
  ADD CONSTRAINT `readers_ibfk_1` FOREIGN KEY (`library_id`) REFERENCES `libraries` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `reader_favorite_books`
--
ALTER TABLE `reader_favorite_books`
  ADD CONSTRAINT `reader_favorite_books_ibfk_1` FOREIGN KEY (`reader_id`) REFERENCES `readers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reader_favorite_books_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `reader_favorite_genres`
--
ALTER TABLE `reader_favorite_genres`
  ADD CONSTRAINT `reader_favorite_genres_ibfk_1` FOREIGN KEY (`reader_id`) REFERENCES `readers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reader_favorite_genres_ibfk_2` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `reader_history`
--
ALTER TABLE `reader_history`
  ADD CONSTRAINT `reader_history_ibfk_1` FOREIGN KEY (`reader_id`) REFERENCES `readers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reader_history_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reader_history_ibfk_3` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`) ON DELETE SET NULL;

--
-- Обмеження зовнішнього ключа таблиці `reserved_books`
--
ALTER TABLE `reserved_books`
  ADD CONSTRAINT `reserved_books_ibfk_1` FOREIGN KEY (`reader_id`) REFERENCES `readers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reserved_books_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
