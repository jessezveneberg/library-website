<?php
// Визначаємо кореневий шлях проекту
// В начале functions.php и index.php
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__) . '/library');
}

// Підключаємо конфіг
require_once ROOT_PATH . '/includes/config.php';

// Підключаємо додаткові файли
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/functions.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Перевіряємо та відправляємо сповіщення
checkAndSendPopularBookNotifications();
checkAndSendNewGenreBooksNotifications();

$title = "Головна сторінка";
?>

<?php include ROOT_PATH . '/includes/header.php'; ?>

<h2><i class="fas fa-home"></i> Ласкаво просимо, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>

<div class="dashboard">
    <div class="dashboard-item">
        <h3><i class="fas fa-book"></i> Бібліотеки</h3>
        <ul>
            <?php 
            $libraries = getAllLibraries();
            foreach ($libraries as $library): 
            ?>
                <li>
                    <a href="pages/main.php?library_id=<?= $library['id'] ?>">
                        <?= htmlspecialchars($library['name']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    
    <div class="dashboard-item">
        <h3><i class="fas fa-chart-line"></i> Статистика</h3>
        <p>Кількість бібліотек: <?= count($libraries) ?></p>
        
        <?php
        $sql = "SELECT COUNT(*) as total_readers FROM readers";
        $result = $conn->query($sql);
        $total_readers = $result->fetch_assoc()['total_readers'];
        ?>
        <p>Загальна кількість читачів: <?= $total_readers ?></p>
        
        <?php
        $sql = "SELECT COUNT(*) as total_books FROM books";
        $result = $conn->query($sql);
        $total_books = $result->fetch_assoc()['total_books'];
        ?>
        <p>Загальна кількість книг: <?= $total_books ?></p>
    </div>
    
    <div class="dashboard-item">
        <h3><i class="fas fa-trophy"></i> Топ-5 читачів</h3>
        <ol>
            <?php
            $sql = "SELECT id, name, rating FROM readers ORDER BY rating DESC LIMIT 5";
            $result = $conn->query($sql);
            
            while ($reader = $result->fetch_assoc()):
            ?>
                <li>
                    <?= htmlspecialchars($reader['name']) ?> 
                    <span class="rating">(Рейтинг: <?= $reader['rating'] ?>)</span>
                    <?php if ($reader['rating'] >= 50): ?>
                        <i class="fas fa-star top5-star"></i>
                    <?php endif; ?>
                </li>
            <?php endwhile; ?>
        </ol>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>