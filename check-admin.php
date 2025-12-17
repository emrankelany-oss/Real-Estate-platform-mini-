<?php
require_once 'includes/config.php';

echo "<h2>Admin Users in Database:</h2>";

$result = $conn->query("SELECT * FROM admin_users");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "ID: " . $row['id'] . "<br>";
        echo "Username: " . $row['username'] . "<br>";
        echo "Password Hash: " . $row['password'] . "<br>";
        echo "<hr>";
    }
} else {
    echo "No admin users found!<br>";
}

echo "<h2>Test Password Verification:</h2>";

$test_password = 'IYAD0000';
$result = $conn->query("SELECT * FROM admin_users WHERE username = 'admin'");

if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    $stored_hash = $admin['password'];
    
    echo "Stored hash: " . $stored_hash . "<br>";
    echo "Testing password: " . $test_password . "<br>";
    
    if (password_verify($test_password, $stored_hash)) {
        echo "✅ Password verification SUCCESS!<br>";
    } else {
        echo "❌ Password verification FAILED!<br>";
        
        // Create new hash
        $new_hash = password_hash($test_password, PASSWORD_DEFAULT);
        echo "<br>New hash generated: " . $new_hash . "<br>";
        
        // Update it
        $conn->query("UPDATE admin_users SET password = '$new_hash' WHERE username = 'admin'");
        echo "✅ Password updated in database!<br>";
        echo "<br><a href='admin/login.php'>Try logging in now</a>";
    }
} else {
    echo "❌ Admin user not found!<br>";
    
    // Create admin user
    $new_hash = password_hash($test_password, PASSWORD_DEFAULT);
    $conn->query("INSERT INTO admin_users (username, password) VALUES ('admin', '$new_hash')");
    echo "✅ Admin user created!<br>";
    echo "<br><a href='admin/login.php'>Try logging in now</a>";
}
?>