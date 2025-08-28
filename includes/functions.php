<?php
// Визначаємо кореневий шлях проекту
// В начале functions.php и index.php
// В начале functions.php и index.php
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__) . '/library');
}
// Підключаємо конфігураційний файл
require_once ROOT_PATH . '/includes/config.php';

/**
 * Функції для роботи з бібліотеками
 */

function getAllLibraries() {
    global $conn;
    $sql = "SELECT * FROM libraries ORDER BY name";
    $result = $conn->query($sql);
    
    if (!$result) {
        error_log("Помилка запиту: " . $conn->error);
        return [];
    }
    
    $libraries = [];
    while ($row = $result->fetch_assoc()) {
        $libraries[] = $row;
    }
    return $libraries;
}

function getLibraryById($id) {
    global $conn;
    $id = (int)$id;
    $stmt = $conn->prepare("SELECT * FROM libraries WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Функції для роботи з читачами
 */
function getReadersByLibrary($library_id, $search = '', $sort = 'rating') {
    global $conn;
    
    // Валідація вхідних даних
    $library_id = (int)$library_id;
    $search = is_string($search) ? $conn->real_escape_string($search) : '';
    
    // Білий список допустимих полів для сортування
    $allowed_sorts = [
        'rating' => 'rating',
        'total_books_taken' => 'total_books_taken',
        'books_returned' => 'books_returned',
        'books_not_returned' => 'books_not_returned',
        'books_returned_late' => 'books_returned_late'
    ];
    
    // Визначаємо поле для сортування
    $sort_field = $allowed_sorts[$sort] ?? 'rating';
    
    // Формуємо базовий запит
    $sql = "SELECT * FROM readers WHERE library_id = $library_id";
    
    // Додаємо умову пошуку (тільки якщо search - рядок і не порожній)
    if (is_string($search) && $search !== '') {
        $sql .= " AND name LIKE '%" . $conn->real_escape_string($search) . "%'";
    }
    
    // Додаємо сортування
    $sql .= " ORDER BY $sort_field DESC";
    
    // Виконуємо запит
    $result = $conn->query($sql);
    
    if (!$result) {
        error_log("Помилка запиту: " . $conn->error);
        return [];
    }
    
    $readers = [];
    while ($row = $result->fetch_assoc()) {
        $readers[] = $row;
    }
    
    return $readers;
}
function getReaderById($id) {
    global $conn;
    $id = (int)$id;
    
    try {
        $stmt = $conn->prepare("SELECT * FROM readers WHERE id = ? LIMIT 1");
        if (!$stmt) {
            throw new Exception("Помилка підготовки запиту: " . $conn->error);
        }
        
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Помилка виконання запиту: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    } catch (Exception $e) {
        error_log($e->getMessage());
        return null;
    } finally {
        if (isset($stmt)) {
            $stmt->close();
        }
    }
}

function addReader($data, $conn) {
    // Создаем отдельные переменные
    $library_id = (int)$data['library_id'];
    $name = $data['name'];
    $email = $data['email'];
    $phone = $data['phone'];
    
    $stmt = $conn->prepare("INSERT INTO readers (library_id, name, email, phone) VALUES (?, ?, ?, ?)");
    
    if (!$stmt) {
        error_log("Ошибка подготовки запроса: " . $conn->error);
        return false;
    }
    
    // Привязываем переменные, а не элементы массива
    $stmt->bind_param("isss", $library_id, $name, $email, $phone);
    
    $result = $stmt->execute();
    
    if (!$result) {
        error_log("Ошибка выполнения запроса: " . $stmt->error);
    }
    
    $stmt->close();
    return $result;
}
/**
 * Функції для роботи з книгами
 */
function getBooksByLibrary($library_id, $search = '', $author = '', $genres = [], $conn = null) {
    // Используем глобальное соединение, если не передано явно
    global $conn;
    if ($conn === null) {
        $conn = $GLOBALS['conn'];
    }

    // Проверка соединения с БД
    if (!($conn instanceof mysqli)) {
        error_log("Ошибка: Неверное соединение с базой данных");
        return [];
    }

    // Валидация параметров
    $library_id = (int)$library_id;
    $search = is_string($search) ? trim($search) : '';
    $author = is_string($author) ? trim($author) : '';
    $genres = is_array($genres) ? array_filter($genres, 'is_numeric') : [];

    // Основной запрос с учетом структуры вашей таблицы
    $sql = "SELECT 
                b.id,
                b.library_id,
                b.title,
                b.author,
                b.description,
                b.image_path,
                b.times_borrowed,
                b.times_reserved,
                (SELECT COUNT(*) FROM borrowed_books WHERE book_id = b.id AND return_date IS NULL) AS borrowed_count,
                (b.times_borrowed + b.times_reserved) AS popularity,
                (b.times_borrowed - (SELECT COUNT(*) FROM borrowed_books WHERE book_id = b.id AND return_date IS NULL)) AS available_copies
            FROM books b
            WHERE b.library_id = ?";
    
    $params = [$library_id];
    $types = "i";
    
    // Добавляем условия поиска
    if (!empty($search)) {
        $sql .= " AND (b.title LIKE ? OR b.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= "ss";
    }
    
    if (!empty($author)) {
        $sql .= " AND b.author LIKE ?";
        $params[] = "%$author%";
        $types .= "s";
    }
    
    // Сортировка по популярности (можно изменить на нужную вам)
    $sql .= " ORDER BY popularity DESC, title ASC";
    
    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Ошибка подготовки запроса: " . $conn->error);
        }
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            throw new Exception("Ошибка выполнения запроса: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $books = [];
        
        while ($row = $result->fetch_assoc()) {
            // Добавляем удобные флаги
            $row['is_available'] = ($row['available_copies'] > 0);
            $row['image_url'] = !empty($row['image_path']) ? $row['image_path'] : 'images/default_book.jpg';
            $books[] = $row;
        }
        
        return $books;
        
    } catch (Exception $e) {
        error_log($e->getMessage());
        return [];
    }
}
function getBookById($id) {
    global $conn;
    $id = (int)$id;
    $sql = "SELECT b.*, GROUP_CONCAT(g.name SEPARATOR ', ') AS genres 
            FROM books b 
            LEFT JOIN book_genres bg ON b.id = bg.book_id 
            LEFT JOIN genres g ON bg.genre_id = g.id 
            WHERE b.id = ? 
            GROUP BY b.id";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function addBook($data) {
    global $conn;
    
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $image_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $target_path = UPLOAD_PATH . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            $image_path = $target_path;
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO books (library_id, title, author, description, image_path) 
                          VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "issss",
        (int)$data['library_id'],
        $data['title'],
        $data['author'],
        $data['description'],
        $image_path
    );
    
    if ($stmt->execute()) {
        $book_id = $conn->insert_id;
        
        if (!empty($data['genres'])) {
            $genre_stmt = $conn->prepare("INSERT INTO book_genres (book_id, genre_id) VALUES (?, ?)");
            foreach ($data['genres'] as $genre_id) {
                $genre_stmt->bind_param("ii", $book_id, (int)$genre_id);
                $genre_stmt->execute();
            }
        }
        
        return $book_id;
    }
    
    return false;
}

/**
 * Функції для роботи з жанрами
 */

function getAllGenres() {
    global $conn;
    $sql = "SELECT * FROM genres ORDER BY name";
    $result = $conn->query($sql);
    
    if (!$result) {
        error_log("Помилка запиту: " . $conn->error);
        return [];
    }
    
    $genres = [];
    while ($row = $result->fetch_assoc()) {
        $genres[] = $row;
    }
    return $genres;
}

/**
 * Функції для роботи з історією читача
 */

function getReaderHistory($reader_id, $limit = 20) {
    global $conn;
    
    // Приводим параметры к целочисленному типу
    $reader_id = (int)$reader_id;
    $limit = (int)$limit;
    
    $sql = "SELECT h.*, b.title AS book_title, g.name AS genre_name 
            FROM reader_history h 
            LEFT JOIN books b ON h.book_id = b.id 
            LEFT JOIN genres g ON h.genre_id = g.id 
            WHERE h.reader_id = ? 
            ORDER BY h.action_date DESC 
            LIMIT ?";
    
    // Подготавливаем запрос
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Ошибка подготовки запроса: " . $conn->error);
        return [];
    }
    
    // Привязываем параметры
    $bind_result = $stmt->bind_param("ii", $reader_id, $limit);
    if (!$bind_result) {
        error_log("Ошибка привязки параметров: " . $stmt->error);
        return [];
    }
    
    // Выполняем запрос
    $execute_result = $stmt->execute();
    if (!$execute_result) {
        error_log("Ошибка выполнения запроса: " . $stmt->error);
        return [];
    }
    
    // Получаем результат
    $result = $stmt->get_result();
    $history = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
    }
    
    $stmt->close();
    return $history;
}

function addReaderHistory($reader_id, $action_type, $conn, $book_id = null, $genre_id = null) {
    // Приведение типов параметров
    $reader_id = (int)$reader_id;
    $action_type = $conn->real_escape_string($action_type);
    $book_id = $book_id ? (int)$book_id : null;
    $genre_id = $genre_id ? (int)$genre_id : null;
    
    // Подготовка SQL-запроса
    $sql = "INSERT INTO reader_history (reader_id, action_type, book_id, genre_id) VALUES (?, ?, ?, ?)";
    
    // Подготовка выражения
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Ошибка подготовки запроса: " . $conn->error);
        return false;
    }
    
    // Привязка параметров и выполнение
    $stmt->bind_param("isii", $reader_id, $action_type, $book_id, $genre_id);
    $result = $stmt->execute();
    
    // Обработка ошибок
    if (!$result) {
        error_log("Ошибка выполнения запроса: " . $stmt->error);
    }
    
    // Закрытие выражения
    $stmt->close();
    return $result;
}

/**
 * Функції для оновлення статистики
 */

function updateReaderStats($reader_id) {
    global $conn;
    $reader_id = (int)$reader_id;
    
    // Оновлення основних показників
    $sql = "UPDATE readers 
            SET 
                total_books_taken = (SELECT COUNT(*) FROM borrowed_books WHERE reader_id = ?),
                books_returned = (SELECT COUNT(*) FROM borrowed_books WHERE reader_id = ? AND return_date IS NOT NULL),
                books_not_returned = (SELECT COUNT(*) FROM borrowed_books WHERE reader_id = ? AND return_date IS NULL),
                books_returned_late = (SELECT COUNT(*) FROM borrowed_books WHERE reader_id = ? AND returned_late = TRUE)
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiii", $reader_id, $reader_id, $reader_id, $reader_id, $reader_id);
    $stmt->execute();
    
    // Оновлення рейтингу
    $sql = "UPDATE readers 
            SET rating = 
                (total_books_taken * 5) + 
                (books_returned * 3) - 
                (books_not_returned * 10) - 
                (books_returned_late * 2)
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $reader_id);
    $stmt->execute();
    
    checkTop5Readers($reader_id);
}

function checkTop5Readers($reader_id) {
    global $conn;
    $reader_id = (int)$reader_id;
    
    // Отримуємо поточний статус
    $stmt = $conn->prepare("SELECT is_in_top5 FROM readers WHERE id = ?");
    $stmt->bind_param("i", $reader_id);
    $stmt->execute();
    $current_status = $stmt->get_result()->fetch_assoc()['is_in_top5'];
    
    // Отримуємо топ-5 читачів
    $result = $conn->query("SELECT id FROM readers ORDER BY rating DESC LIMIT 5");
    $top5_ids = [];
    while ($row = $result->fetch_assoc()) {
        $top5_ids[] = $row['id'];
    }
    
    $new_status = in_array($reader_id, $top5_ids);
    
    // Якщо статус змінився
    if ($current_status != $new_status) {
        $stmt = $conn->prepare("UPDATE readers SET is_in_top5 = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_status, $reader_id);
        $stmt->execute();
        
        if ($new_status) {
            sendTop5Notification($reader_id);
        }
    }
}

/**
 * Функції для роботи з улюбленими книгами/жанрами
 */

function updateFavoriteBooks($reader_id) {
    global $conn;
    $reader_id = (int)$reader_id;
    
    $sql = "SELECT book_id, COUNT(*) as count 
            FROM reader_history 
            WHERE reader_id = ? AND (action_type = 'borrowed' OR action_type = 'interested_book') 
            GROUP BY book_id 
            ORDER BY count DESC 
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $reader_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $fav_book = $result->fetch_assoc();
        
        $conn->query("DELETE FROM reader_favorite_books WHERE reader_id = $reader_id");
        
        $stmt = $conn->prepare("INSERT INTO reader_favorite_books (reader_id, book_id, interest_count) 
                              VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $reader_id, $fav_book['book_id'], $fav_book['count']);
        $stmt->execute();
    }
}

function updateFavoriteGenres($reader_id) {
    global $conn;
    $reader_id = (int)$reader_id;
    
    $sql = "SELECT g.id AS genre_id, g.name, COUNT(*) as count 
            FROM (
                SELECT bg.genre_id 
                FROM reader_history rh 
                JOIN book_genres bg ON rh.book_id = bg.book_id 
                WHERE rh.reader_id = ? AND (rh.action_type = 'borrowed' OR rh.action_type = 'interested_book')
                
                UNION ALL
                
                SELECT genre_id 
                FROM reader_history 
                WHERE reader_id = ? AND action_type = 'interested_genre'
            ) AS combined 
            JOIN genres g ON combined.genre_id = g.id 
            GROUP BY g.id, g.name 
            ORDER BY count DESC 
            LIMIT 3";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $reader_id, $reader_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $conn->query("DELETE FROM reader_favorite_genres WHERE reader_id = $reader_id");
    
    $insert_stmt = $conn->prepare("INSERT INTO reader_favorite_genres (reader_id, genre_id, interest_count) 
                                 VALUES (?, ?, ?)");
    while ($row = $result->fetch_assoc()) {
        $insert_stmt->bind_param("iii", $reader_id, $row['genre_id'], $row['count']);
        $insert_stmt->execute();
    }
}

/**
 * Функції для розсилки сповіщень
 */

function sendTop5Notification($reader_id) {
    global $conn;
    
    $reader = getReaderById($reader_id);
    if ($reader && !empty($reader['email'])) {
        // Логуємо сповіщення в базу
        $stmt = $conn->prepare("INSERT INTO email_notifications (reader_id, notification_type) 
                              VALUES (?, 'top5_reader')");
        $stmt->bind_param("i", $reader_id);
        $stmt->execute();
        
        // Тут має бути реальний код відправки email
        // mail($reader['email'], $subject, $message);
    }
}

function checkAndSendPopularBookNotifications() {
    global $conn;
    
    $result = $conn->query("SELECT b.id AS book_id, b.title 
                           FROM books b 
                           ORDER BY (b.times_borrowed + b.times_reserved) DESC 
                           LIMIT 1");
    
    if ($result->num_rows > 0) {
        $popular_book = $result->fetch_assoc();
        $book_id = $popular_book['book_id'];
        
        $stmt = $conn->prepare("SELECT COUNT(*) AS already_sent 
                               FROM email_notifications 
                               WHERE notification_type = 'popular_book' AND book_id = ?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $already_sent = $stmt->get_result()->fetch_assoc()['already_sent'] > 0;
        
        if (!$already_sent) {
            $stmt = $conn->prepare("SELECT DISTINCT r.id, r.name, r.email 
                                  FROM readers r 
                                  JOIN reader_favorite_genres rfg ON r.id = rfg.reader_id 
                                  JOIN book_genres bg ON rfg.genre_id = bg.genre_id 
                                  WHERE bg.book_id = ?");
            $stmt->bind_param("i", $book_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($reader = $result->fetch_assoc()) {
                $insert_stmt = $conn->prepare("INSERT INTO email_notifications (reader_id, notification_type, book_id) 
                                             VALUES (?, 'popular_book', ?)");
                $insert_stmt->bind_param("ii", $reader['id'], $book_id);
                $insert_stmt->execute();
                
                // Тут має бути реальний код відправки email
                // mail($reader['email'], $subject, $message);
            }
        }
    }
}

function checkAndSendNewGenreBooksNotifications() {
    global $conn;
    
    $sql = "SELECT b.id AS book_id, b.title, bg.genre_id, g.name AS genre_name 
            FROM books b 
            JOIN book_genres bg ON b.id = bg.book_id 
            JOIN genres g ON bg.genre_id = g.id 
            WHERE b.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    
    $result = $conn->query($sql);
    if (!$result) {
        error_log("Помилка SQL запиту: " . $conn->error);
        return;
    }
    
    $new_books_by_genre = [];
    while ($row = $result->fetch_assoc()) {
        $genre_id = $row['genre_id'];
        if (!isset($new_books_by_genre[$genre_id])) {
            $new_books_by_genre[$genre_id] = [
                'genre_name' => $row['genre_name'],
                'books' => []
            ];
        }
        $new_books_by_genre[$genre_id]['books'][] = $row['title'];
    }
    
    foreach ($new_books_by_genre as $genre_id => $genre_data) {
        $stmt = $conn->prepare("SELECT r.id, r.name, r.email 
                               FROM readers r 
                               JOIN reader_favorite_genres rfg ON r.id = rfg.reader_id 
                               WHERE rfg.genre_id = ?");
        $stmt->bind_param("i", $genre_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($reader = $result->fetch_assoc()) {
            $insert_stmt = $conn->prepare("INSERT INTO email_notifications (reader_id, notification_type, genre_id) 
                                         VALUES (?, 'new_genre_books', ?)");
            $insert_stmt->bind_param("ii", $reader['id'], $genre_id);
            $insert_stmt->execute();
            
            // Тут має бути реальний код відправки email
            // mail($reader['email'], $subject, $message);
        }
    }
}
?>