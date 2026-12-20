<?php
session_start();

if(isset($_SESSION["user_id"])){
    header('Location: index.php?login=success');
    exit;
}

$error = '';

if (isset($_POST['submit'])) {
    require 'connect.php';

    $email = $_POST['email'];
    $password = $_POST['password'];

    if ($email === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        $statement = "SELECT user_id, password, full_name, role FROM baladireports.users WHERE email = '$email' LIMIT 1";
        $result = mysqli_query($con, $statement);

        if (!$result) {
            $error = 'Something went wrong. Please try again later.';
        } else {
            $user = mysqli_fetch_assoc($result);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["username"] = $user["full_name"];
                $_SESSION["role"] = $user["role"];
                header('Location: index.php?login=success');
                exit;
            }

            // same message for a wrong email or a wrong password, so we don't tell which one was wrong
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/signin.css">
    <script src="js/script.js" defer></script>
    <title>BaladiReport - Sign In</title>
</head>
<body>
    <header>
        <a href="index.php" class="logo-container">
            <img src="./media/logo.svg" alt="BaladiReport" class="logoimg">
            <p class="appTitle">Baladi<span>Reports</span></p>
        </a>
        <nav>
            <a href="index.php">Home</a>
            <a href="signin.php">Sign In</a>
            <a href="signup.php" class="signup-link">Sign Up</a>
        </nav>
        <nav id="mobilenav">
            <img onclick="openSideNav()" src="./media/menu.svg" alt="Menu Icon">
        </nav>
        <div id="sidenav">
            <img onclick="closeSideNav()" src="./media/x.svg" alt="Close menu">
            <a href="index.php">Home</a>
            <a href="signin.php">Sign In</a>
            <a href="signup.php" class="signup-link">Sign Up</a>
        </div>
    </header>
    <main>
        <section class="signuploginhead">
            <h1>Sign in to your account</h1>
            <p>Enter your email and password to continue</p>
        </section>

        <section id="formsection">
            <div class="formcontainer">
                <form method="post">
                    <label for="email">Email</label>
                    <input id="email" class="inputField" type="email" name="email" placeholder="name@example.com" required>
                    <label for="password">Password</label>
                    <input id="password" class="inputField" minlength="8" type="password" name="password" placeholder="Enter your password" required>
                    <input value="Sign In" name="submit" type="submit" class="signupbutton">
                    <?php
                    if ($error !== '') {
                        echo '<p class="form-error" role="alert">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>';
                    }
                    ?>
                </form>
            </div>
            <div class="signupdisplay">
                <h2>New to BaladiReports?</h2>
                <p>Create a free citizen account</p>
                <div class="signupdisplaylist">
                    <div class="signupdisplayelement">
                        <img src="./media/clock.svg" alt="">
                        <div>
                            <h4>Fast reporting</h4>
                            <p>Submit in under two minutes</p>
                        </div>
                    </div>

                    <div class="signupdisplayelement">
                        <img src="./media/layers.svg" alt="">
                        <div>
                            <h4>Track progress</h4>
                            <p>See status and responses</p>
                        </div>
                    </div>

                    <div class="signupdisplayelement">
                        <img src="./media/lock.svg" alt="">
                        <div>
                            <h4>Your data is safe</h4>
                            <p>Passwords are stored hashed</p>
                        </div>
                    </div>
                </div>
                <a class="secondarysignup" href="signup.php">Sign Up</a>
            </div>
        </section>

        <section class="signuploginhead">
            <h3>Having trouble signing in?</h3>
            <p>Check your email and password, or contact support · <a href="mailto:support@baladi.com">support@baladi.com</a></p>
        </section>
    </main>

    <footer>
        <p>&copy; 2026 BaladiReports</p>
    </footer>
</body>
</html>