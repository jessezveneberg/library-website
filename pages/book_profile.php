<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

$action = isset($_GET['action']) ? $_GET['action'] : 'view';
$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;
$library_id = isset($_GET['library_id']) ? (int)$_GET['library_id'] : 0;
$library = $library_id ? getLibraryById($library_id, $conn) : null;

$book = $book_id ? getBookById($book_id, $conn) : null;
if ($book_id && !$book) {
    $_SESSION['message'] = "Книгу не знайдено";
    $_SESSION['message_type'] = "error";
    header("Location: ../index.php");
    exit();
}

// Обробка форми додавання/редагування книги
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitizeInput($_POST['title']);
    $author = sanitizeInput($_POST['author']);
    $description = sanitizeInput($_POST['description']);
    $genres = isset($_POST['genres']) ? $_POST['genres'] : [];
    
    $errors = [];
    
    if (empty($title)) {
        $errors[] = "Назва книги обов'язкова";
    }
    
    if (empty($author)) {
        $errors[] = "Автор книги обов'язковий";
    }
    
    if (empty($errors)) {
        $data = [
            'title' => $title,
            'author' => $author,
            'description' => $description,
            'library_id' => $library_id,
            'genres' => $genres
        ];
        
        if ($action == 'add') {
            if ($book_id = addBook($data, $conn)) {
                $_SESSION['message'] = "Книгу успішно додано";
                $_SESSION['message_type'] = "success";
                header("Location: libraries/books.php?library_id=$library_id");
                exit();
            } else {
                $errors[] = "Помилка при додаванні книги";
            }
        } elseif ($action == 'edit' && $book) {
            // Код для редагування книги (якщо потрібно)
        }
    }
}

$title = $action == 'add' ? "Додати книгу" : "Профіль книги";
if ($book) {
    $title = htmlspecialchars($book['title']);
}
?>

<?php include '../includes/header.php'; ?>

<?php if ($action == 'add' && $library): ?>
    <h2><i class="fas fa-plus"></i> Додати нову книгу до бібліотеки "<?= htmlspecialchars($library['name']) ?>"</h2>
    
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
            <label for="title"><i class="fas fa-heading"></i> Назва:</label>
            <input type="text" id="title" name="title" required>
        </div>
        
        <div class="form-group">
            <label for="author"><i class="fas fa-user"></i> Автор:</label>
            <input type="text" id="author" name="author" required>
        </div>
        
        <div class="form-group">
            <label for="description"><i class="fas fa-align-left"></i> Опис:</label>
            <textarea id="description" name="description" rows="5"></textarea>
        </div>
        
        <div class="form-group">
            <label for="genres"><i class="fas fa-tags"></i> Жанри:</label>
            <select id="genres" name="genres[]" multiple class="genre-select">
                <?php
                $all_genres = getAllGenres($conn);
                foreach ($all_genres as $genre): 
                ?>
                    <option value="<?= $genre['id'] ?>"><?= htmlspecialchars($genre['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="image"><i class="fas fa-image"></i> Обкладинка (необов'язково):</label>
            <input type="file" id="image" name="image" accept="image/*">
        </div>
        
        <button type="submit" class="btn"><i class="fas fa-save"></i> Зберегти</button>
        <a href="libraries/books.php?library_id=<?= $library_id ?>" class="btn cancel"><i class="fas fa-times"></i> Скасувати</a>
    </form>

<?php elseif ($book): ?>
    <div class="book-profile-header">
        <div class="book-cover">
            <?php if (!empty($book['image_path'])): ?>
                <img src="<?= htmlspecialchars($book['image_path']) ?>" alt="Обкладинка книги">
            <?php else: ?>
                <div class="no-cover"><i class="fas fa-book"></i></div>
            <?php endif; ?>
        </div>
        
        <div class="book-info">
            <h2><?= htmlspecialchars($book['title']) ?></h2>
            <p class="author"><i class="fas fa-user"></i> <?= htmlspecialchars($book['author']) ?></p>
            
            <?php if (!empty($book['genres'])): ?>
                <p class="genres"><i class="fas fa-tags"></i> <?= htmlspecialchars($book['genres']) ?></p>
            <?php endif; ?>
            
            <div class="book-stats">
                <div class="stat-item">
                    <h3><i class="fas fa-book-open"></i> Взято разів</h3>
                    <p><?= $book['times_borrowed'] ?></p>
                </div>
                
                <div class="stat-item">
                    <h3><i class="fas fa-bookmark"></i> Заброньовано разів</h3>
                    <p><?= $book['times_reserved'] ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (!empty($book['description'])): ?>
        <div class="book-description">
            <h3><i class="fas fa-align-left"></i> Опис</h3>
            <p><?= nl2br(htmlspecialchars($book['description'])) ?></p>
        </div>
    <?php endif; ?>
    
    <div class="book-actions">
        <a href="libraries/books.php?library_id=<?= $book['library_id'] ?>" class="btn">
            <i class="fas fa-arrow-left"></i> Назад до списку
        </a>
        
        <?php if (isLoggedIn()): ?>
            <a href="?book_id=<?= $book['id'] ?>&action=edit" class="btn">
                <i class="fas fa-edit"></i> Редагувати
            </a>
            
            <a href="#" class="btn delete" onclick="confirmDelete(<?= $book['id'] ?>)">
                <i class="fas fa-trash"></i> Видалити
            </a>
        <?php endif; ?>
    </div>
    
    <script>
    function confirmDelete(bookId) {
        if (confirm('Ви впевнені, що хочете видалити цю книгу? Ця дія також видалить усі пов\'язані записи.')) {
            window.location.href = 'delete_book.php?book_id=' + bookId;
        }
    }
    </script>
<?php else: ?>
    <div class="alert error">Книгу не знайдено</div>
    <a href="../index.php" class="btn"><i class="fas fa-arrow-left"></i> На головну</a>
<?php endif; ?>

<script>
// Ініціалізація мультиселекту для жанрів
document.addEventListener('DOMContentLoaded', function() {
    const genreSelect = document.querySelector('.genre-select');
    if (genreSelect) {
        new MultiSelectTag(genreSelect, {
            rounded: true,
            shadow: true,
            placeholder: 'Оберіть жанри'
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>