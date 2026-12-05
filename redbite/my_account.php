<?php
session_start();
require_once "db.php";

// Ensure customer is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION["role"] === "admin") {
    header("Location: admin_dashboard.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$message = "";
$message_type = "";

// Update customer information
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);

    if ($full_name === "" || $phone === "" || $address === "") {
        $message = "Please fill in all the fields.";
        $message_type = "error";
    } else {

        $stmt = $conn->prepare(
            "UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?"
        );

        $stmt->bind_param("sssi", $full_name, $phone, $address, $user_id);

        if ($stmt->execute()) {

            $_SESSION["full_name"] = $full_name;

            $message = "Your account information has been updated successfully!";
            $message_type = "success";

        } else {
            $message = "Unable to update your information. Please try again.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// Get customer information
$stmt = $conn->prepare(
    "SELECT full_name, email, phone, address FROM users WHERE id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    die("Account not found.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Account | REDBITE</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f5f5f5;
    color: #222;
}

header {
    background: #d71920;
    color: white;
    padding: 20px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
}

header h1 {
    margin: 0;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 18px;
    font-weight: bold;
}

nav a:hover {
    color: #ffdede;
}

.container {
    max-width: 650px;
    margin: 45px auto;
    padding: 20px;
}

.account-box {
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.account-box h2 {
    color: #d71920;
    text-align: center;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #666;
    margin-bottom: 30px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

textarea {
    resize: vertical;
    min-height: 100px;
}

input:focus, textarea:focus {
    outline: none;
    border-color: #d71920;
}

.email-note {
    background: #f1f1f1;
    padding: 13px;
    border-radius: 6px;
    color: #555;
}

button {
    width: 100%;
    padding: 15px;
    background: #d71920;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #a80e14;
}

.message {
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
    text-align: center;
}

.success {
    background: #e0ffe0;
    color: green;
}

.error {
    background: #ffe0e0;
    color: #c90000;
}

footer {
    background: #222;
    color: white;
    text-align: center;
    padding: 25px;
    margin-top: 50px;
}

@media(max-width: 600px) {

    header {
        flex-direction: column;
        gap: 15px;
    }

    nav a {
        margin: 5px;
    }

    .account-box {
        padding: 22px;
    }

}

</style>

</head>

<body>

<header>

    <h1>REDBITE</h1>

    <nav>
        <a href="index.php">Home</a>
        <a href="menu.php">Menu</a>
        <a href="cart.php">My Cart</a>
        <a href="my_orders.php">My Orders</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<div class="container">

    <div class="account-box">

        <h2>MY ACCOUNT</h2>

        <p class="subtitle">
            Manage your personal information.
        </p>

        <?php if ($message !== ""): ?>

            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="form-group">

                <label>Full Name</label>

                <input
                    type="text"
                    name="full_name"
                    value="<?php echo htmlspecialchars($user["full_name"]); ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Email Address</label>

                <div class="email-note">
                    <?php echo htmlspecialchars($user["email"]); ?>
                </div>

            </div>

            <div class="form-group">

                <label>Phone Number</label>

                <input
                    type="text"
                    name="phone"
                    value="<?php echo htmlspecialchars($user["phone"]); ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Delivery Address</label>

                <textarea
                    name="address"
                    required
                ><?php echo htmlspecialchars($user["address"]); ?></textarea>

            </div>

            <button type="submit">
                SAVE CHANGES
            </button>

        </form>

    </div>

</div>

<footer>

    <p>REDBITE - Good Food. Great Taste. Every Bite!</p>

    <p>&copy; 2026 REDBITE. All Rights Reserved.</p>

</footer>

</body>
</html>