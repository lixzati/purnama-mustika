<?php
// Start the session to access session variables
session_start();

// Destroy all session data (log the user out)
session_destroy();

// Redirect the user to the admin page (which will now trigger login again)
header("Location: admin.php");

// Stop further script execution after redirect
exit;
?>
