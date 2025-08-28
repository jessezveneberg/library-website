<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Бібліотечна система</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <h1><i class="fas fa-book"></i> Бібліотечна система</h1>
            <?php if (isLoggedIn()): ?>
                <nav>
                    <ul>
                        <li><a href="../index.php"><i class="fas fa-home"></i> Головна</a></li>
                        <li class="dropdown">
                            <a href="#"><i class="fas fa-book-open"></i> Бібліотеки <i class="fas fa-caret-down"></i></a>
                            <ul class="dropdown-menu">
                                <?php 
                                $libraries = getAllLibraries($conn);
                                foreach ($libraries as $library): 
                                ?>
                                    <li>
                                        <a href="../pages/main.php?library_id=<?= $library['id'] ?>">
                                            <?= htmlspecialchars($library['name']) ?>
                                        </a>
                                        <ul>
                                            <li><a href="../pages/readers.php?library_id=<?= $library['id'] ?>">Читачі</a></li>
                                            <li><a href="../pages/books.php?library_id=<?= $library['id'] ?>">Книги</a></li>
                                        </ul>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Вийти</a></li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </header>

    <main class="container">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert <?= $_SESSION['message_type'] ?>">
                <?= $_SESSION['message'] ?>
                <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
            </div>
        <?php endif; ?>