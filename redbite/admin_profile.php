<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$message = "";
$error = "";

// Update administrator details
if (isset($_POST["update_profile"])) {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);

    if ($full_name === "" || $email === "") {
        $error = "Name and email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        // Check whether another account uses this email
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? AND id != ?"
        );

        $check->bind_param("si", $email, $user_id);
        $check->execute();

        $duplicate = $check->get_result();

        if ($duplicate->num_rows > 0) {
            $error = "This email address is already being used.";
        } else {

            $stmt = $conn->prepare(
                "UPDATE users SET full_name = ?, email = ?, phone = ?
                 WHERE id = ? AND role = 'admin'"
            );

            $stmt->bind_param(
                "sssi",
                $full_name,
                $email,
                $phone,
                $user_id
            );

            if ($stmt->execute()) {
                $_SESSION["full_name"] = $full_name;
                $_SESSION["email"] = $email;
                $message = "Profile details updated successfully!";
            } else {
                $error = "Unable to update your profile.";
            }
        }
    }
}

// Change administrator password
if (isset($_POST["change_password"])) {

    $current_password = $_POST["current_password"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    $stmt = $conn->prepare(
        "SELECT password FROM users WHERE id = ? AND role = 'admin'"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();

    if (!$admin || !password_verify($current_password, $admin["password"])) {
        $error = "Your current password is incorrect.";
    } elseif (strlen($new_password) < 8) {
        $error = "Your new password must contain at least 8 characters.";
    } elseif ($new_password !== $confirm_password) {
        $error = "The new passwords do not match.";
    } else {

        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $update = $conn->prepare(
            "UPDATE users SET password = ? WHERE id = ? AND role = 'admin'"
        );

        $update->bind_param("si", $hashed_password, $user_id);

        if ($update->execute()) {
            $message = "Password changed successfully!";
        } else {
            $error = "Unable to change your password.";
        }
    }
}

// Get current administrator details
$stmt = $conn->prepare(
    "SELECT full_name, email, phone FROM users
     WHERE id = ? AND role = 'admin'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$admin_result = $stmt->get_result();
$admin = $admin_result->fetch_assoc();

if (!$admin) {
    die("Administrator account could not be found.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Profile | REDBITE</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    color: #333;
}

header {
    background: #c90000;
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

header h1 {
    margin: 0;
}

header a {
    color: white;
    text-decoration: none;
    margin-left: 15px;
    font-weight: bold;
}

.container {
    width: 90%;
    max-width: 900px;
    margin: 35px auto;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

h2 {
    color: #c90000;
    margin-top: 0;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 13px;
    margin-top: 8px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

button {
    background: #c90000;
    color: white;
    border: none;
    padding: 13px 22px;
    margin-top: 20px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}

button:hover {
    background: #990000;
}

.message {
    background: #e3ffe3;
    color: #176b17;
    padding: 14px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.error {
    background: #ffe3e3;
    color: #a00000;
    padding: 14px;
    border-radius: 5px;
    margin-bottom: 20px;
}

footer {
    text-align: center;
    padding: 20px;
    color: #777;
}

@media(max-width: 600px) {
    header {
        padding: 18px;
    }

    .container {
        width: 95%;
    }

    .card {
        padding: 20px;
    }
}

</style>

</head>

<body>

<header>

    <h1>REDBITE ADMIN</h1>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="index.php">Visit Website</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<div class="container">

    <h2>Administrator Profile</h2>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>


    <!-- PROFILE DETAILS -->

    <div class="card">

        <h2>Personal Information</h2>

        <form method="POST">

            <label>Full Name</label>

            <input
                type="text"
                name="full_name"
                value="<?php echo htmlspecialchars($admin["full_name"]); ?>"
                required
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                value="<?php echo htmlspecialchars($admin["email"]); ?>"
                required
            >

            <label>Phone Number</label>

            <input
                type="text"
                name="phone"
                value="<?php echo htmlspecialchars($admin["phone"] ?? ""); ?>"
            >

            <button type="submit" name="update_profile">
                Update Profile
            </button>

        </form>

    </div>


    <!-- PASSWORD CHANGE -->

    <div class="card">

        <h2>Change Password</h2>

        <form method="POST">

            <label>Current Password</label>

            <input
                type="password"
                name="current_password"
                required
            >

            <label>New Password</label>

            <input
                type="password"
                name="new_password"
                minlength="8"
                required
            >

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                required
            >

            <button type="submit" name="change_password">
                Change Password
            </button>

        </form>

    </div>

</div>

<footer>
    &copy; <?php echo date("Y"); ?> REDBITE Food Ordering System.
    All Rights Reserved.
</footer>

</body>
</html>