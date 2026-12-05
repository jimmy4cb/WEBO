<?php
session_start();

echo "<h2>REDBITE Session Test</h2>";

echo "User ID: ";
echo $_SESSION["user_id"] ?? "Not set";

echo "<br><br>";

echo "Full Name: ";
echo $_SESSION["full_name"] ?? "Not set";

echo "<br><br>";

echo "User Role: ";
echo $_SESSION["role"] ?? "Not set";

echo "<br><br>";

echo "Email: ";
echo $_SESSION["email"] ?? "Not set";
?>