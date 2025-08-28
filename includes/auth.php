<?php
// Перевірка авторизації користувача
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Функція для входу користувача
function loginUser($username, $password, $conn) {
    $username = $conn->real_escape_string($username);
    $password = $conn->real_escape_string($password);
    $sql = "SELECT * FROM users WHERE username = '$username' AND password = '$password' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        return true;
    }
    return false;
}

// Функція для виходу користувача
function logoutUser() {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

// Захист від XSS
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Валідація email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

 
// Валідація імені (тільки літери, пробіли та апострофи)
function validateName($name) {
    return preg_match("/^[a-zA-Zа-яА-ЯїЇіІєЄґҐ' ]+$/u", $name);
}
?>