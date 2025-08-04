<?php
// Set response header to JSON
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$config = [
    'host' => 'localhost',
    'dbname' => 'purnama_mustika_cafe',
    'username' => 'root',
    'password' => ''
];

// Function to log error messages to a file
function logError($message) {
    file_put_contents(__DIR__.'/error.log', date('[Y-m-d H:i:s] ').$message.PHP_EOL, FILE_APPEND);
}

try {
    // Create a new MySQLi connection
    $conn = new mysqli($config['host'], $config['username'], $config['password'], $config['dbname']);
    
    // Throw error if connection fails
    if ($conn->connect_errno) {
        throw new Exception("MySQL connection failed: ".$conn->connect_error);
    }

    // Set character encoding to UTF-8 for special characters (like emojis or accents)
    $conn->set_charset('utf8mb4');

    // Read and decode JSON input from the client
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate if JSON is correctly parsed
    if ($input === null) {
        throw new Exception("Invalid JSON input: ".json_last_error_msg());
    }

    // Check if items array is valid
    if (empty($input['items']) || !is_array($input['items'])) {
        throw new Exception("No items in order");
    }

    // Check if total is set and a valid number
    if (!isset($input['total']) || !is_numeric($input['total'])) {
        throw new Exception("Invalid total amount");
    }

    // Encode items array into JSON format for storing in database
    $itemsJson = json_encode($input['items'], JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
    if ($itemsJson === false) {
        throw new Exception("Failed to encode items: ".json_last_error_msg());
    }

    // Convert total to float and validate value
    $total = (float)$input['total'];
    if ($total <= 0) {
        throw new Exception("Total must be greater than 0");
    }

    // Prepare SQL insert statement
    $stmt = $conn->prepare("INSERT INTO orders (items, total) VALUES (?, ?)");
    if (!$stmt) {
        throw new Exception("Prepare failed: ".$conn->error);
    }

    // Bind parameters to the SQL statement (s = string, d = double)
    if (!$stmt->bind_param("sd", $itemsJson, $total)) {
        throw new Exception("Bind failed: ".$stmt->error);
    }

    // Execute the SQL statement
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: ".$stmt->error);
    }

    // Retrieve the ID of the inserted row
    $insertId = $conn->insert_id;

    // Verify the order exists in the database
    $verify = $conn->query("SELECT 1 FROM orders WHERE id = $insertId");
    if (!$verify || $verify->num_rows === 0) {
        throw new Exception("Order verification failed - data not persisted");
    }

    // If everything succeeded, return a success response with the order ID
    echo json_encode([
        'status' => 'success',
        'order_id' => $insertId,
        'message' => 'Order submitted successfully to the kitchen!'
    ]);

} catch (Exception $e) {
    // If any error occurs, respond with a 500 Internal Server Error and log it
    http_response_code(500);
    logError($e->getMessage());

    echo json_encode([
        'status' => 'error',
        'message' => 'Order failed: '.$e->getMessage()
    ]);
} finally {
    // Clean up database resources
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}
?>
