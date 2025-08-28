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

// Проверяем авторизацию
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Получаем ID библиотеки
$library_id = isset($_GET['library_id']) ? (int)$_GET['library_id'] : 0;

// Получаем данные библиотеки
$library = getLibraryById($library_id, $GLOBALS['conn']);

if (!$library) {
    $_SESSION['message'] = "Бібліотеку не знайдено";
    $_SESSION['message_type'] = "error";
    header("Location: index.php");
    exit();
}

$title = $library['name'];
?>

<?php 
// Подключаем шапку
requireSafe(ROOT_PATH . '/includes/header.php'); 
?>

<div class="container">
    <h2><i class="fas fa-book-open"></i> <?= htmlspecialchars($library['name']) ?></h2>

    <div class="library-info">
        <p><strong>Адреса:</strong> <?= htmlspecialchars($library['address']) ?></p>
        <p><strong>Телефон:</strong> <?= htmlspecialchars($library['phone']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($library['email']) ?></p>
    </div>

    <div class="library-links mt-4">
        <a href="readers.php?library_id=<?= $library_id ?>" class="btn btn-primary">
            <i class="fas fa-users"></i> Читачі
        </a>
        <a href="books.php?library_id=<?= $library_id ?>" class="btn btn-primary">
            <i class="fas fa-book"></i> Книги
        </a>
    </div>
</div>

<?php 
// Подключаем подвал
requireSafe(ROOT_PATH . '/includes/footer.php'); 
?>