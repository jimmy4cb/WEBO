<?php
session_start();
require_once "db.php";

// Create reviews table automatically
$conn->query("
    CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        rating INT NOT NULL,
        comment TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )
");

$success = "";
$error = "";

// Only logged-in customers can submit reviews
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit();
    }

    if (($_SESSION["role"] ?? "") !== "customer") {
        $error = "Only customers can submit reviews.";
    } else {

        $rating = intval($_POST["rating"] ?? 0);
        $comment = trim($_POST["comment"] ?? "");

        if ($rating < 1 || $rating > 5) {
            $error = "Please select a rating between 1 and 5 stars.";
        } elseif ($comment === "") {
            $error = "Please write your review.";
        } else {

            $user_id = intval($_SESSION["user_id"]);

            $stmt = $conn->prepare("
                INSERT INTO reviews (user_id, rating, comment)
                VALUES (?, ?, ?)
            ");

            $stmt->bind_param("iis", $user_id, $rating, $comment);

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: reviews.php?submitted=1");
                exit();
            } else {
                $error = "Your review could not be submitted. Please try again.";
                $stmt->close();
            }
        }
    }
}

if (isset($_GET["submitted"])) {
    $success = "Thank you! Your review has been submitted successfully.";
}

// Fetch all reviews
$reviews = $conn->query("
    SELECT reviews.*, users.full_name
    FROM reviews
    JOIN users ON reviews.user_id = users.id
    ORDER BY reviews.created_at DESC
");

// Calculate average rating
$rating_result = $conn->query("
    SELECT AVG(rating) AS average_rating, COUNT(*) AS total_reviews
    FROM reviews
");

$rating_data = $rating_result->fetch_assoc();

$average_rating = $rating_data["average_rating"] ?? 0;
$total_reviews = $rating_data["total_reviews"] ?? 0;

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Customer Reviews | REDBITE</title>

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

.hero {
    background: #e60000;
    color: white;
    text-align: center;
    padding: 45px 15px;
}

.hero h1 {
    font-size: 35px;
    margin-bottom: 12px;
}

.container {
    width: 90%;
    max-width: 1000px;
    margin: 40px auto;
}

.summary {
    background: white;
    padding: 25px;
    text-align: center;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.07);
}

.summary h2 {
    color: #b80000;
    margin-bottom: 10px;
}

.big-rating {
    font-size: 35px;
    color: #e6a000;
    font-weight: bold;
}

.review-form,
.review-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.07);
}

h2 {
    color: #b80000;
    margin-bottom: 20px;
}

label {
    display: block;
    margin: 15px 0 8px;
    font-weight: bold;
}

select,
textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

textarea {
    height: 120px;
    resize: vertical;
}

button {
    background: #c00000;
    color: white;
    border: none;
    padding: 14px 25px;
    margin-top: 18px;
    border-radius: 6px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #800000;
}

.stars {
    color: #e6a000;
    font-size: 22px;
    margin-bottom: 12px;
}

.review-card h3 {
    color: #b80000;
    margin-bottom: 8px;
}

.review-card p {
    line-height: 1.7;
    margin-bottom: 10px;
    overflow-wrap: anywhere;
}

.date {
    color: #888;
    font-size: 13px;
}

.success {
    background: #d4edda;
    color: #155724;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.login-message {
    background: #fff3cd;
    padding: 18px;
    border-radius: 6px;
    margin-bottom: 25px;
}

.login-message a {
    color: #b80000;
    font-weight: bold;
}

.empty {
    background: white;
    text-align: center;
    padding: 30px;
    border-radius: 10px;
}

footer {
    background: #222;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 45px;
}

@media(max-width: 700px) {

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
        <a href="my_orders.php">My Orders</a>
        <a href="contact.php">Contact Us</a>
    </nav>

</header>

<section class="hero">

    <h1>Customer Reviews</h1>

    <p>Share your experience and help us serve you better!</p>

</section>

<div class="container">

    <div class="summary">

        <h2>What Our Customers Say</h2>

        <div class="big-rating">
            <?php echo number_format((float)$average_rating, 1); ?> / 5
        </div>

        <p>
            <?php echo number_format((int)$total_reviews); ?>
            Customer Reviews
        </p>

    </div>

    <div class="review-form">

        <h2>Write a Review</h2>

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

        <?php if (!isset($_SESSION["user_id"])): ?>

            <div class="login-message">
                Please <a href="login.php">login</a> as a customer
                to submit your review.
            </div>

        <?php elseif (($_SESSION["role"] ?? "") !== "customer"): ?>

            <div class="login-message">
                Customer reviews can only be submitted using a customer account.
            </div>

        <?php else: ?>

            <form method="POST" action="reviews.php">

                <label>Select Your Rating</label>

                <select name="rating" required>

                    <option value="">Choose your rating</option>
                    <option value="5">★★★★★ - Excellent</option>
                    <option value="4">★★★★ - Very Good</option>
                    <option value="3">★★★ - Good</option>
                    <option value="2">★★ - Fair</option>
                    <option value="1">★ - Poor</option>

                </select>

                <label>Your Review</label>

                <textarea
                    name="comment"
                    placeholder="Tell us about your experience..."
                    required
                ></textarea>

                <button type="submit">Submit Review</button>

            </form>

        <?php endif; ?>

    </div>

    <h2>Latest Customer Reviews</h2>

    <?php if ($reviews && $reviews->num_rows > 0): ?>

        <?php while ($row = $reviews->fetch_assoc()): ?>

            <div class="review-card">

                <h3><?php echo clean($row["full_name"]); ?></h3>

                <div class="stars">
                    <?php
                    echo str_repeat("★", (int)$row["rating"]);
                    echo str_repeat("☆", 5 - (int)$row["rating"]);
                    ?>
                </div>

                <p><?php echo nl2br(clean($row["comment"])); ?></p>

                <div class="date">
                    <?php echo clean($row["created_at"]); ?>
                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h3>No Reviews Yet</h3>
            <p>Be the first customer to share your experience!</p>
        </div>

    <?php endif; ?>

</div>

<footer>

    <p>&copy; <?php echo date("Y"); ?> REDBITE. All Rights Reserved.</p>

    <p>Delicious Food, Delivered With Love!</p>

</footer>

</body>
</html>