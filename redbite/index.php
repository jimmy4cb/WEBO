<?php
session_start();
require_once "db.php";

$logged_in = isset($_SESSION["user_id"]);
$role = $_SESSION["role"] ?? "";
$name = $_SESSION["full_name"] ?? "";

// Fetch only three featured meals
$products = $conn->query("
    SELECT * FROM products
    WHERE status = 'available'
    ORDER BY created_at DESC
    LIMIT 3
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

<title>REDBITE | Delicious Food Delivered</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: white;
    color: #333;
}

/* NAVIGATION */

header {
    background: #b80000;
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 32px;
    font-weight: bold;
    letter-spacing: 2px;
}

nav {
    display: flex;
    flex-wrap: wrap;
    gap: 17px;
}

nav a {
    color: white;
    text-decoration: none;
    font-weight: bold;
}

nav a:hover {
    color: #ffd6d6;
}

.welcome {
    background: #fff0f0;
    color: #b80000;
    padding: 12px 6%;
    font-weight: bold;
}

/* HERO */

.hero {
    min-height: 500px;

    background:
        linear-gradient(rgba(0,0,0,0.55), rgba(0,0,0,0.55)),
        url('assets/images/hero-chicken.jpg');

    background-size: cover;
    background-position: center;

    display: flex;
    align-items: center;
    padding: 60px 8%;
    color: white;
}

.hero-content {
    max-width: 650px;
}

.hero h1 {
    font-size: 52px;
    margin-bottom: 20px;
}

.hero p {
    font-size: 19px;
    line-height: 1.8;
    margin-bottom: 30px;
}

.btn {
    display: inline-block;
    background: #e60000;
    color: white;
    padding: 15px 30px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
    transition: 0.3s;
}

.btn:hover {
    background: #900000;
}

/* FEATURED MEALS */

.featured {
    padding: 60px 7%;
    text-align: center;
}

.section-title {
    color: #b80000;
    font-size: 32px;
    margin-bottom: 12px;
}

.section-description {
    color: #777;
    margin-bottom: 35px;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 25px;
}

.product-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(0,0,0,0.1);
    transition: 0.3s;
    text-align: left;
}

.product-card:hover {
    transform: translateY(-5px);
}

.product-card img {
    width: 100%;
    height: 210px;
    object-fit: cover;
}

.product-info {
    padding: 20px;
}

.product-info h3 {
    color: #b80000;
    margin-bottom: 12px;
}

.product-info p {
    color: #666;
    line-height: 1.5;
    margin-bottom: 12px;
}

.price {
    color: #b80000;
    font-size: 20px;
    font-weight: bold;
    margin-bottom: 18px;
}

.menu-button {
    text-align: center;
    margin-top: 35px;
}

/* SPECIAL OFFER */

.offer {
    background: #b80000;
    color: white;
    text-align: center;
    padding: 65px 20px;
}

.offer h2 {
    font-size: 34px;
    margin-bottom: 18px;
}

.offer p {
    font-size: 18px;
    margin-bottom: 25px;
    line-height: 1.7;
}

.offer .btn {
    background: white;
    color: #b80000;
}

.offer .btn:hover {
    background: #ffe0e0;
}

/* WHY CHOOSE US */

.why-us {
    padding: 60px 7%;
    background: #fff5f5;
    text-align: center;
}

.features {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 25px;
    margin-top: 35px;
}

.feature-card {
    background: white;
    padding: 30px 20px;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
}

.feature-card h3 {
    color: #b80000;
    margin-bottom: 12px;
}

.feature-card p {
    color: #666;
    line-height: 1.6;
}

/* FOOTER */

footer {
    background: #222;
    color: white;
    padding: 40px 7%;
}

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 25px;
}

footer h3 {
    color: #ff5555;
    margin-bottom: 15px;
}

footer p {
    line-height: 1.8;
}

footer a {
    display: block;
    color: white;
    text-decoration: none;
    margin-bottom: 10px;
}

footer a:hover {
    color: #ff7777;
}

.copyright {
    text-align: center;
    border-top: 1px solid #555;
    padding-top: 20px;
    margin-top: 30px;
}

/* MOBILE */

@media(max-width: 650px) {

    header {
        flex-direction: column;
    }

    nav {
        justify-content: center;
    }

    .hero h1 {
        font-size: 36px;
    }

}

</style>

</head>

<body>

<!-- NAVIGATION -->

<header>

    <div class="logo">REDBITE</div>

    <nav>

        <a href="index.php">Home</a>

        <a href="menu.php">Our Menu</a>

        <a href="cart.php">My Cart</a>

        <?php if (!$logged_in): ?>

            <a href="login.php">Login</a>
            <a href="register.php">Register</a>

        <?php elseif ($role === "admin"): ?>

            <a href="admin_dashboard.php">Admin Dashboard</a>
            <a href="admin_profile.php">My Profile</a>
            <a href="logout.php">Logout</a>

        <?php else: ?>

            <a href="customer_dashboard.php">My Dashboard</a>
            <a href="my_orders.php">My Orders</a>
            <a href="reviews.php">Reviews</a>
            <a href="logout.php">Logout</a>

        <?php endif; ?>

        <a href="contact.php">Contact Us</a>

    </nav>

</header>

<?php if ($logged_in): ?>

<div class="welcome">
    Welcome back, <?php echo clean($name); ?>!
</div>

<?php endif; ?>


<!-- HERO SECTION -->

<section class="hero">

    <div class="hero-content">

        <h1>Good Food. Great Taste. REDBITE!</h1>

        <p>
            Discover delicious meals made to satisfy your cravings.
            From crispy chicken to tasty burgers, enjoy your
            favourites with convenient online ordering.
        </p>

        <a href="menu.php" class="btn">ORDER NOW</a>

    </div>

</section>


<!-- FEATURED MEALS -->

<section class="featured">

    <h2 class="section-title">Our Featured Meals</h2>

    <p class="section-description">
        A taste of what makes REDBITE special.
    </p>

    <div class="product-grid">

        <?php if ($products && $products->num_rows > 0): ?>

            <?php while ($product = $products->fetch_assoc()): ?>

                <div class="product-card">

                    <img
                        src="assets/images/<?php echo rawurlencode(basename($product["image"])); ?>"
                        alt="<?php echo clean($product["product_name"]); ?>"
                    >

                    <div class="product-info">

                        <h3>
                            <?php echo clean($product["product_name"]); ?>
                        </h3>

                        <p>
                            <?php echo clean($product["description"]); ?>
                        </p>

                        <div class="price">
                            KSh <?php echo number_format((float)$product["price"], 2); ?>
                        </div>

                        <a href="menu.php" class="btn">Order Now</a>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No featured meals available at the moment.</p>

        <?php endif; ?>

    </div>

    <div class="menu-button">

        <a href="menu.php" class="btn">EXPLORE FULL MENU</a>

    </div>

</section>


<!-- SPECIAL OFFER -->

<section class="offer">

    <h2>Feeling Hungry?</h2>

    <p>
        Your favourite meals are just a few clicks away.
        Order today and enjoy delicious food from REDBITE!
    </p>

    <a href="menu.php" class="btn">START ORDERING</a>

</section>


<!-- WHY CHOOSE REDBITE -->

<section class="why-us">

    <h2 class="section-title">Why Choose REDBITE?</h2>

    <p class="section-description">
        We make ordering your favourite food simple and enjoyable.
    </p>

    <div class="features">

        <div class="feature-card">

            <h3>Delicious Meals</h3>

            <p>
                Enjoy a variety of tasty meals prepared to satisfy your cravings.
            </p>

        </div>

        <div class="feature-card">

            <h3>Easy Ordering</h3>

            <p>
                Browse our menu, add your favourites to the cart and place your order easily.
            </p>

        </div>

        <div class="feature-card">

            <h3>Customer Care</h3>

            <p>
                Your satisfaction matters to us. We value your feedback and support.
            </p>

        </div>

    </div>

</section>


<!-- FOOTER -->

<footer>

    <div class="footer-content">

        <div>

            <h3>REDBITE</h3>

            <p>
                Delicious food, excellent service
                and convenient online ordering.
            </p>

        </div>

        <div>

            <h3>Quick Links</h3>

            <a href="index.php">Home</a>
            <a href="menu.php">Our Menu</a>
            <a href="cart.php">My Cart</a>
            <a href="reviews.php">Customer Reviews</a>

        </div>

        <div>

            <h3>Customer Support</h3>

            <a href="contact.php">Contact Us</a>
            <a href="my_orders.php">My Orders</a>
            <a href="login.php">Customer Login</a>

        </div>

        <div>

            <h3>Contact Information</h3>

            <p>HAJIRAH SAIDI</p>
            <p>Email: saidihajirah91@gmail.com</p>
            <p>Phone: 0713578360</p>

        </div>

    </div>

    <div class="copyright">

        <p>
            &copy; <?php echo date("Y"); ?>
            REDBITE. All Rights Reserved.
        </p>

        <p>Delicious Food, Delivered With Love!</p>

    </div>

</footer>

</body>
</html>