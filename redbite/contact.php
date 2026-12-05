<?php
session_start();
require_once "db.php";

$conn->query("
    CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL,
        subject VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    if ($name === "" || $email === "" || $subject === "" || $message === "") {
        $error = "Please fill in all the fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO contact_messages (name, email, subject, message)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->bind_param("ssss", $name, $email, $subject, $message);

        if ($stmt->execute()) {
            $success = "Thank you! Your message has been sent successfully.";
        } else {
            $error = "Sorry, your message could not be submitted. Please try again.";
        }

        $stmt->close();
    }
}

function clean($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Contact Us | REDBITE</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f7f7f7;
    color: #333;
}

header {
    background: #b80000;
    color: white;
    padding: 20px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 30px;
    font-weight: bold;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 18px;
    font-weight: bold;
}

nav a:hover {
    color: #ffd6d6;
}

.page-title {
    background: #e60000;
    color: white;
    text-align: center;
    padding: 45px 15px;
}

.page-title h1 {
    font-size: 35px;
    margin-bottom: 10px;
}

.container {
    width: 90%;
    max-width: 1100px;
    margin: 40px auto;
    display: grid;
    grid-template-columns: 1fr 1.3fr;
    gap: 30px;
}

.contact-info,
.contact-form {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}

h2 {
    color: #b80000;
    margin-bottom: 20px;
}

.info-item {
    margin-bottom: 25px;
    line-height: 1.7;
}

.info-item strong {
    display: block;
    color: #b80000;
    font-size: 17px;
}

.info-item a {
    color: #333;
    text-decoration: none;
}

.info-item a:hover {
    color: #e60000;
}

form label {
    display: block;
    margin: 15px 0 7px;
    font-weight: bold;
}

form input,
form textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

form textarea {
    height: 130px;
    resize: vertical;
}

button {
    background: #c00000;
    color: white;
    border: none;
    padding: 14px 25px;
    margin-top: 20px;
    border-radius: 6px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #900000;
}

.success {
    background: #d4edda;
    color: #155724;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 15px;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 15px;
}

footer {
    background: #222;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 40px;
}

@media(max-width: 750px) {
    .container {
        grid-template-columns: 1fr;
    }

    header {
        flex-direction: column;
    }

    nav a {
        display: inline-block;
        margin: 7px;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">REDBITE</div>

    <nav>
        <a href="index.php">Home</a>
        <a href="menu.php">Our Menu</a>
        <a href="cart.php">My Cart</a>
        <a href="contact.php">Contact Us</a>
    </nav>
</header>

<section class="page-title">
    <h1>Contact Us</h1>
    <p>We would love to hear from you. Get in touch with REDBITE!</p>
</section>

<div class="container">

    <div class="contact-info">

        <h2>Get In Touch</h2>

        <p style="margin-bottom:25px; line-height:1.7;">
            Have a question, complaint or suggestion?
            Contact us using the details below.
            We are always happy to hear from our customers.
        </p>

        <div class="info-item">
            <strong>Contact Person</strong>
            HAJIRAH SAIDI
        </div>

        <div class="info-item">
            <strong>Email Address</strong>
            <a href="mailto:saidihajirah91@gmail.com">
                saidihajirah91@gmail.com
            </a>
        </div>

        <div class="info-item">
            <strong>Phone Number</strong>
            <a href="tel:0713578360">
                0713578360
            </a>
        </div>

        <div class="info-item">
            <strong>Business</strong>
            REDBITE Food Ordering Services
        </div>

    </div>

    <div class="contact-form">

        <h2>Send Us a Message</h2>

        <?php if ($success !== ""): ?>
            <div class="success">
                <?php echo clean($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo clean($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <label>Your Name</label>
            <input type="text" name="name"
                   placeholder="Enter your full name"
                   value="<?php echo clean($_POST["name"] ?? ""); ?>"
                   required>

            <label>Email Address</label>
            <input type="email" name="email"
                   placeholder="Enter your email"
                   value="<?php echo clean($_POST["email"] ?? ""); ?>"
                   required>

            <label>Subject</label>
            <input type="text" name="subject"
                   placeholder="What is your message about?"
                   value="<?php echo clean($_POST["subject"] ?? ""); ?>"
                   required>

            <label>Your Message</label>
            <textarea name="message"
                      placeholder="Write your message here..."
                      required><?php echo clean($_POST["message"] ?? ""); ?></textarea>

            <button type="submit">Send Message</button>

        </form>

    </div>

</div>

<footer>
    <p>&copy; <?php echo date("Y"); ?> REDBITE. All Rights Reserved.</p>
    <p>Contact: saidihajirah91@gmail.com | 0713578360</p>
</footer>

</body>
</html>