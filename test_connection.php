<?php
/**
 * MySQL Connection Test Script
 * Run this to find the correct password for your MySQL installation
 */

echo "<h2>MySQL Connection Test</h2>";
echo "<style>body{font-family:Arial;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>";

$host = 'localhost';
$user = 'root';
$database = 'careplus_db';

// Test different passwords
$passwords_to_test = [
    '' => 'Empty password',
    'root' => 'Password: root',
    'password' => 'Password: password', 
    'admin' => 'Password: admin',
    'mysql' => 'Password: mysql',
    '123456' => 'Password: 123456',
    'xampp' => 'Password: xampp'
];

echo "<p class='info'>Testing connection to MySQL server...</p>";

foreach ($passwords_to_test as $password => $description) {
    echo "<p>Testing $description... ";
    
    try {
        $conn = new mysqli($host, $user, $password);
        
        if ($conn->connect_error) {
            echo "<span class='error'>✗ Failed: " . $conn->connect_error . "</span></p>";
        } else {
            echo "<span class='success'>✓ SUCCESS!</span></p>";
            
            // Test creating database
            echo "<p class='info'>Creating database '$database'... ";
            if ($conn->query("CREATE DATABASE IF NOT EXISTS $database")) {
                echo "<span class='success'>✓ Success</span></p>";
            } else {
                echo "<span class='error'>✗ Failed: " . $conn->error . "</span></p>";
            }
            
            echo "<div style='background:#d4edda; padding:15px; margin:20px 0; border-radius:5px;'>";
            echo "<h3>✓ Connection Successful!</h3>";
            echo "<p><strong>Use this configuration in your database.php:</strong></p>";
            echo "<code>";
            echo "define('DB_HOST', 'localhost');<br>";
            echo "define('DB_USER', 'root');<br>";
            echo "define('DB_PASS', '" . htmlspecialchars($password) . "');<br>";
            echo "define('DB_NAME', 'careplus_db');";
            echo "</code>";
            echo "</div>";
            
            $conn->close();
            break;
        }
    } catch (Exception $e) {
        echo "<span class='error'>✗ Exception: " . $e->getMessage() . "</span></p>";
    }
}

echo "<hr>";
echo "<h3>XAMPP MySQL Password Reset Instructions:</h3>";
echo "<ol>";
echo "<li>Open XAMPP Control Panel</li>";
echo "<li>Stop MySQL service</li>";
echo "<li>Click 'Config' next to MySQL → Select 'my.ini'</li>";
echo "<li>Find [mysqld] section and add: <code>skip-grant-tables</code></li>";
echo "<li>Save file and start MySQL</li>";
echo "<li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>";
echo "<li>Go to 'User accounts' → 'root' → 'Change password'</li>";
echo "<li>Set password to empty or 'root'</li>";
echo "<li>Remove <code>skip-grant-tables</code> from my.ini</li>";
echo "<li>Restart MySQL service</li>";
echo "</ol>";

echo "<p><a href='index.php'>← Back to MediCare</a></p>";
?>
