<?php
session_start(); // Start session to store login state across pages

// === Set your secret Admin ID (this is the ID that grants access to admin panel) ===
$correctAdminId = "1234";

// === If admin is not yet logged in ===
if (!isset($_SESSION['admin_logged_in'])) {

    // === Check if form is submitted and admin_id is provided ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_id'])) {

        // === If submitted ID matches the correct admin ID ===
        if ($_POST['admin_id'] === $correctAdminId) {
            $_SESSION['admin_logged_in'] = true; // Mark user as logged in
            header("Location: admin.php");       // Redirect to the admin page
            exit;                                // Stop further execution
        } else {
            // === If the admin ID is incorrect, prepare error message ===
            $error = "Invalid Admin ID";
        }
    }

    // === If not logged in, show the login form ===
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Admin Login</title>
        <style>
            /* === Page Styling for Login === */
            body {
                font-family: Arial;
                background: #f1f1f1;
                padding: 50px;
                text-align: center;
            }

            form {
                background: white;
                padding: 30px;
                border-radius: 8px;
                display: inline-block;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }

            input[type="text"] {
                padding: 8px;
                width: 200px;
            }

            input[type="submit"] {
                padding: 8px 15px;
                background: #4caf50;
                color: white;
                border: none;
                cursor: pointer;
            }

            .error {
                color: red;
                margin-top: 10px;
            }
        </style>
    </head>
    <body>
        <!-- === Admin Login Form === -->
        <form method="POST">
            <h2>Admin Access</h2>

            <!-- Input for Admin ID -->
            <input type="text" name="admin_id" placeholder="Enter Admin ID" required><br><br>

            <!-- Submit button -->
            <input type="submit" value="Enter">

            <!-- Show error message if login failed -->
            <?php if (!empty($error)): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
        </form>
    </body>
    </html>
    <?php
    exit; // Stop script so the admin.php content isn't shown
}
?>
