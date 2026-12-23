<?php
session_start();
include "dbconnection.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";
$success = "";

if (isset($_GET['reset']) && $_GET['reset'] == "success") {
    $success = "Password reset successful. Please login with your new password.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login = trim($_POST['login']);
    $password = $_POST['password'];

    if (empty($login) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, full_name, email, password FROM users WHERE full_name = ? OR email = ?");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            if (password_verify($password, $row['password'])) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['full_name'] = $row['full_name'];
                $_SESSION['email'] = $row['email'];

                $go = $_SESSION['after_login'] ?? "index.php";
                unset($_SESSION['after_login']);

                header("Location: " . $go);
                exit();
            } else {
                $error = "Invalid username/email or password.";
            }
        } else {
            $error = "Invalid username/email or password.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Room Booking System</title>

    <link rel="stylesheet" href="style.css">

    <link href="auth.css" rel="stylesheet">
</head>
<body>

<a href="index.php" class="logo">
    <img src="images/logo.png" alt="Room Booking System">
    <span>Room Booking System</span>
</a>

<div class="login-container">
    <div class="login-box">

        <div class="card-icon">
            <span class="icon">&#128274;</span>
        </div>

        <h1>Sign in to your account</h1>
        <p class="subtitle">Find and book your perfect room in seconds.</p>

        <?php if ($success != "") { ?>
            <div class="alert alert-success" role="alert">
                <?php echo $success; ?>
                <button type="button" class="close-btn" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php } ?>

        <?php if ($error != "") { ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error; ?>
                <button type="button" class="close-btn" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php } ?>

        <form method="POST" action="login.php" onsubmit="return validateForm()">

            <div class="form-group">
                <label for="login" class="visually-hidden">Username or Email</label>
                <div class="input-box">
                    <span class="icon field-icon">&#128100;</span>
                    <input type="text" id="login" name="login" placeholder="Enter full name or email">
                </div>
            </div>

            <div class="form-group">
                <label for="password" class="visually-hidden">Password</label>
                <div class="input-box">
                    <span class="icon field-icon">&#128274;</span>
                    <input type="password" id="password" name="password" placeholder="Enter password">
                    <button type="button" class="toggle-password" onclick="togglePassword('password', this)" aria-label="Show or hide password">
                        Show
                    </button>
                </div>
            </div>

            <div class="forgot-link">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>

            <button type="submit" class="login-button">Login</button>
        </form>

        <p class="switch-text">Don't have an account? <a href="register.php">Register</a></p>
    </div>
</div>

<script>
function validateForm() {
    var login = document.getElementById("login").value.trim();
    var password = document.getElementById("password").value;

    if (login == "") {
        alert("Please enter your username or email");
        return false;
    }

    if (password == "") {
        alert("Please enter your password");
        return false;
    }

    return true;
}

function togglePassword(inputId, button) {
    var input = document.getElementById(inputId);
    if (input.type == "password") {
        input.type = "text";
        button.textContent = "Hide";
    } else {
        input.type = "password";
        button.textContent = "Show";
    }
}
</script>

</body>
</html>