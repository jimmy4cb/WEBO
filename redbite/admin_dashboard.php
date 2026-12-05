<?php
session_start();
require_once "db.php";

// Protect the dashboard
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$admin_name = $_SESSION["full_name"] ?? "Administrator";

// Dashboard statistics
$customers = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'")->fetch_assoc()["total"];

$products = $conn->query("SELECT COUNT(*) AS total FROM products")->fetch_assoc()["total"];

$orders = $conn->query("SELECT COUNT(*) AS total FROM orders")->fetch_assoc()["total"];

$sales_result = $conn->query("
    SELECT COALESCE(SUM(total_amount), 0) AS total
    FROM orders
    WHERE payment_status = 'paid'
");

$paid_sales = $sales_result->fetch_assoc()["total"];

// Recent orders
$recent_orders = $conn->query("
    SELECT orders.id,
           users.full_name,
           orders.total_amount,
           orders.order_status,
           orders.payment_status,
           orders.order_date
    FROM orders
    LEFT JOIN users ON orders.user_id = users.id
    ORDER BY orders.order_date DESC
    LIMIT 5
");

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | REDBITE</title>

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
    padding: 22px 6%;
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
    margin-left: 18px;
    font-weight: bold;
}

header a:hover {
    color: #ffd6d6;
}

.container {
    width: 90%;
    max-width: 1250px;
    margin: 35px auto;
}

.welcome {
    margin-bottom: 30px;
}

.welcome h1 {
    color: #b80000;
    margin-bottom: 10px;
}

.welcome p {
    color: #666;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.07);
    border-top: 5px solid #c00000;
}

.stat-card h3 {
    color: #666;
    font-size: 15px;
    margin-bottom: 12px;
}

.stat-card p {
    color: #b80000;
    font-size: 27px;
    font-weight: bold;
}

.section-title {
    color: #b80000;
    margin-bottom: 20px;
}

.management {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 40px;
}

.manage-card {
    background: white;
    padding: 23px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 3px 10px rgba(0,0,0,0.07);
}

.manage-card h3 {
    margin-bottom: 12px;
    color: #333;
}

.manage-card p {
    color: #777;
    margin-bottom: 18px;
    line-height: 1.5;
}

.manage-card a {
    display: inline-block;
    background: #c00000;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.manage-card a:hover {
    background: #800000;
}

.table-container {
    background: white;
    padding: 25px;
    border-radius: 10px;
    overflow-x: auto;
    box-shadow: 0 3px 10px rgba(0,0,0,0.07);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #b80000;
    color: white;
}

tr:hover {
    background: #fff5f5;
}

footer {
    background: #222;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 50px;
}

@media(max-width: 900px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .management {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 600px) {
    .stats,
    .management {
        grid-template-columns: 1fr;
    }

    header {
        flex-direction: column;
    }

    header a {
        display: inline-block;
        margin: 7px;
    }
}

</style>
</head>

<body>

<header>

    <div class="logo">REDBITE ADMIN</div>

    <nav>
        <a href="admin_profile.php">My Profile</a>
        <a href="index.php">Visit Website</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<div class="container">

    <div class="welcome">
        <h1>Welcome, <?php echo clean($admin_name); ?>!</h1>
        <p>Manage your REDBITE food ordering website from this dashboard.</p>
    </div>

    <!-- DASHBOARD STATISTICS -->

    <div class="stats">

        <div class="stat-card">
            <h3>Total Customers</h3>
            <p><?php echo number_format($customers); ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Products</h3>
            <p><?php echo number_format($products); ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Orders</h3>
            <p><?php echo number_format($orders); ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Paid Sales</h3>
            <p>KSh <?php echo number_format((float)$paid_sales, 2); ?></p>
        </div>

    </div>

    <!-- MANAGEMENT SECTION -->

    <h2 class="section-title">Website Management</h2>

    <div class="management">

        <div class="manage-card">
            <h3>Manage Products</h3>
            <p>Add new meals, update prices, edit products and remove products.</p>
            <a href="admin_products.php">Manage Products</a>
        </div>

        <div class="manage-card">
            <h3>Manage Categories</h3>
            <p>Create, edit and organize food categories.</p>
            <a href="admin_categories.php">Manage Categories</a>
        </div>

        <div class="manage-card">
            <h3>Manage Orders</h3>
            <p>View customer orders and update their order statuses.</p>
            <a href="admin_orders.php">Manage Orders</a>
        </div>

        <div class="manage-card">
            <h3>Manage Customers</h3>
            <p>View registered customers and their contact information.</p>
            <a href="admin_customers.php">Manage Customers</a>
        </div>

        <div class="manage-card">
            <h3>Customer Messages</h3>
            <p>Read customer enquiries, complaints and feedback.</p>
            <a href="admin_messages.php">Manage Messages</a>
        </div>

        <div class="manage-card">
            <h3>Admin Profile</h3>
            <p>Update your administrator details and change your password.</p>
            <a href="admin_profile.php">My Profile</a>
        </div>

        <div class="manage-card">
            <h3>Visit Website</h3>
            <p>Visit the customer side of the REDBITE food ordering website.</p>
            <a href="index.php">Visit Website</a>
        </div>

    </div>

    <!-- RECENT ORDERS -->

    <h2 class="section-title">Recent Customer Orders</h2>

    <div class="table-container">

        <table>

            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Total Amount</th>
                <th>Order Status</th>
                <th>Payment Status</th>
                <th>Order Date</th>
            </tr>

            <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>

                <?php while ($row = $recent_orders->fetch_assoc()): ?>

                    <tr>

                        <td>#<?php echo clean($row["id"]); ?></td>

                        <td><?php echo clean($row["full_name"] ?? "Unknown"); ?></td>

                        <td>
                            KSh <?php echo number_format((float)$row["total_amount"], 2); ?>
                        </td>

                        <td><?php echo clean($row["order_status"]); ?></td>

                        <td><?php echo clean($row["payment_status"]); ?></td>

                        <td><?php echo clean($row["order_date"]); ?></td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">No orders have been placed yet.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

<footer>
    <p>&copy; <?php echo date("Y"); ?> REDBITE. All Rights Reserved.</p>
    <p>Administrator Dashboard</p>
</footer>

</body>
</html>