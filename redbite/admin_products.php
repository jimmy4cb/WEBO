<?php
session_start();
require_once "db.php";

// Protect the page: administrators only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";
$error = "";

// DELETE PRODUCT
if (isset($_GET["delete"]) && is_numeric($_GET["delete"])) {

    $product_id = (int) $_GET["delete"];

    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);

    if ($stmt->execute()) {
        $message = "Product deleted successfully.";
    } else {
        $error = "Unable to delete product.";
    }

    $stmt->close();
}

// ADD OR UPDATE PRODUCT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_product"])) {

    $product_id = (int) ($_POST["product_id"] ?? 0);
    $product_name = trim($_POST["product_name"]);
    $description = trim($_POST["description"]);
    $category_id = (int) $_POST["category_id"];
    $price = (float) $_POST["price"];
    $image = trim($_POST["image"]);
    $stock = (int) $_POST["stock"];
    $status = $_POST["status"];

    if (
        $product_name === "" ||
        $price <= 0 ||
        $stock < 0 ||
        !in_array($status, ["available", "unavailable"])
    ) {
        $error = "Please enter valid product details.";
    } else {

        // Check that the selected category exists
        $check = $conn->prepare(
            "SELECT id FROM categories WHERE id = ?"
        );
        $check->bind_param("i", $category_id);
        $check->execute();
        $category_exists = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$category_exists) {
            $error = "Please select a valid food category.";
        } elseif ($product_id > 0) {

            $stmt = $conn->prepare("
                UPDATE products
                SET category_id = ?, product_name = ?,
                    description = ?, price = ?, image = ?,
                    stock = ?, status = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "issdsisi",
                $category_id,
                $product_name,
                $description,
                $price,
                $image,
                $stock,
                $status,
                $product_id
            );

            if ($stmt->execute()) {
                $message = "Product updated successfully.";
            } else {
                $error = "Unable to update product.";
            }

            $stmt->close();

        } else {

            $stmt = $conn->prepare("
                INSERT INTO products
                (category_id, product_name, description,
                 price, image, stock, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "issdsis",
                $category_id,
                $product_name,
                $description,
                $price,
                $image,
                $stock,
                $status
            );

            if ($stmt->execute()) {
                $message = "New product added successfully.";
            } else {
                $error = "Unable to add product.";
            }

            $stmt->close();
        }
    }
}

// GET PRODUCT FOR EDITING
$edit_product = null;

if (isset($_GET["edit"]) && is_numeric($_GET["edit"])) {

    $product_id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $edit_product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// GET CATEGORIES
$categories = $conn->query(
    "SELECT * FROM categories ORDER BY category_name"
);

// GET ALL PRODUCTS
$products = $conn->query("
    SELECT products.*, categories.category_name
    FROM products
    LEFT JOIN categories
    ON products.category_id = categories.id
    ORDER BY products.id DESC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Products - REDBITE</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f4f4;
    color: #333;
}

header {
    background: #c40000;
    color: white;
    padding: 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

header a {
    background: white;
    color: #c40000;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 20px;
}

h2 {
    color: #c40000;
    margin-bottom: 20px;
}

.form-box,
.products-box {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input,
select,
textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

textarea {
    resize: vertical;
    min-height: 80px;
}

.full {
    grid-column: 1 / -1;
}

button {
    background: #c40000;
    color: white;
    padding: 13px 22px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}

button:hover {
    background: #900000;
}

.cancel {
    display: inline-block;
    background: #555;
    color: white;
    padding: 13px 20px;
    text-decoration: none;
    border-radius: 5px;
    margin-left: 8px;
}

.message {
    background: #d4edda;
    color: #155724;
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th,
td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #c40000;
    color: white;
}

.product-image {
    width: 65px;
    height: 55px;
    object-fit: cover;
    border-radius: 5px;
}

.edit {
    background: #198754;
    color: white;
    padding: 8px 12px;
    text-decoration: none;
    border-radius: 4px;
}

.delete {
    background: #c40000;
    color: white;
    padding: 8px 12px;
    text-decoration: none;
    border-radius: 4px;
}

footer {
    background: #222;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 40px;
}

@media(max-width: 650px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }

}

</style>

</head>

<body>

<header>

    <div>
        <h1>REDBITE ADMIN</h1>
        <p>Food Product Management</p>
    </div>

    <a href="admin_dashboard.php">Back to Dashboard</a>

</header>

<div class="container">

    <?php if ($message): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="form-box">

        <h2>
            <?php echo $edit_product ? "Edit Food Product" : "Add New Food Product"; ?>
        </h2>

        <form method="POST" action="admin_products.php">

            <input type="hidden" name="product_id"
            value="<?php echo $edit_product ? (int)$edit_product["id"] : 0; ?>">

            <div class="form-grid">

                <div>
                    <label>Food Name</label>

                    <input type="text"
                    name="product_name"
                    value="<?php echo htmlspecialchars($edit_product["product_name"] ?? ""); ?>"
                    required>
                </div>

                <div>
                    <label>Food Category</label>

                    <select name="category_id" required>

                        <option value="">Select Category</option>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <option value="<?php echo $category["id"]; ?>"
                            <?php
                            if (
                                $edit_product &&
                                $edit_product["category_id"] == $category["id"]
                            ) {
                                echo "selected";
                            }
                            ?>>

                                <?php echo htmlspecialchars($category["category_name"]); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="full">
                    <label>Food Description</label>

                    <textarea name="description"><?php
                        echo htmlspecialchars($edit_product["description"] ?? "");
                    ?></textarea>
                </div>

                <div>
                    <label>Price (KSh)</label>

                    <input type="number"
                    name="price"
                    min="1"
                    step="0.01"
                    value="<?php echo htmlspecialchars($edit_product["price"] ?? ""); ?>"
                    required>
                </div>

                <div>
                    <label>Image Filename</label>

                    <input type="text"
                    name="image"
                    placeholder="Example: burger.jpg"
                    value="<?php echo htmlspecialchars($edit_product["image"] ?? ""); ?>">
                </div>

                <div>
                    <label>Available Stock</label>

                    <input type="number"
                    name="stock"
                    min="0"
                    value="<?php echo htmlspecialchars($edit_product["stock"] ?? "0"); ?>"
                    required>
                </div>

                <div>
                    <label>Product Status</label>

                    <select name="status">

                        <option value="available"
                        <?php
                        if (!$edit_product || $edit_product["status"] === "available") {
                            echo "selected";
                        }
                        ?>>
                            Available
                        </option>

                        <option value="unavailable"
                        <?php
                        if ($edit_product && $edit_product["status"] === "unavailable") {
                            echo "selected";
                        }
                        ?>>
                            Unavailable
                        </option>

                    </select>
                </div>

                <div class="full">

                    <button type="submit" name="save_product">
                        <?php echo $edit_product ? "Update Product" : "Add Product"; ?>
                    </button>

                    <?php if ($edit_product): ?>
                        <a href="admin_products.php" class="cancel">
                            Cancel Editing
                        </a>
                    <?php endif; ?>

                </div>

            </div>

        </form>

        <p style="margin-top:15px;">
            <strong>Image instructions:</strong>
            Place your food image inside the
            <code>assets/images</code> folder and enter only its filename above.
        </p>

    </div>

    <div class="products-box">

        <h2>All Food Products</h2>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>Image</th>
                    <th>Food Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php if ($products && $products->num_rows > 0): ?>

                    <?php while ($product = $products->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php if (!empty($product["image"])): ?>

                                    <img class="product-image"
                                    src="assets/images/<?php echo rawurlencode($product["image"]); ?>"
                                    alt="Food">

                                <?php else: ?>
                                    No image
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($product["product_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($product["category_name"] ?? "Uncategorized"); ?>
                            </td>

                            <td>
                                KSh <?php echo number_format($product["price"], 2); ?>
                            </td>

                            <td>
                                <?php echo (int)$product["stock"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(ucfirst($product["status"])); ?>
                            </td>

                            <td>
                                <a class="edit"
                                href="admin_products.php?edit=<?php echo $product["id"]; ?>">
                                    Edit
                                </a>

                                <a class="delete"
                                href="admin_products.php?delete=<?php echo $product["id"]; ?>"
                                onclick="return confirm('Are you sure you want to delete this product?');">
                                    Delete
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No products found.</td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>

</div>

<footer>
    <p>&copy; <?php echo date("Y"); ?> REDBITE. All Rights Reserved.</p>
</footer>

</body>
</html>

<?php
$conn->close();
?>