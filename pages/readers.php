<?php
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

// Обробка пошуку та сортування
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'rating';

$readers = getReadersByLibrary($library_id, $conn, $search, $sort);

$title = "Читачі бібліотеки " . $library['name'];
?>

<?php include '../includes/header.php'; ?>

<h2><i class="fas fa-users"></i> Читачі бібліотеки "<?= htmlspecialchars($library['name']) ?>"</h2>

<div class="actions">
    <a href="reader_profile.php?library_id=<?= $library_id ?>&action=add" class="btn">
        <i class="fas fa-user-plus"></i> Додати читача
    </a>
    
    <form method="GET" class="search-form">
        <input type="hidden" name="library_id" value="<?= $library_id ?>">
        <input type="text" name="search" placeholder="Пошук за ім'ям" value="<?= htmlspecialchars($search) ?>">
        <button type="submit"><i class="fas fa-search"></i></button>
    </form>
    
    <div class="sort-options">
        <span>Сортувати за:</span>
        <a href="?library_id=<?= $library_id ?>&search=<?= urlencode($search) ?>&sort=rating" 
           class="<?= $sort == 'rating' ? 'active' : '' ?>">Рейтинг</a>
        <a href="?library_id=<?= $library_id ?>&search=<?= urlencode($search) ?>&sort=total_books_taken" 
           class="<?= $sort == 'total_books_taken' ? 'active' : '' ?>">Взято книг</a>
        <a href="?library_id=<?= $library_id ?>&search=<?= urlencode($search) ?>&sort=books_returned" 
           class="<?= $sort == 'books_returned' ? 'active' : '' ?>">Повернено</a>
        <a href="?library_id=<?= $library_id ?>&search=<?= urlencode($search) ?>&sort=books_not_returned" 
           class="<?= $sort == 'books_not_returned' ? 'active' : '' ?>">Не повернено</a>
    </div>
</div>

<table class="readers-table">
    <thead>
        <tr>
            <th>Ім'я</th>
            <th>Рейтинг</th>
            <th>Взято книг</th>
            <th>Повернено</th>
            <th>Не повернено</th>
            <th>Повернено з запізненням</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($readers as $reader): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($reader['name']) ?>
                    <?php if ($reader['is_in_top5']): ?>
                        <i class="fas fa-star top5-star" title="Топ-5 читачів"></i>
                    <?php endif; ?>
                </td>
                <td><?= $reader['rating'] ?></td>
                <td><?= $reader['total_books_taken'] ?></td>
                <td><?= $reader['books_returned'] ?></td>
                <td><?= $reader['books_not_returned'] ?></td>
                <td><?= $reader['books_returned_late'] ?></td>
                <td>
                    <a href="reader_profile.php?library_id=<?= $library_id ?>&reader_id=<?= $reader['id'] ?>" 
                       class="btn btn-sm" title="Переглянути профіль">
                        <i class="fas fa-eye"></i>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (empty($readers)): ?>
    <p class="no-results">Читачів не знайдено.</p>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>