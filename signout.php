<?php
session_start();

session_unset();
session_destroy();

header('Location: signin.php');
echo '<h2>Redirecting...</h2>';
exit;
?>