<?php
session_start();
require_once "db.php";

// Only administrators can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

// Delete a message
if (isset($_GET["delete"])) {
    $message_id = intval($_GET["delete"]);

    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $message_id);

    if ($stmt->execute()) {
        $success = "Message deleted successfully.";
    } else {
        $error = "Unable to delete the message.";
    }

    $stmt->close();
}

// Get all customer messages
$messages = $conn->query("
    SELECT * FROM contact_messages
    ORDER BY created_at DESC
");

function clean($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Customer Messages | REDBITE</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f5f5f5;
    color: #333;
}

header {
    background: #b80000;
    color: white;
    padding: 22px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 28px;
    font-weight: bold;
}

header a {
    color: white;
    text-decoration: none;
    font-weight: bold;
}

.container {
    width: 92%;
    max-width: 1200px;
    margin: 35px auto;
}

h1 {
    color: #b80000;
    margin-bottom: 10px;
}

.subtitle {
    margin-bottom: 25px;
    color: #666;
}

.message-card {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.07);
}

.message-card h3 {
    color: #b80000;
    margin-bottom: 12px;
}

.message-card p {
    margin-bottom: 10px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.message-text {
    background: #fff5f5;
    padding: 15px;
    border-left: 4px solid #c00000;
    border-radius: 5px;
    margin-top: 12px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.delete-btn {
    display: inline-block;
    background: #c00000;
    color: white;
    padding: 10px 17px;
    text-decoration: none;
    border-radius: 5px;
    margin-top: 15px;
}

.delete-btn:hover {
    background: #800000;
}

.success {
    background: #d4edda;
    color: #155724;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.empty {
    background: white;
    padding: 30px;
    text-align: center;
    border-radius: 10px;
}

footer {
    background: #222;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 50px;
}
</style>
</head>

<body>

<header>
    <div class="logo">REDBITE ADMIN</div>

    <a href="admin_dashboard.php">Back to Dashboard</a>
</header>

<div class="container">

    <h1>Customer Messages</h1>

    <p class="subtitle">
        View enquiries, complaints and feedback submitted by customers.
    </p>

    <?php if ($success !== ""): ?>
        <div class="success"><?php echo clean($success); ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error"><?php echo clean($error); ?></div>
    <?php endif; ?>

    <?php if ($messages && $messages->num_rows > 0): ?>

        <?php while ($row = $messages->fetch_assoc()): ?>

            <div class="message-card">

                <h3><?php echo clean($row["subject"]); ?></h3>

                <p>
                    <strong>Customer:</strong>
                    <?php echo clean($row["name"]); ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?php echo clean($row["email"]); ?>
                </p>

                <p>
                    <strong>Date Received:</strong>
                    <?php echo clean($row["created_at"]); ?>
                </p>

                <div class="message-text">
                    <?php echo clean($row["message"]); ?>
                </div>

                <a class="delete-btn"
                   href="admin_messages.php?delete=<?php echo intval($row["id"]); ?>"
                   onclick="return confirm('Are you sure you want to delete this message?');">
                    Delete Message
                </a>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h3>No Customer Messages Yet</h3>
            <p>Messages submitted through the Contact Us page will appear here.</p>
        </div>

    <?php endif; ?>

</div>

<footer>
    &copy; <?php echo date("Y"); ?> REDBITE. All Rights Reserved.
</footer>

</body>
</html>