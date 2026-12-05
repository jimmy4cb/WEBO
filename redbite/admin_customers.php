<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$sql = "SELECT id, full_name, email, phone, address, created_at
        FROM users
        WHERE role = 'customer'
        ORDER BY created_at DESC";

$customers = $conn->query($sql);

$total_customers = $customers ? $customers->num_rows : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Customers | REDBITE</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f5f5;
}

header {
    background: #c90000;
    color: white;
    padding: 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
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
    max-width: 1200px;
    margin: 30px auto;
    padding: 15px;
}

h2 {
    color: #c90000;
}

.summary {
    background: white;
    padding: 22px;
    border-left: 5px solid #c90000;
    border-radius: 8px;
    margin: 20px 0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
}

.summary h3 {
    margin: 0;
    color: #c90000;
    font-size: 30px;
}

.table-container {
    background: white;
    padding: 20px;
    border-radius: 8px;
    overflow-x: auto;
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #c90000;
    color: white;
}

tr:hover {
    background: #fff0f0;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #555;
}

footer {
    background: #c90000;
    color: white;
    text-align: center;
    padding: 18px;
    margin-top: 40px;
}

@media(max-width: 600px) {
    header {
        display: block;
    }

    header nav {
        margin-top: 15px;
    }
}
</style>
</head>

<body>

<header>

    <h1>REDBITE ADMIN</h1>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_products.php">Products</a>
        <a href="admin_orders.php">Orders</a>
        <a href="admin_customers.php">Customers</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<div class="container">

    <h2>Registered Customers</h2>

    <div class="summary">
        <p>Total Registered Customers</p>
        <h3><?php echo $total_customers; ?></h3>
    </div>

    <div class="table-container">

        <?php if ($customers && $total_customers > 0): ?>

            <table>

                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Phone Number</th>
                    <th>Delivery Address</th>
                    <th>Registration Date</th>
                </tr>

                <?php while ($customer = $customers->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php echo $customer["id"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($customer["full_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($customer["email"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($customer["phone"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($customer["address"]); ?>
                        </td>

                        <td>
                            <?php
                            echo date(
                                "d M Y",
                                strtotime($customer["created_at"])
                            );
                            ?>
                        </td>

                    </tr>

                <?php endwhile; ?>

            </table>

        <?php else: ?>

            <div class="empty">
                <h3>No customers registered yet.</h3>
                <p>Registered customers will appear here.</p>
            </div>

        <?php endif; ?>

    </div>

</div>

<footer>
    <p>&copy; <?php echo date("Y"); ?> REDBITE Food Ordering System</p>
</footer>

</body>
</html>