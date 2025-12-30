<?php
// Database Connection (Mac/XAMPP Compatible)
$conn = mysqli_connect("127.0.0.1", "root", "", "sqli_demo");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$mode = $_POST['mode'] ?? '1';

// Start Timer
$start_time = microtime(true);

$status = "Fail";
$message = "Invalid Credentials.";
$debug_query = "";
$logged_in_user = "None"; // Default State

// ---------------------------------------------------------
// LOGIC SWITCH
// ---------------------------------------------------------

if ($mode == '1') { 
    // === MODE 1: VULNERABLE ===
    $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $debug_query = $query;
    
    try {
        $result = mysqli_query($conn, $query);
        // If we found a row, fetch the user's name
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result); // Grabs the first matching row
            $status = "SUCCESS";
            $message = "Login Successful!";
            $logged_in_user = $row['username']; // CAPTURE THE NAME
        }
    } catch (Exception $e) {
        $message = "SQL Error: " . $e->getMessage();
    }

} elseif ($mode == '2') {
    // === MODE 2: SECURE ===
    $stmt = $conn->prepare("SELECT username FROM users WHERE username=? AND password=?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    $debug_query = "PREPARED STATEMENT (Secure)";

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $status = "SUCCESS";
        $message = "Login Successful (Legitimate).";
        $logged_in_user = $row['username'];
    }
    $stmt->close();

} elseif ($mode == '3') {
    // === MODE 3: REGEX ===
    if (!preg_match("/^[a-zA-Z0-9]+$/", $username)) {
        $status = "BLOCKED";
        $message = "Input Validation Blocked Request.";
        $debug_query = "Regex Blocked: " . htmlspecialchars($username);
    } else {
        $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
        $debug_query = $query;
        $result = mysqli_query($conn, $query);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $status = "SUCCESS";
            $logged_in_user = $row['username'];
        }
    }

} elseif ($mode == '4') {
    // === MODE 4: WAF ===
    $blacklist = ['union', '--', ' or ', 'select', '#', '='];
    $is_blocked = false;
    foreach ($blacklist as $word) {
        if (stripos($username, $word) !== false) {
            $is_blocked = true;
            break;
        }
    }

    if ($is_blocked) {
        $status = "BLOCKED";
        $message = "WAF Blocked Request.";
        $debug_query = "WAF Blocked Keyword.";
    } else {
        $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
        $debug_query = $query;
        $result = mysqli_query($conn, $query);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $status = "SUCCESS";
            $logged_in_user = $row['username'];
        }
    }
}

// Stop Timer
$end_time = microtime(true);
$execution_time = round(($end_time - $start_time) * 1000, 2);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Results</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .user-card {
            background-color: #e0f2f1;
            border: 2px solid #009688;
            color: #00695c;
            padding: 15px;
            margin-top: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .user-avatar {
            font-size: 2rem;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="container result-box">
        <h1>Login Attempt Result</h1>
        
        <div class="metric-card <?php echo ($status == 'SUCCESS') ? 'danger' : 'safe'; ?>">
            <h3>Status: <?php echo $status; ?></h3>
        </div>

        <?php if ($status == 'SUCCESS'): ?>
        <div class="user-card">
            <div class="user-avatar">👤</div>
            <h3>Logged in as: <strong><?php echo htmlspecialchars($logged_in_user); ?></strong></h3>
            <p><small>Access Level: Granted</small></p>
        </div>
        <?php endif; ?>

        <p style="margin-top: 15px;"><strong>Message:</strong> <?php echo $message; ?></p>
        <p><strong>Execution Time:</strong> <?php echo $execution_time; ?> ms</p>
        
        <div class="code-block">
            <strong>Executed Query (Debug):</strong><br>
            <code><?php echo htmlspecialchars($debug_query); ?></code>
        </div>

        <br>
        <a href="index.html" class="btn">Try Again</a>
    </div>
</body>
</html>