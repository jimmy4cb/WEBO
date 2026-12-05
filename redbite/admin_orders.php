<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

$allowed_order_statuses = [
    "pending",
    "confirmed",
    "preparing",
    "out_for_delivery",
    "delivered",
    "cancelled"
];

$allowed_payment_statuses = [
    "pending",
    "paid",
    "failed"
];

// Update order information
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_order"])) {

    $order_id = (int) $_POST["order_id"];
    $order_status = $_POST["order_status"];
    $payment_status = $_POST["payment_status"];

    if (
        in_array($order_status, $allowed_order_statuses, true) &&
        in_array($payment_status, $allowed_payment_statuses, true)
    ) {
        $stmt = $conn->prepare(
            "UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?"
        );

        $stmt->bind_param("ssi", $order_status, $payment_status, $order_id);

        if ($stmt->execute()) {
            $message = "Order updated successfully!";
        } else {
            $message = "Unable to update order.";
        }

        $stmt->close();
    } else {
        $message = "Invalid order or payment status.";
    }
}

// Fetch all orders
$sql = "SELECT orders.*, users.full_name, users.email
        FROM orders
        JOIN users ON orders.user_id = users.id
        ORDER BY orders.order_date DESC";

$orders = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Orders | REDBITE</title>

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
    max-width: 1250px;
    margin: 30px auto;
    padding: 15px;
}

h2 {
    color: #c90000;
}

.message {
    background: #e5ffe5;
    color: #176b17;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.order-card {
    background: white;
    padding: 22px;
    margin-bottom: 22px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.order-top {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    border-bottom: 1px solid #ddd;
    padding-bottom: 12px;
}

.order-top h3 {
    color: #c90000;
    margin: 0;
}

.details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 12px;
    margin: 18px 0;
}

.details p {
    margin: 5px 0;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin: 15px 0;
}

th, td {
    padding: 11px;
    border: 1px solid #ddd;
    text-align: left;
}

th {
    background: #c90000;
    color: white;
}

form {
    background: #fff5f5;
    padding: 15px;
    border-radius: 7px;
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: 15px;
}

.form-group {
    flex: 1;
    min-width: 180px;
}

label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}

select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button {
    background: #c90000;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}

button:hover {
    background: #900000;
}

.empty {
    background: white;
    padding: 25px;
    border-radius: 8px;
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

    table {
        font-size: 13px;
    }

    th, td {
        padding: 7px;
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
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <h2>Manage Customer Orders</h2>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($orders && $orders->num_rows > 0): ?>

        <?php while ($order = $orders->fetch_assoc()): ?>

            <div class="order-card">

                <div class="order-top">
                    <h3>Order #<?php echo $order["id"]; ?></h3>

                    <strong>
                        <?php echo date("d M Y, h:i A", strtotime($order["order_date"])); ?>
                    </strong>
                </div>

                <div class="details">

                    <div>
                        <p><strong>Customer:</strong>
                        <?php echo htmlspecialchars($order["full_name"]); ?></p>

                        <p><strong>Email:</strong>
                        <?php echo htmlspecialchars($order["email"]); ?></p>
                    </div>

                    <div>
                        <p><strong>Phone:</strong>
                        <?php echo htmlspecialchars($order["phone"]); ?></p>

                        <p><strong>Delivery Address:</strong>
                        <?php echo htmlspecialchars($order["delivery_address"]); ?></p>
                    </div>

                    <div>
                        <p><strong>Payment Method:</strong>
                        <?php echo htmlspecialchars($order["payment_method"]); ?></p>

                        <p><strong>Total:</strong>
                        KSh <?php echo number_format($order["total_amount"], 2); ?></p>
                    </div>

                </div>

                <h4>Ordered Items</h4>

                <table>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>

                    <?php
                    $order_id = (int) $order["id"];

                    $items_stmt = $conn->prepare(
                        "SELECT order_items.*, products.product_name
                         FROM order_items
                         LEFT JOIN products
                         ON order_items.product_id = products.id
                         WHERE order_items.order_id = ?"
                    );

                    $items_stmt->bind_param("i", $order_id);
                    $items_stmt->execute();

                    $items = $items_stmt->get_result();

                    while ($item = $items->fetch_assoc()):
                    ?>

                    <tr>
                        <td>
                            <?php
                            echo htmlspecialchars(
                                $item["product_name"] ?? "Product no longer available"
                            );
                            ?>
                        </td>

                        <td><?php echo $item["quantity"]; ?></td>

                        <td>
                            KSh <?php echo number_format($item["price"], 2); ?>
                        </td>

                        <td>
                            KSh <?php echo number_format($item["subtotal"], 2); ?>
                        </td>
                    </tr>

                    <?php endwhile; ?>

                </table>

                <?php $items_stmt->close(); ?>

                <form method="POST">

                    <input type="hidden" name="order_id"
                           value="<?php echo $order["id"]; ?>">

                    <div class="form-group">
                        <label>Order Status</label>

                        <select name="order_status" required>

                            <?php foreach ($allowed_order_statuses as $status): ?>

                                <option value="<?php echo $status; ?>"
                                    <?php echo ($order["order_status"] === $status) ? "selected" : ""; ?>>

                                    <?php echo ucwords(str_replace("_", " ", $status)); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label>Payment Status</label>

                        <select name="payment_status" required>

                            <?php foreach ($allowed_payment_statuses as $status): ?>

                                <option value="<?php echo $status; ?>"
                                    <?php echo ($order["payment_status"] === $status) ? "selected" : ""; ?>>

                                    <?php echo ucfirst($status); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <button type="submit" name="update_order">
                        Update Order
                    </button>

                </form>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h3>No customer orders yet.</h3>
            <p>Orders will appear here when customers place them.</p>
        </div>

    <?php endif; ?>

</div>

<footer>
    <p>&copy; <?php echo date("Y"); ?> REDBITE Food Ordering System</p>
</footer>

</body>
</html>