<?php
session_start();
require_once "db.php";

$message = "";

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

// REMOVE ITEM
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove"])) {
    $product_id = (int)$_POST["product_id"];

    unset($_SESSION["cart"][$product_id]);

    $message = "Food item removed from your cart.";
}

// UPDATE QUANTITY
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update"])) {
    $product_id = (int)$_POST["product_id"];
    $quantity = (int)$_POST["quantity"];

    if (isset($_SESSION["cart"][$product_id])) {

        $stmt = $conn->prepare(
            "SELECT stock, status FROM products WHERE id = ?"
        );

        $stmt->bind_param("i", $product_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        $stmt->close();

        if ($quantity < 1) {
            $message = "Quantity must be at least 1.";

        } elseif (!$product || $product["status"] !== "available") {
            unset($_SESSION["cart"][$product_id]);
            $message = "This product is no longer available.";

        } elseif ($quantity > $product["stock"]) {
            $message = "Only " . $product["stock"] . " items are available.";

        } else {
            $_SESSION["cart"][$product_id]["quantity"] = $quantity;
            $message = "Cart updated successfully.";
        }
    }
}

// GET CART PRODUCTS
$cart_items = [];
$grand_total = 0;

foreach ($_SESSION["cart"] as $product_id => $item) {

    $product_id = (int)$product_id;

    $stmt = $conn->prepare(
        "SELECT id, product_name, price, image, stock, status
         FROM products
         WHERE id = ?"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $product = $result->fetch_assoc();

    $stmt->close();

    if (!$product || $product["status"] !== "available" || $product["stock"] < 1) {
        unset($_SESSION["cart"][$product_id]);
        continue;
    }

    $quantity = (int)$item["quantity"];

    if ($quantity > $product["stock"]) {
        $quantity = (int)$product["stock"];
        $_SESSION["cart"][$product_id]["quantity"] = $quantity;
    }

    $subtotal = (float)$product["price"] * $quantity;
    $grand_total += $subtotal;

    $cart_items[] = [
        "id" => $product["id"],
        "name" => $product["product_name"],
        "image" => $product["image"],
        "price" => $product["price"],
        "quantity" => $quantity,
        "subtotal" => $subtotal
    ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Shopping Cart | REDBITE</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f8f8f8;
            color: #222;
        }

        header {
            background: #d71920;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }

        .logo {
            font-size: 30px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-left: 22px;
            font-weight: bold;
        }

        nav a:hover {
            color: #ffdede;
        }

        .page-title {
            background: #a80e14;
            color: white;
            text-align: center;
            padding: 45px 20px;
        }

        .page-title h1 {
            font-size: 38px;
            margin-bottom: 10px;
        }

        .cart-container {
            width: 90%;
            max-width: 1100px;
            margin: 45px auto;
        }

        .cart-heading {
            color: #d71920;
            margin-bottom: 25px;
            font-size: 27px;
        }

        .message {
            background: #e5ffe9;
            color: #17652a;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .cart-table th {
            background: #d71920;
            color: white;
            padding: 16px;
        }

        .cart-table td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }

        .cart-table img {
            width: 85px;
            height: 75px;
            object-fit: cover;
            border-radius: 7px;
        }

        .quantity-input {
            width: 65px;
            padding: 9px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .update-btn {
            background: #333;
            color: white;
            padding: 9px 12px;
            border: none;
            cursor: pointer;
            border-radius: 4px;
        }

        .remove-btn {
            background: #d71920;
            color: white;
            padding: 9px 12px;
            border: none;
            cursor: pointer;
            border-radius: 4px;
        }

        .cart-summary {
            background: white;
            padding: 30px;
            margin-top: 25px;
            text-align: right;
            border-radius: 8px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .cart-summary h2 {
            color: #d71920;
            margin-bottom: 20px;
            font-size: 27px;
        }

        .buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            gap: 15px;
        }

        .btn {
            display: inline-block;
            padding: 14px 23px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        .continue {
            background: #333;
            color: white;
        }

        .checkout {
            background: #d71920;
            color: white;
        }

        .btn:hover {
            opacity: 0.85;
        }

        .empty-cart {
            background: white;
            text-align: center;
            padding: 65px 20px;
            border-radius: 10px;
        }

        .empty-cart h2 {
            color: #d71920;
            margin-bottom: 15px;
        }

        .empty-cart p {
            margin-bottom: 25px;
            color: #666;
        }

        footer {
            background: #222;
            color: white;
            text-align: center;
            padding: 30px;
            margin-top: 60px;
        }

        footer h2 {
            color: #ff3038;
            margin-bottom: 10px;
        }

        footer p {
            margin-top: 10px;
            color: #ddd;
        }

        @media(max-width: 768px) {
            header {
                flex-direction: column;
                gap: 18px;
            }

            nav {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 12px;
            }

            nav a {
                margin: 0;
            }

            .cart-container {
                overflow-x: auto;
            }

            .cart-table {
                min-width: 700px;
                font-size: 12px;
            }

            .cart-table th,
            .cart-table td {
                padding: 8px 4px;
            }

            .cart-table img {
                width: 45px;
                height: 45px;
            }

            .buttons {
                flex-direction: column;
            }

            .cart-summary {
                text-align: center;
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
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    </nav>

</header>

<section class="page-title">
    <h1>MY SHOPPING CART</h1>
    <p>Review your delicious selections before checkout.</p>
</section>

<div class="cart-container">

    <h2 class="cart-heading">YOUR SELECTED MEALS</h2>

    <?php if ($message !== ""): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <?php if (!empty($cart_items)): ?>

        <table class="cart-table">

            <thead>
                <tr>
                    <th>Food</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($cart_items as $item): ?>

                    <tr>

                        <td>
                            <img
                                src="assets/images/<?php echo htmlspecialchars($item["image"]); ?>"
                                alt="<?php echo htmlspecialchars($item["name"]); ?>"
                            >
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item["name"]); ?>
                        </td>

                        <td>
                            KSh <?php echo number_format($item["price"], 2); ?>
                        </td>

                        <td>

                            <form method="POST" action="cart.php">

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?php echo (int)$item["id"]; ?>"
                                >

                                <input
                                    type="number"
                                    name="quantity"
                                    value="<?php echo (int)$item["quantity"]; ?>"
                                    min="1"
                                    class="quantity-input"
                                    required
                                >

                                <button
                                    type="submit"
                                    name="update"
                                    class="update-btn"
                                >
                                    Update
                                </button>

                            </form>

                        </td>

                        <td>
                            KSh <?php echo number_format($item["subtotal"], 2); ?>
                        </td>

                        <td>

                            <form method="POST" action="cart.php">

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?php echo (int)$item["id"]; ?>"
                                >

                                <button
                                    type="submit"
                                    name="remove"
                                    class="remove-btn"
                                    onclick="return confirm('Remove this food item?')"
                                >
                                    Remove
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

        <div class="cart-summary">

            <h2>
                TOTAL: KSh <?php echo number_format($grand_total, 2); ?>
            </h2>

            <p>
                Delivery charges, if applicable, will be calculated at checkout.
            </p>

            <div class="buttons">

                <a href="menu.php" class="btn continue">
                    CONTINUE SHOPPING
                </a>

                <a href="checkout.php" class="btn checkout">
                    PROCEED TO CHECKOUT
                </a>

            </div>

        </div>

    <?php else: ?>

        <div class="empty-cart">

            <h2>Your Cart Is Empty!</h2>

            <p>You haven't added any delicious meals yet.</p>

            <a href="menu.php" class="btn checkout">
                EXPLORE OUR MENU
            </a>

        </div>

    <?php endif; ?>

</div>

<footer>

    <h2>REDBITE</h2>

    <p>Good Food. Great Taste. Every Bite!</p>

    <p>&copy; 2026 REDBITE. All Rights Reserved.</p>

</footer>

</body>
</html>