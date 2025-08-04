<?php
session_start(); // Start the session to access session variables

// Redirect to login page if admin is not logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login_admin.php");
    exit;
}

// === Database connection settings ===
$host = "localhost";
$dbname = "purnama_mustika_cafe";
$username = "root";
$password = "";

// Set content type to UTF-8 to support special characters
header('Content-Type: text/html; charset=utf-8');

try {
    // === Connect to MySQL database using MySQLi ===
    $conn = new mysqli($host, $username, $password, $dbname);

    // === Check connection errors ===
    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }

    // === Get filter date if set via GET request ===
    $dateFilter = isset($_GET['date']) ? $_GET['date'] : '';

    // === Base SQL query ===
    $sql = "SELECT id, items, total, timestamp FROM orders";
    $params = [];
    $types = "";

    // === Append date filter if available ===
    if ($dateFilter) {
        $sql .= " WHERE DATE(timestamp) = ?";
        $types .= "s";            // Bind type: string
        $params[] = $dateFilter;  // Add value to bind
    }

    // === Order results by newest first ===
    $sql .= " ORDER BY timestamp DESC";

    // === Prepare and bind the SQL statement ===
    $stmt = $conn->prepare($sql);

    if ($dateFilter) {
        $stmt->bind_param($types, ...$params);
    }

    // === Execute query and fetch results ===
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];

    while ($row = $result->fetch_assoc()) {
        $row['items'] = json_decode($row['items'], true); // Decode JSON item list
        $orders[] = $row;
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Purnama Mustika</title>
    <style>
        /* === Page Styling === */
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #ffffffff;
        }
        h1 {
            color: #b67272ff;
        }
        form {
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #fff0eeff;
        }
        th, td {
            padding: 10px;
            border: 1px solid #895959ff;
            text-align: left;
        }
        th {
            background-color: #a5452eff;
        }
        tr:nth-child(even) {
            background-color: #ffffffff;
        }
        label {
            font-weight: bold;
        }
        input[type="date"] {
            padding: 5px;
        }
        input[type="submit"] {
            padding: 6px 10px;
            background: #c0aa9eff;
            border: none;
            color: white;
            border-radius: 4px;
            cursor: pointer;
        }
        .no-orders {
            padding: 20px;
            background: #fff;
            border-radius: 5px;
            text-align: center;
        }
        .logout-form {
            text-align: right;
            margin-bottom: 10px;
        }
        .logout-form input {
            padding: 5px 10px;
            background: #82583dff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</head>
<body>

    <!-- === Logout Button === -->
    <div class="logout-form">
        <form method="POST" action="logout.php">
            <input type="submit" value="Logout">
        </form>
    </div>

    <!-- === Page Title === -->
    <h1>Order List - Purnama Mustika</h1>

    <!-- === Date Filter Form === -->
    <form method="GET">
        <label for="date">Filter by Date:</label>
        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>">
        <input type="submit" value="Filter">
    </form>

    <!-- === Orders Table or Message if Empty === -->
    <?php if (empty($orders)): ?>
        <div class="no-orders">
            <p>No orders found<?php echo $dateFilter ? " for $dateFilter" : ""; ?>.</p>
        </div>
    <?php else: ?>
        <table>
            <tr>
                <th>Order ID</th>
                <th>Date & Time</th>
                <th>Items</th>
                <th>Total (RM)</th>
            </tr>

            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?php echo htmlspecialchars($order['id']); ?></td>
                    <td><?php echo htmlspecialchars($order['timestamp']); ?></td>
                    <td>
                        <ul>
                            <?php foreach ($order['items'] as $item): ?>
                                <li>
                                    <?php echo htmlspecialchars($item['quantity']) . ' x ' . htmlspecialchars($item['name']); ?>
                                    <?php if (isset($item['temp'])): ?>
                                        (<?php echo htmlspecialchars($item['temp']); ?>)
                                    <?php endif; ?>
                                    - RM<?php echo number_format($item['price'], 2); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                    <td><strong><?php echo number_format($order['total'], 2); ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

</body>
</html>
