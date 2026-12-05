<?php
session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT id, full_name, email, password, role
         FROM users
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            $stmt->close();
            $conn->close();

            if ($user["role"] === "admin") {
                header("Location: admin_dashboard.php");
                exit();
            } else {
                header("Location: index.php");
                exit();
            }

        } else {
            $error = "Incorrect email or password.";
        }

    } else {
        $error = "Account not found.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login - REDBITE</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f4f4;
    margin: 0;
}

header {
    background: #c40000;
    color: white;
    text-align: center;
    padding: 25px;
}

.login-container {
    width: 90%;
    max-width: 420px;
    background: white;
    margin: 50px auto;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.1);
}

h2 {
    color: #c40000;
    text-align: center;
}

input {
    width: 100%;
    padding: 13px;
    margin: 10px 0 18px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button {
    width: 100%;
    padding: 14px;
    background: #c40000;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #900000;
}

.error {
    background: #ffe0e0;
    color: #b00000;
    padding: 12px;
    margin-bottom: 15px;
    text-align: center;
}

p {
    text-align: center;
    margin-top: 20px;
}

a {
    color: #c40000;
    text-decoration: none;
}
</style>
</head>

<body>

<header>
    <h1>REDBITE</h1>
    <p>Fresh Food. Fast Delivery.</p>
</header>

<div class="login-container">

    <h2>Account Login</h2>

    <?php if (!empty($error)): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label>Email Address</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Login</button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register Here</a>
    </p>

    <p>
        <a href="index.php">Back to Home</a>
    </p>

</div>

</body>
</html>