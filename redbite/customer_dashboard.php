<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

// Get customer information
$stmt = $conn->prepare(
    "SELECT full_name, email, phone, address
     FROM users WHERE id = ? AND role = 'customer'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    die("Customer account could not be found.");
}

// Get customer's order statistics
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total_orders,
            COALESCE(SUM(total_amount), 0) AS total_spent
     FROM orders WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$statistics = $stmt->get_result()->fetch_assoc();

// Get recent orders
$stmt = $conn->prepare(
    "SELECT id, total_amount, order_status, payment_status, order_date
     FROM orders
     WHERE user_id = ?
     ORDER BY order_date DESC
     LIMIT 5"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$recent_orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Customer Dashboard | REDBITE</title>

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

header nav a {
    color: white;
    text-decoration: none;
    margin-left: 15px;
    font-weight: bold;
}

.container {
    width: 90%;
    max-width: 1150px;
    margin: 35px auto;
}

.welcome {
    background: white;
    padding: 30px;
    border-radius: 10px;
    border-left: 6px solid #c90000;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.07);
}

.welcome h2 {
    color: #c90000;
    margin-top: 0;
}

.statistics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.07);
}

.stat-card h3 {
    color: #666;
    margin-top: 0;
}

.stat-card p {
    color: #c90000;
    font-size: 25px;
    font-weight: bold;
    margin-bottom: 0;
}

.actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.action-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    text-align: center;
    text-decoration: none;
    color: #333;
    box-shadow: 0 2px 10px rgba(0,0,0,0.07);
    transition: 0.3s;
}

.action-card:hover {
    transform: translateY(-5px);
}

.action-card h3 {
    color: #c90000;
}

.action-card p {
    color: #666;
}

.table-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    overflow-x: auto;
    box-shadow: 0 2px 10px rgba(0,0,0,0.07);
}

.table-card h2 {
    color: #c90000;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #c90000;
    color: white;
}

.view-orders {
    display: inline-block;
    background: #c90000;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 5px;
    margin-top: 15px;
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

    header nav a {
        display: inline-block;
        margin: 8px;
    }

    .container {
        width: 95%;
    }

    .welcome {
        padding: 20px;
    }

}

</style>

</head>

<body>

<header>

    <h1>REDBITE</h1>

    <nav>
        <a href="index.php">Home</a>
        <a href="menu.php">Our Menu</a>
        <a href="cart.php">My Cart</a>
        <a href="my_account.php">My Account</a>
        <a href="my_orders.php">My Orders</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<div class="container">

    <div class="welcome">

        <h2>
            Welcome, <?php echo htmlspecialchars($customer["full_name"]); ?>!
        </h2>

        <p>
            Welcome to your REDBITE customer dashboard.
            Manage your account and enjoy ordering your favourite meals.
        </p>

    </div>


    <div class="statistics">

        <div class="stat-card">
            <h3>Total Orders</h3>
            <p><?php echo $statistics["total_orders"]; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Order Value</h3>
            <p>
                KSh <?php echo number_format((float)$statistics["total_spent"], 2); ?>
            </p>
        </div>

    </div>


    <h2>Quick Access</h2>

    <div class="actions">

        <a href="menu.php" class="action-card">
            <h3>Browse Food</h3>
            <p>Explore our delicious meals and place an order.</p>
        </a>

        <a href="cart.php" class="action-card">
            <h3>My Shopping Cart</h3>
            <p>View and manage the meals you have selected.</p>
        </a>

        <a href="my_orders.php" class="action-card">
            <h3>My Orders</h3>
            <p>Check your previous orders and their status.</p>
        </a>

        <a href="my_account.php" class="action-card">
            <h3>My Account</h3>
            <p>View and update your personal information.</p>
        </a>

    </div>


    <div class="table-card">

        <h2>My Recent Orders</h2>

        <table>

            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Amount</th>
                    <th>Order Status</th>
                    <th>Payment Status</th>
                    <th>Order Date</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($recent_orders->num_rows > 0): ?>

                <?php while ($order = $recent_orders->fetch_assoc()): ?>

                    <tr>

                        <td>
                            #<?php echo $order["id"]; ?>
                        </td>

                        <td>
                            KSh <?php echo number_format((float)$order["total_amount"], 2); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars(ucwords(str_replace("_", " ", $order["order_status"]))); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars(ucwords($order["payment_status"])); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["order_date"]); ?>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5">You have not placed any orders yet.</td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

        <a href="my_orders.php" class="view-orders">
            View All My Orders
        </a>

    </div>

</div>

<footer>

    &copy; <?php echo date("Y"); ?>
    REDBITE Food Ordering System. All Rights Reserved.

</footer>

</body>

</html>