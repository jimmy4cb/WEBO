<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION["cart"])) {
    header("Location: menu.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

$user_stmt = $conn->prepare(
    "SELECT full_name, phone, address FROM users WHERE id = ?"
);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();

$user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$cart_items = [];
$total = 0;

foreach ($_SESSION["cart"] as $product_id => $item) {

    $product_id = (int)$product_id;

    $stmt = $conn->prepare(
        "SELECT id, product_name, price, stock, status
         FROM products WHERE id = ?"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product || $product["status"] !== "available" || $product["stock"] < 1) {
        unset($_SESSION["cart"][$product_id]);
        continue;
    }

    $quantity = (int)$item["quantity"];

    if ($quantity < 1 || $quantity > $product["stock"]) {
        $quantity = (int)$product["stock"];
        $_SESSION["cart"][$product_id]["quantity"] = $quantity;
    }

    $subtotal = (float)$product["price"] * $quantity;
    $total += $subtotal;

    $cart_items[] = [
        "id" => $product["id"],
        "name" => $product["product_name"],
        "price" => $product["price"],
        "quantity" => $quantity,
        "subtotal" => $subtotal
    ];
}

if (empty($cart_items)) {
    header("Location: menu.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $delivery_address = trim($_POST["delivery_address"]);
    $phone = trim($_POST["phone"]);
    $payment_method = $_POST["payment_method"] ?? "";

    if ($delivery_address === "" || $phone === "") {
        $message = "Please complete your delivery details.";

    } elseif (!in_array($payment_method, ["cash_on_delivery", "mpesa"], true)) {
        $message = "Please select a valid payment method.";

    } else {

        $conn->begin_transaction();

        try {

            // Recheck stock and calculate the final order total.
            $final_total = 0;
            $verified_items = [];

            foreach ($_SESSION["cart"] as $product_id => $item) {

                $product_id = (int)$product_id;
                $quantity = (int)$item["quantity"];

                $stock_stmt = $conn->prepare(
                    "SELECT product_name, price, stock, status
                     FROM products WHERE id = ? FOR UPDATE"
                );

                $stock_stmt->bind_param("i", $product_id);
                $stock_stmt->execute();

                $product = $stock_stmt->get_result()->fetch_assoc();
                $stock_stmt->close();

                if (
                    !$product ||
                    $product["status"] !== "available" ||
                    $quantity < 1 ||
                    $quantity > (int)$product["stock"]
                ) {
                    throw new Exception(
                        "One or more items are unavailable or have insufficient stock. Please review your cart."
                    );
                }

                $subtotal = (float)$product["price"] * $quantity;
                $final_total += $subtotal;

                $verified_items[] = [
                    "id" => $product_id,
                    "quantity" => $quantity,
                    "price" => $product["price"],
                    "subtotal" => $subtotal
                ];
            }

            // Save the order.
            $payment_status = "pending";

            $order_stmt = $conn->prepare(
                "INSERT INTO orders
                (user_id, delivery_address, phone, total_amount,
                 payment_method, payment_status, order_status)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending')"
            );

            $order_stmt->bind_param(
                "issdss",
                $user_id,
                $delivery_address,
                $phone,
                $final_total,
                $payment_method,
                $payment_status
            );

            $order_stmt->execute();
            $order_id = $conn->insert_id;
            $order_stmt->close();

            // Save order items and reduce stock.
            foreach ($verified_items as $item) {

                $item_stmt = $conn->prepare(
                    "INSERT INTO order_items
                    (order_id, product_id, quantity, price, subtotal)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $item_stmt->bind_param(
                    "iiidd",
                    $order_id,
                    $item["id"],
                    $item["quantity"],
                    $item["price"],
                    $item["subtotal"]
                );

                $item_stmt->execute();
                $item_stmt->close();

                $stock_update = $conn->prepare(
                    "UPDATE products SET stock = stock - ? WHERE id = ?"
                );

                $stock_update->bind_param(
                    "ii",
                    $item["quantity"],
                    $item["id"]
                );

                $stock_update->execute();
                $stock_update->close();
            }

            $conn->commit();

            $_SESSION["cart"] = [];

            header("Location: order_success.php?order_id=" . $order_id);
            exit;

        } catch (Exception $e) {

            $conn->rollback();
            $message = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout | REDBITE</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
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
}

.logo {
    font-size: 30px;
    font-weight: bold;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 20px;
    font-weight: bold;
}

.page-title {
    background: #a80e14;
    color: white;
    text-align: center;
    padding: 40px 20px;
}

.checkout-container {
    width: 90%;
    max-width: 1000px;
    margin: 40px auto;
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 25px;
}

.checkout-box,
.order-box {
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

h2 {
    color: #d71920;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, textarea, select {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

textarea {
    height: 100px;
    resize: vertical;
}

.order-item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
}

.total {
    display: flex;
    justify-content: space-between;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 2px solid #d71920;
    font-size: 22px;
    font-weight: bold;
}

.place-order {
    width: 100%;
    background: #d71920;
    color: white;
    border: none;
    padding: 16px;
    font-size: 17px;
    font-weight: bold;
    border-radius: 5px;
    cursor: pointer;
    margin-top: 20px;
}

.place-order:hover {
    background: #a80e14;
}

.message {
    background: #f8d7da;
    color: #721c24;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.back-link {
    display: inline-block;
    margin-top: 20px;
    color: #d71920;
    text-decoration: none;
    font-weight: bold;
}

footer {
    background: #222;
    color: white;
    text-align: center;
    padding: 25px;
    margin-top: 50px;
}

footer h2 {
    color: #ff3038;
    margin-bottom: 10px;
}

@media(max-width: 750px) {
    .checkout-container {
        grid-template-columns: 1fr;
    }

    header {
        flex-direction: column;
        gap: 15px;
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
    </nav>
</header>

<section class="page-title">
    <h1>CHECKOUT</h1>
    <p>Complete your delivery information and place your order.</p>
</section>

<div class="checkout-container">

    <div class="checkout-box">

        <h2>Delivery Information</h2>

        <?php if ($message !== ""): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="checkout.php">

            <div class="form-group">
                <label>Full Name</label>
                <input
                    type="text"
                    value="<?php echo htmlspecialchars($user["full_name"]); ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Delivery Address</label>
                <textarea name="delivery_address" required><?php
                    echo htmlspecialchars($_POST["delivery_address"] ?? $user["address"]);
                ?></textarea>
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input
                    type="tel"
                    name="phone"
                    value="<?php echo htmlspecialchars($_POST["phone"] ?? $user["phone"]); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Payment Method</label>

                <select name="payment_method" required>
                    <option value="">Choose payment method</option>

                    <option value="cash_on_delivery"
                        <?php echo (($_POST["payment_method"] ?? "") === "cash_on_delivery") ? "selected" : ""; ?>>
                        Cash on Delivery
                    </option>

                    <option value="mpesa"
                        <?php echo (($_POST["payment_method"] ?? "") === "mpesa") ? "selected" : ""; ?>>
                        M-Pesa
                    </option>
                </select>
            </div>

            <button type="submit" class="place-order">
                PLACE ORDER
            </button>

        </form>

        <a href="cart.php" class="back-link">← Return to Cart</a>

    </div>

    <div class="order-box">

        <h2>Your Order Summary</h2>

        <?php foreach ($cart_items as $item): ?>

            <div class="order-item">

                <div>
                    <strong><?php echo htmlspecialchars($item["name"]); ?></strong>
                    <p>Quantity: <?php echo $item["quantity"]; ?></p>
                </div>

                <strong>
                    KSh <?php echo number_format($item["subtotal"], 2); ?>
                </strong>

            </div>

        <?php endforeach; ?>

        <div class="total">
            <span>Total</span>
            <span>KSh <?php echo number_format($total, 2); ?></span>
        </div>

        <p style="margin-top:20px; color:#666; font-size:14px;">
            Your order will be saved after you click Place Order.
        </p>

    </div>

</div>

<footer>
    <h2>REDBITE</h2>
    <p>Good Food. Great Taste. Every Bite!</p>
    <p>&copy; 2026 REDBITE. All Rights Reserved.</p>
</footer>

</body>
</html>