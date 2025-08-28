<?php
// Определяем корневой путь проекта
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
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

// Проверка авторизации
if (!isLoggedIn()) {
    header("Location: " . ROOT_PATH . "/login.php");
    exit();
}

$library_id = isset($_GET['library_id']) ? (int)$_GET['library_id'] : 0;
$library = getLibraryById($library_id, $GLOBALS['conn']);

if (!$library) {
    $_SESSION['message'] = "Бібліотеку не знайдено";
    $_SESSION['message_type'] = "error";
    header("Location: " . ROOT_PATH . "/index.php");
    exit();
}

requireSafe(ROOT_PATH . '/includes/header.php');
?>

<div class="container">
    <h2><?= htmlspecialchars($library['name']) ?></h2>
    
    <div class="library-info">
        <p><strong>Адреса:</strong> <?= htmlspecialchars($library['address']) ?></p>
        <p><strong>Телефон:</strong> <?= htmlspecialchars($library['phone']) ?></p>
    </div>

    <div class="library-links mb-4">
        <a href="<?= ROOT_PATH ?>/pages/readers.php?library_id=<?= $library_id ?>" class="btn btn-primary">
            Читачі
        </a>
        <a href="<?= ROOT_PATH ?>/pages/books.php?library_id=<?= $library_id ?>" class="btn btn-primary">
            Книги
        </a>
    </div>

    <!-- Секція для відображення книг -->
    <div class="books-section">
        <h3><i class="fas fa-book"></i> Список книг</h3>
        
        <?php
        // Отримуємо книги для цієї бібліотеки
$books = getBooksByLibrary($library_id, '', '', [], $conn);
        
        if (!empty($books)): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Назва</th>
                            <th>Автор</th>
                            
                         
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                        <tr>
                            <td><?= htmlspecialchars($book['title']) ?></td>
                            <td><?= htmlspecialchars($book['author']) ?></td>
                         
                        
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">Книги в цій бібліотеці відсутні</div>
        <?php endif; ?>
    </div>
</div>

<?php
requireSafe(ROOT_PATH . '/includes/footer.php');
?>