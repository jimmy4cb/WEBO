<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";
$edit_category = null;

// Add category
if (isset($_POST["add_category"])) {
    $name = trim($_POST["category_name"]);
    $description = trim($_POST["description"]);

    if ($name !== "") {
        $stmt = $conn->prepare(
            "INSERT INTO categories (category_name, description) VALUES (?, ?)"
        );
        $stmt->bind_param("ss", $name, $description);

        if ($stmt->execute()) {
            $message = "Category added successfully!";
        } else {
            $message = "Could not add category. It may already exist.";
        }
    } else {
        $message = "Please enter a category name.";
    }
}

// Update category
if (isset($_POST["update_category"])) {
    $id = (int) $_POST["category_id"];
    $name = trim($_POST["category_name"]);
    $description = trim($_POST["description"]);

    if ($name !== "") {
        $stmt = $conn->prepare(
            "UPDATE categories SET category_name = ?, description = ? WHERE id = ?"
        );
        $stmt->bind_param("ssi", $name, $description, $id);

        if ($stmt->execute()) {
            $message = "Category updated successfully!";
        } else {
            $message = "Could not update category.";
        }
    }
}

// Delete category
if (isset($_GET["delete"])) {
    $id = (int) $_GET["delete"];

    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: admin_categories.php?deleted=1");
        exit();
    } else {
        $message = "Could not delete category.";
    }
}

if (isset($_GET["deleted"])) {
    $message = "Category deleted successfully!";
}

// Load category for editing
if (isset($_GET["edit"])) {
    $id = (int) $_GET["edit"];

    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $edit_category = $stmt->get_result()->fetch_assoc();
}

// Get all categories
$categories = $conn->query(
    "SELECT * FROM categories ORDER BY category_name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Categories | REDBITE</title>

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

header a {
    color: white;
    text-decoration: none;
    margin-left: 15px;
    font-weight: bold;
}

.container {
    width: 90%;
    max-width: 1100px;
    margin: 35px auto;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

h2 {
    color: #c90000;
    margin-top: 0;
}

input, textarea {
    width: 100%;
    padding: 12px;
    margin: 8px 0 15px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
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
    background: #990000;
}

.cancel {
    color: #c90000;
    margin-left: 12px;
    text-decoration: none;
}

.message {
    background: #e8ffe8;
    color: #176b17;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 5px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #c90000;
    color: white;
}

.edit {
    color: #c90000;
    font-weight: bold;
    text-decoration: none;
    margin-right: 12px;
}

.delete {
    color: #b00000;
    font-weight: bold;
    text-decoration: none;
}

@media(max-width: 650px) {
    .container {
        width: 95%;
    }

    .card {
        padding: 15px;
        overflow-x: auto;
    }

    header {
        padding: 18px;
    }
}
</style>
</head>

<body>

<header>
    <h1>REDBITE Admin</h1>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_products.php">Products</a>
        <a href="admin_orders.php">Orders</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <h2>Category Management</h2>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <?php if ($edit_category): ?>

            <h2>Edit Category</h2>

            <form method="POST">
                <input type="hidden" name="category_id"
                       value="<?php echo $edit_category['id']; ?>">

                <label>Category Name</label>
                <input type="text" name="category_name"
                       value="<?php echo htmlspecialchars($edit_category['category_name']); ?>"
                       required>

                <label>Description</label>
                <textarea name="description" rows="4"><?php
                    echo htmlspecialchars($edit_category['description'] ?? '');
                ?></textarea>

                <button type="submit" name="update_category">
                    Update Category
                </button>

                <a class="cancel" href="admin_categories.php">Cancel</a>
            </form>

        <?php else: ?>

            <h2>Add New Category</h2>

            <form method="POST">
                <label>Category Name</label>
                <input type="text" name="category_name"
                       placeholder="Example: Chicken" required>

                <label>Description</label>
                <textarea name="description" rows="4"
                          placeholder="Describe this category"></textarea>

                <button type="submit" name="add_category">
                    Add Category
                </button>
            </form>

        <?php endif; ?>

    </div>

    <div class="card">
        <h2>Existing Categories</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($categories && $categories->num_rows > 0): ?>

                <?php while ($category = $categories->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $category["id"]; ?></td>

                        <td>
                            <?php echo htmlspecialchars($category["category_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($category["description"] ?? ""); ?>
                        </td>

                        <td>
                            <a class="edit"
                               href="admin_categories.php?edit=<?php echo $category['id']; ?>">
                                Edit
                            </a>

                            <a class="delete"
                               href="admin_categories.php?delete=<?php echo $category['id']; ?>"
                               onclick="return confirm('Are you sure you want to delete this category?');">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">No categories found.</td>
                </tr>

            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>