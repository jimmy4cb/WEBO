<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET["order_id"]) || !is_numeric($_GET["order_id"])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$order_id = (int) $_GET["order_id"];

$stmt = $conn->prepare("
    SELECT * FROM orders
    WHERE id = ? AND user_id = ?
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();

$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found.");
}

$stmt = $conn->prepare("
    SELECT order_items.*, products.product_name
    FROM order_items
    LEFT JOIN products ON order_items.product_id = products.id
    WHERE order_items.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();

$items = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed - REDBITE</title>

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

        header h1 {
            font-size: 32px;
        }

        .container {
            max-width: 850px;
            margin: 40px auto;
            padding: 20px;
        }

        .success-box {
            background: white;
            padding: 35px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 12px rgba(0,0,0,0.1);
        }

        .checkmark {
            background: #198754;
            color: white;
            width: 75px;
            height: 75px;
            line-height: 75px;
            border-radius: 50%;
            font-size: 40px;
            margin: 0 auto 20px;
        }

        .success-box h2 {
            color: #198754;
            margin-bottom: 12px;
        }

        .success-box p {
            line-height: 1.7;
        }

        .details {
            background: white;
            margin-top: 25px;
            padding: 25px;
            border-radius: 10px;
        }

        .details h3 {
            color: #c40000;
            margin-bottom: 18px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-row span:last-child {
            text-align: right;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .items-table th,
        .items-table td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .items-table th {
            background: #c40000;
            color: white;
        }

        .total {
            font-size: 21px;
            font-weight: bold;
            color: #c40000;
            text-align: right;
            margin-top: 20px;
        }

        .buttons {
            margin-top: 25px;
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .buttons a {
            background: #c40000;
            color: white;
            text-decoration: none;
            padding: 13px 22px;
            border-radius: 6px;
            font-weight: bold;
        }

        .buttons a:hover {
            background: #900000;
        }

        footer {
            background: #222;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }

        @media(max-width: 600px) {
            .detail-row {
                flex-direction: column;
            }

            .detail-row span:last-child {
                text-align: left;
            }

            .items-table th,
            .items-table td {
                padding: 8px;
                font-size: 13px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>REDBITE</h1>
    <p>Fresh Food. Fast Delivery.</p>
</header>

<div class="container">

    <div class="success-box">
        <div class="checkmark">✓</div>

        <h2>Order Placed Successfully!</h2>

        <p>
            Thank you for ordering from REDBITE.
            Your order has been received and is awaiting confirmation.
        </p>

        <p>
            <strong>Order Number: #<?php echo $order["id"]; ?></strong>
        </p>
    </div>

    <div class="details">

        <h3>Order Details</h3>

        <div class="detail-row">
            <span>Order Status</span>
            <span><?php echo htmlspecialchars(ucwords(str_replace("_", " ", $order["order_status"]))); ?></span>
        </div>

        <div class="detail-row">
            <span>Payment Method</span>
            <span>
                <?php
                echo $order["payment_method"] === "mpesa"
                    ? "M-Pesa"
                    : "Cash on Delivery";
                ?>
            </span>
        </div>

        <div class="detail-row">
            <span>Payment Status</span>
            <span><?php echo htmlspecialchars(ucwords($order["payment_status"])); ?></span>
        </div>

        <div class="detail-row">
            <span>Delivery Phone</span>
            <span><?php echo htmlspecialchars($order["phone"]); ?></span>
        </div>

        <div class="detail-row">
            <span>Delivery Address</span>
            <span><?php echo htmlspecialchars($order["delivery_address"]); ?></span>
        </div>

    </div>

    <div class="details">

        <h3>Items Ordered</h3>

        <table class="items-table">
            <tr>
                <th>Food</th>
                <th>Quantity</th>
                <th>Subtotal</th>
            </tr>

            <?php while ($item = $items->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($item["product_name"] ?? "Product unavailable"); ?>
                    </td>

                    <td><?php echo (int) $item["quantity"]; ?></td>

                    <td>
                        KSh <?php echo number_format($item["subtotal"], 2); ?>
                    </td>
                </tr>
            <?php endwhile; ?>

        </table>

        <div class="total">
            Total: KSh <?php echo number_format($order["total_amount"], 2); ?>
        </div>

    </div>

    <div class="buttons">
        <a href="menu.php">Order More Food</a>
        <a href="index.php">Back to Home</a>
    </div>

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