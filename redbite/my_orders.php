<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT * FROM orders
    WHERE user_id = ?
    ORDER BY order_date DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Orders - REDBITE</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    color: #333;
}

header {
    background: #c40000;
    color: white;
    padding: 22px;
    text-align: center;
}

nav {
    background: white;
    padding: 15px;
    text-align: center;
}

nav a {
    color: #c40000;
    text-decoration: none;
    font-weight: bold;
    margin: 0 15px;
}

.container {
    max-width: 1000px;
    margin: 35px auto;
    padding: 20px;
}

.container h2 {
    color: #c40000;
    margin-bottom: 20px;
}

.order-card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.order-card h3 {
    color: #c40000;
    margin-bottom: 15px;
}

.order-info {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 12px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.status {
    font-weight: bold;
    color: #198754;
}

.total {
    font-size: 19px;
    font-weight: bold;
    color: #c40000;
    margin-top: 15px;
}

.empty {
    background: white;
    padding: 35px;
    text-align: center;
    border-radius: 10px;
}

.empty a {
    display: inline-block;
    margin-top: 18px;
    background: #c40000;
    color: white;
    padding: 12px 20px;
    text-decoration: none;
    border-radius: 5px;
}

footer {
    background: #222;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 50px;
}

@media(max-width: 600px) {
    .order-info {
        flex-direction: column;
    }
}
</style>

</head>

<body>

<header>
    <h1>REDBITE</h1>
    <p>Fresh Food. Fast Delivery.</p>
</header>

<nav>
    <a href="index.php">Home</a>
    <a href="menu.php">Menu</a>
    <a href="cart.php">Cart</a>
    <a href="my_orders.php">My Orders</a>
</nav>

<div class="container">

    <h2>My Order History</h2>

    <?php if ($orders->num_rows > 0): ?>

        <?php while ($order = $orders->fetch_assoc()): ?>

            <div class="order-card">

                <h3>Order #<?php echo $order["id"]; ?></h3>

                <div class="order-info">
                    <span>
                        <strong>Date:</strong>
                        <?php echo htmlspecialchars($order["order_date"]); ?>
                    </span>

                    <span>
                        <strong>Payment:</strong>
                        <?php
                        echo $order["payment_method"] === "mpesa"
                            ? "M-Pesa"
                            : "Cash on Delivery";
                        ?>
                    </span>
                </div>

                <div class="order-info">
                    <span>
                        <strong>Order Status:</strong>
                        <span class="status">
                            <?php
                            echo htmlspecialchars(
                                ucwords(str_replace("_", " ", $order["order_status"]))
                            );
                            ?>
                        </span>
                    </span>

                    <span>
                        <strong>Payment Status:</strong>
                        <?php echo htmlspecialchars(ucwords($order["payment_status"])); ?>
                    </span>
                </div>

                <div class="order-info">
                    <span>
                        <strong>Delivery Address:</strong>
                        <?php echo htmlspecialchars($order["delivery_address"]); ?>
                    </span>
                </div>

                <div class="total">
                    Total: KSh <?php echo number_format($order["total_amount"], 2); ?>
                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h3>You have not placed any orders yet.</h3>
            <p>Visit our menu and order your favourite meals.</p>
            <a href="menu.php">Explore Menu</a>
        </div>

    <?php endif; ?>

</div>

<footer>
    <p>&copy; <?php echo date("Y"); ?> REDBITE. All Rights Reserved.</p>
</footer>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>