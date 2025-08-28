<?php
// Определяем корневой путь проекта
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__)); // Убрали '/library' из определения
}

// Функция для безопасного подключения файлов
function requireSafe($filePath) {
    if (!file_exists($filePath)) {
        die("Помилка: Не вдалося знайти файл " . basename($filePath) . 
            " за шляхом: " . $filePath . 
            "<br>Перевірте правильність шляху та наявність файлу");
    }
    require_once $filePath;
}

// Подключаем необходимые файлы
requireSafe(ROOT_PATH . '/includes/config.php');
requireSafe(ROOT_PATH . '/includes/auth.php');
requireSafe(ROOT_PATH . '/includes/functions.php');


if (!isLoggedIn()) {
    header("Location: ../../login.php");
    exit();
}

$library_id = isset($_GET['library_id']) ? (int)$_GET['library_id'] : 0;
$library = getLibraryById($library_id, $conn);

if (!$library) {
    $_SESSION['message'] = "Бібліотеку не знайдено";
    $_SESSION['message_type'] = "error";
    header("Location: ../main.php");
    exit();
}

$action = isset($_GET['action']) ? $_GET['action'] : 'view';
$reader_id = isset($_GET['reader_id']) ? (int)$_GET['reader_id'] : 0;
$reader = $reader_id ? getReaderById($reader_id, $conn) : null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
     $name = isset($_POST['name']) ? sanitizeInput($_POST['name']) : '';
    $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitizeInput($_POST['phone']) : '';
    
    // Отладочная информация
    error_log("Form data:");
    error_log("Name: $name");
    error_log("Email: $email");
    error_log("Phone: $phone");
    
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Ім'я читача обов'язкове";
    } elseif (!validateName($name)) {
        $errors[] = "Ім'я містить недопустимі символи";
    }
    
    if (empty($email)) {
        $errors[] = "Email обов'язковий";
    } elseif (!validateEmail($email)) {
        $errors[] = "Невірний формат email";
    }
    
    if (empty($phone)) {
        $errors[] = "Телефон обов'язковий";
    }  
    
     
    if (empty($errors)) {
        $data = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'library_id' => $library_id
        ];
        
        if ($action == 'add') {
            if (addReader($data, $conn)) {
                $_SESSION['message'] = "Читача успішно додано";
                $_SESSION['message_type'] = "success";
                header("Location: readers.php?library_id=$library_id");
                exit();
            } else {
                $errors[] = "Помилка при додаванні читача: " . $conn->error;
                error_log("Database error: " . $conn->error);
            }
        }
    }
}
// Обробка додавання дії читача
if (isset($_POST['add_action'])) {
    $action_type = sanitizeInput($_POST['action_type']);
    $book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : null;
    $genre_id = isset($_POST['genre_id']) ? (int)$_POST['genre_id'] : null;
    
    if (addReaderHistory($reader_id, $action_type, $conn, $book_id, $genre_id)) {
        // Оновлюємо статистику читача
        updateReaderStats($reader_id, $conn);
        
        // Оновлюємо улюблені книги/жанри
        if ($action_type == 'interested_book' || $action_type == 'borrowed') {
            updateFavoriteBooks($reader_id, $conn);
        }
        if ($action_type == 'interested_genre' || $action_type == 'borrowed') {
            updateFavoriteGenres($reader_id, $conn);
        }
        
        // Оновлюємо статистику книги, якщо це пов'язано з книгою
        if ($book_id && ($action_type == 'borrowed' || $action_type == 'returned' || $action_type == 'returned_late')) {
            $field = $action_type == 'borrowed' ? 'times_borrowed' : 'times_reserved';
            $conn->query("UPDATE books SET $field = $field + 1 WHERE id = $book_id");
        }
        
        $_SESSION['message'] = "Дію успішно додано";
        $_SESSION['message_type'] = "success";
        header("Location: reader_profile.php?library_id=$library_id&reader_id=$reader_id");
        exit();
    } else {
        $errors[] = "Помилка при додаванні дії";
    }
}

// Отримання історії читача
$history = getReaderHistory($reader_id, 20);


// Отримання улюблених книг/жанрів
$favorite_books = [];
$favorite_genres = [];
if ($reader) {
    $sql = "SELECT b.id, b.title, rfb.interest_count 
            FROM reader_favorite_books rfb 
            JOIN books b ON rfb.book_id = b.id 
            WHERE rfb.reader_id = $reader_id 
            ORDER BY rfb.interest_count DESC";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $favorite_books[] = $row;
    }
    
    $sql = "SELECT g.id, g.name, rfg.interest_count 
            FROM reader_favorite_genres rfg 
            JOIN genres g ON rfg.genre_id = g.id 
            WHERE rfg.reader_id = $reader_id 
            ORDER BY rfg.interest_count DESC 
            LIMIT 3";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $favorite_genres[] = $row;
    }
}

// Отримання поточних взятих/заброньованих книг
$current_borrowed = [];
$current_reserved = [];
if ($reader) {
    $sql = "SELECT b.id, b.title 
            FROM borrowed_books bb 
            JOIN books b ON bb.book_id = b.id 
            WHERE bb.reader_id = $reader_id AND bb.return_date IS NULL";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $current_borrowed[] = $row;
    }
    
    $sql = "SELECT b.id, b.title 
            FROM reserved_books rb 
            JOIN books b ON rb.book_id = b.id 
            WHERE rb.reader_id = $reader_id";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $current_reserved[] = $row;
    }
}

$title = $action == 'add' ? "Додати читача" : "Профіль читача";
if ($reader) {
    $title = htmlspecialchars($reader['name']);
}
?>

<?php include '../includes/header.php'; ?>

<?php if ($action == 'add'): ?>
    <h2><i class="fas fa-user-plus"></i> Додати нового читача</h2>
    
    <?php if (!empty($errors)): ?>
        <div class="alert error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= $error ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="name"><i class="fas fa-user"></i> Ім'я:</label>
            <input type="text" id="name" name="name" required>
        </div>
        
        <div class="form-group">
            <label for="email"><i class="fas fa-envelope"></i> Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        
<div class="form-group">
    <label for="phone"><i class="fas fa-phone"></i> Телефон:</label>
    <input type="tel" id="phone" name="phone" required 
           pattern="^(\+380\d{9}|0\d{9})$"
           title="Введіть номер у форматі +380XXXXXXXXX або 0XXXXXXXXX (12 або 10 цифр)" 
           placeholder="+380XXXXXXXXX або 0XXXXXXXXX">
    <small>Приймаються формати: +380XXXXXXXXX (12 цифр) або 0XXXXXXXXX (10 цифр)</small>
</div>
        
        <div class="form-group">
            <label for="photo"><i class="fas fa-camera"></i> Фото (необов'язково):</label>
            <input type="file" id="photo" name="photo" accept="image/*">
        </div>
        
        <button type="submit" class="btn"><i class="fas fa-save"></i> Зберегти</button>
        <a href="readers.php?library_id=<?= $library_id ?>" class="btn cancel"><i class="fas fa-times"></i> Скасувати</a>
    </form>

<?php elseif ($reader): ?>
    <div class="reader-profile-header">
        <div class="reader-photo">
            <?php if (!empty($reader['photo_path'])): ?>
                <img src="<?= htmlspecialchars($reader['photo_path']) ?>" alt="Фото читача">
            <?php else: ?>
                <div class="no-photo"><i class="fas fa-user"></i></div>
            <?php endif; ?>
        </div>
        
        <div class="reader-info">
            <h2>
                <?= htmlspecialchars($reader['name']) ?>
                <?php if ($reader['is_in_top5']): ?>
                    <i class="fas fa-star top5-star" title="Топ-5 читачів"></i>
                <?php endif; ?>
            </h2>
            
            <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($reader['email']) ?></p>
            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($reader['phone']) ?></p>
            <p><i class="fas fa-chart-line"></i> Рейтинг: <?= $reader['rating'] ?></p>
        </div>
    </div>
    
    <div class="reader-stats">
        <div class="stat-item">
            <h3><i class="fas fa-book"></i> Всього взято книг</h3>
            <p><?= $reader['total_books_taken'] ?></p>
        </div>
        
        <div class="stat-item">
            <h3><i class="fas fa-check-circle"></i> Повернено книг</h3>
            <p><?= $reader['books_returned'] ?></p>
        </div>
        
        <div class="stat-item">
            <h3><i class="fas fa-exclamation-circle"></i> Не повернено книг</h3>
            <p><?= $reader['books_not_returned'] ?></p>
        </div>
        
        <div class="stat-item">
            <h3><i class="fas fa-clock"></i> Повернено з запізненням</h3>
            <p><?= $reader['books_returned_late'] ?></p>
        </div>
    </div>
    
    <div class="reader-details">
        <div class="detail-section">
            <h3><i class="fas fa-heart"></i> Улюблене</h3>
            
            <div class="favorite-item">
                <h4>Улюблена книга:</h4>
                <?php if (!empty($favorite_books)): ?>
                    <p><?= htmlspecialchars($favorite_books[0]['title']) ?> 
                    (цікавився <?= $favorite_books[0]['interest_count'] ?> разів)</p>
                <?php else: ?>
                    <p>Немає даних</p>
                <?php endif; ?>
            </div>
            
            <div class="favorite-item">
                <h4>Улюблені жанри:</h4>
                <?php if (!empty($favorite_genres)): ?>
                    <ol>
                        <?php foreach ($favorite_genres as $genre): ?>
                            <li><?= htmlspecialchars($genre['name']) ?> 
                            (цікавився <?= $genre['interest_count'] ?> разів)</li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <p>Немає даних</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="detail-section">
            <h3><i class="fas fa-bookmark"></i> Поточні книги</h3>
            
            <div class="current-item">
                <h4>Взяті книги:</h4>
                <?php if (!empty($current_borrowed)): ?>
                    <ul>
                        <?php foreach ($current_borrowed as $book): ?>
                            <li>
                                <?= htmlspecialchars($book['title']) ?>
                                <a href="../book_profile.php?book_id=<?= $book['id'] ?>" 
                                   class="btn btn-sm" title="Переглянути книгу">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Немає взятих книг</p>
                <?php endif; ?>
            </div>
            
            <div class="current-item">
                <h4>Заброньовані книги:</h4>
                <?php if (!empty($current_reserved)): ?>
                    <ul>
                        <?php foreach ($current_reserved as $book): ?>
                            <li>
                                <?= htmlspecialchars($book['title']) ?>
                                <a href="../book_profile.php?book_id=<?= $book['id'] ?>" 
                                   class="btn btn-sm" title="Переглянути книгу">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Немає заброньованих книг</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="reader-history">
        <h3><i class="fas fa-history"></i> Історія дій (останні 20)</h3>
        
        <form method="POST" class="add-action-form">
            <input type="hidden" name="add_action" value="1">
            
            <div class="form-group">
                <label for="action_type"><i class="fas fa-tasks"></i> Тип дії:</label>
                <select id="action_type" name="action_type" required>
                    <option value="">-- Оберіть тип дії --</option>
                    <option value="borrowed">Взяв книгу</option>
                    <option value="returned">Повернув книгу</option>
                    <option value="returned_late">Повернув книгу з запізненням</option>
                    <option value="interested_book">Цікавився книгою</option>
                    <option value="interested_genre">Цікавився жанром</option>
                </select>
            </div>
            
            <div class="form-group book-field" style="display: none;">
                <label for="book_id"><i class="fas fa-book"></i> Книга:</label>
                <select id="book_id" name="book_id">
                    <option value="">-- Оберіть книгу --</option>
                    <?php
                    $sql = "SELECT id, title FROM books WHERE library_id = $library_id ORDER BY title";
                    $result = $conn->query($sql);
                    while ($book = $result->fetch_assoc()): 
                    ?>
                        <option value="<?= $book['id'] ?>"><?= htmlspecialchars($book['title']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group genre-field" style="display: none;">
                <label for="genre_id"><i class="fas fa-tags"></i> Жанр:</label>
                <select id="genre_id" name="genre_id">
                    <option value="">-- Оберіть жанр --</option>
                    <?php
                    $sql = "SELECT id, name FROM genres ORDER BY name";
                    $result = $conn->query($sql);
                    while ($genre = $result->fetch_assoc()): 
                    ?>
                        <option value="<?= $genre['id'] ?>"><?= htmlspecialchars($genre['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <button type="submit" class="btn"><i class="fas fa-plus"></i> Додати дію</button>
        </form>
        
        <?php if (!empty($history)): ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Дія</th>
                        <th>Об'єкт</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $item): ?>
                        <tr>
                            <td><?= date('d.m.Y H:i', strtotime($item['action_date'])) ?></td>
                            <td>
                                <?php 
                                $actions = [
                                    'borrowed' => 'Взяв книгу',
                                    'returned' => 'Повернув книгу',
                                    'returned_late' => 'Повернув книгу з запізненням',
                                    'interested_book' => 'Цікавився книгою',
                                    'interested_genre' => 'Цікавився жанром'
                                ];
                                echo $actions[$item['action_type']];
                                ?>
                            </td>
                            <td>
                                <?php 
                                if ($item['book_id']) {
                                    echo htmlspecialchars($item['book_title']);
                                } elseif ($item['genre_id']) {
                                    echo htmlspecialchars($item['genre_name']);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-results">Історія дій порожня.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="alert error">Читача не знайдено</div>
    <a href="readers.php?library_id=<?= $library_id ?>" class="btn"><i class="fas fa-arrow-left"></i> Назад до списку</a>
<?php endif; ?>

<script>
// Показуємо/ховаємо поля в залежності від типу дії
document.getElementById('action_type').addEventListener('change', function() {
    const actionType = this.value;
    const bookField = document.querySelector('.book-field');
    const genreField = document.querySelector('.genre-field');
    
    bookField.style.display = 'none';
    genreField.style.display = 'none';
    
    if (actionType === 'interested_genre') {
        genreField.style.display = 'block';
    } else if (actionType !== '') {
        bookField.style.display = 'block';
    }
});
</script>

<?php include '../includes/footer.php'; ?>