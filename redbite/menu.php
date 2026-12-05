<?php
session_start();
require_once "db.php";

$message = "";

// ADD PRODUCT TO CART
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add_to_cart"])) {

    $product_id = (int)$_POST["product_id"];
    $quantity = max(1, (int)($_POST["quantity"] ?? 1));

    $stmt = $conn->prepare(
        "SELECT id, product_name, price, image, stock
         FROM products
         WHERE id = ? AND status = 'available'"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($product = $result->fetch_assoc()) {

        if ($product["stock"] < 1) {
            $message = "Sorry, this product is out of stock.";

        } else {

            if (!isset($_SESSION["cart"])) {
                $_SESSION["cart"] = [];
            }

            $current_quantity = $_SESSION["cart"][$product_id]["quantity"] ?? 0;

            if (($current_quantity + $quantity) > $product["stock"]) {

                $message = "Sorry, the available stock is not enough.";

            } else {

                $_SESSION["cart"][$product_id] = [
                    "id" => $product["id"],
                    "name" => $product["product_name"],
                    "price" => $product["price"],
                    "image" => $product["image"],
                    "quantity" => $current_quantity + $quantity
                ];

                $message = $product["product_name"] . " added to your cart successfully!";
            }
        }

    } else {
        $message = "Product not found.";
    }

    $stmt->close();
}

// GET FOOD CATEGORIES
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");

// GET AVAILABLE FOOD PRODUCTS
$products = $conn->query(
    "SELECT products.*, categories.category_name
     FROM products
     LEFT JOIN categories
     ON products.category_id = categories.id
     WHERE products.status = 'available'
     AND products.stock > 0
     ORDER BY products.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Our Menu | REDBITE</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #fafafa;
    color: #222;
}

/* HEADER */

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

/* PAGE BANNER */

.banner {
    background: #a80e14;
    color: white;
    text-align: center;
    padding: 55px 20px;
}

.banner h1 {
    font-size: 42px;
    margin-bottom: 12px;
}

.banner p {
    font-size: 17px;
}

/* CATEGORY SECTION */

.category-section {
    padding: 35px 7%;
    text-align: center;
}

.category-section h2 {
    color: #d71920;
    margin-bottom: 20px;
}

.category-list {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 15px;
}

.category-item {
    background: white;
    padding: 13px 24px;
    border: 1px solid #ddd;
    border-radius: 25px;
    font-weight: bold;
    color: #d71920;
}

/* MENU */

.menu-container {
    padding: 35px 7% 70px;
}

.menu-heading {
    text-align: center;
    margin-bottom: 35px;
}

.menu-heading h2 {
    color: #d71920;
    font-size: 32px;
    margin-bottom: 10px;
}

.food-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 28px;
}

.food-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.09);
    transition: 0.3s;
}

.food-card:hover {
    transform: translateY(-7px);
}

.food-card img {
    width: 100%;
    height: 210px;
    object-fit: cover;
}

.food-details {
    padding: 20px;
}

.food-details h3 {
    font-size: 19px;
    margin-bottom: 10px;
}

.category-name {
    color: #d71920;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 10px;
}

.description {
    color: #666;
    font-size: 14px;
    line-height: 1.5;
    min-height: 42px;
}

.price {
    color: #d71920;
    font-size: 21px;
    font-weight: bold;
    margin: 15px 0;
}

.quantity {
    width: 65px;
    padding: 9px;
    border: 1px solid #ddd;
    border-radius: 5px;
}

.add-btn {
    background: #d71920;
    color: white;
    border: none;
    padding: 11px 17px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}

.add-btn:hover {
    background: #a80e14;
}

.message {
    background: #e4ffe9;
    color: #17652a;
    padding: 15px;
    margin: 20px auto;
    max-width: 800px;
    text-align: center;
    border-radius: 5px;
}

/* FOOTER */

footer {
    background: #222;
    color: white;
    padding: 35px;
    text-align: center;
}

footer h2 {
    color: #ff3038;
    margin-bottom: 10px;
}

footer p {
    margin-top: 10px;
    color: #ddd;
}

/* MOBILE */

@media(max-width: 768px) {

    header {
        flex-direction: column;
        gap: 18px;
    }

    nav {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 15px;
    }

    nav a {
        margin: 0;
    }

    .banner h1 {
        font-size: 30px;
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

<section class="banner">

    <h1>EXPLORE OUR MENU</h1>

    <p>Discover delicious meals prepared just for you!</p>

</section>

<section class="category-section">

    <h2>FOOD CATEGORIES</h2>

    <div class="category-list">

        <?php while ($category = $categories->fetch_assoc()): ?>

            <div class="category-item">

                <?php echo htmlspecialchars($category["category_name"]); ?>

            </div>

        <?php endwhile; ?>

    </div>

</section>

<section class="menu-container">

    <div class="menu-heading">

        <h2>OUR DELICIOUS MEALS</h2>

        <p>Choose your favourite meal and add it to your cart.</p>

    </div>

    <?php if ($message != ""): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <div class="food-grid">

        <?php if ($products && $products->num_rows > 0): ?>

            <?php while ($food = $products->fetch_assoc()): ?>

                <div class="food-card">

                    <img
                        src="assets/images/<?php echo htmlspecialchars($food['image']); ?>"
                        alt="<?php echo htmlspecialchars($food['product_name']); ?>"
                    >

                    <div class="food-details">

                        <div class="category-name">
                            <?php echo htmlspecialchars($food["category_name"] ?? "Other"); ?>
                        </div>

                        <h3>
                            <?php echo htmlspecialchars($food["product_name"]); ?>
                        </h3>

                        <p class="description">
                            <?php echo htmlspecialchars($food["description"]); ?>
                        </p>

                        <div class="price">
                            KSh <?php echo number_format($food["price"], 2); ?>
                        </div>

                        <form method="POST" action="menu.php">

                            <input
                                type="hidden"
                                name="product_id"
                                value="<?php echo $food['id']; ?>"
                            >

                            <input
                                type="number"
                                name="quantity"
                                value="1"
                                min="1"
                                max="<?php echo (int)$food['stock']; ?>"
                                class="quantity"
                            >

                            <button
                                type="submit"
                                name="add_to_cart"
                                class="add-btn"
                            >
                                ADD TO CART
                            </button>

                        </form>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No food products are currently available.</p>

        <?php endif; ?>

    </div>

</section>

<footer>

    <h2>REDBITE</h2>

    <p>Good Food. Great Taste. Every Bite!</p>

    <p>&copy; 2026 REDBITE. All Rights Reserved.</p>

</footer>

</body>
</html>