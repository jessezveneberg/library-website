<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = sanitizeInput($_POST['password']);
    
    if (empty($username) || empty($password)) {
        $error = "Будь ласка, заповніть всі поля";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = "Ім'я користувача містить недопустимі символи";
    } else {
        $username = $conn->real_escape_string($username);
        $sql = "SELECT * FROM users WHERE username = '$username' AND password = '$password' LIMIT 1";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['message'] = "Вітаємо, $username! Ви успішно увійшли в систему.";
            $_SESSION['message_type'] = "success";
            header("Location: index.php");
            exit();
        } else {
            $error = "Невірне ім'я користувача або пароль";
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="login-form">
    <h2><i class="fas fa-sign-in-alt"></i> Вхід в систему</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert error"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST" action="login.php">
        <div class="form-group">
            <label for="username"><i class="fas fa-user"></i> Ім'я користувача:</label>
            <input type="text" id="username" name="username" required>
        </div>
        
        <div class="form-group">
            <label for="password"><i class="fas fa-lock"></i> Пароль:</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <button type="submit" class="btn"><i class="fas fa-sign-in-alt"></i> Увійти</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>