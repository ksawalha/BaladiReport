<?php
session_start();

$error = '';

if (isset($_POST['submit'])) {
    require 'connect.php';

    $firstName = $_POST['firstName'];
    $lastName = $_POST['lastName'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    if (
        $firstName === '' ||
        $lastName === '' ||
        $email === '' ||
        $password === '' ||
        $confirmPassword === ''
    ) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($password) < 8) {
        $error = 'Your password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $statement = "SELECT user_id FROM baladireports.users WHERE email = '$email' LIMIT 1";

        $result = mysqli_query($con, $statement);

        if (!$result) {
            $error = 'An error occurred while checking your email. Please try again later.';
        } elseif (mysqli_num_rows($result) > 0) {
            $error = 'An account with this email already exists.';
        } else {
            // hash the password, we never store the real one
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $fullName = $firstName . ' ' . $lastName;
            $statement = "INSERT INTO baladireports.users (full_name, email, password) VALUES ('$fullName', '$email', '$hashedPassword');";

            $result = mysqli_query($con, $statement);

            if($result){
                session_regenerate_id(true);
                $_SESSION["user_id"] = mysqli_insert_id($con);
                $_SESSION["username"] = $fullName;
                $_SESSION["role"] = "citizen";
                header('Location: index.php?signup=success');
                exit;
            } else {
                $error = 'An error occurred while creating your account. Please try again later.';
            }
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
    <link rel="stylesheet" href="css/signup.css">
    <script src="js/script.js" defer></script>
    <title>BaladiReport - Sign Up</title>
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
            <h1>Create your account</h1>
            <p>Sign up to report problems in your neighbourhood</p>
        </section>

        <section id="formsection">
            <div class="formcontainer">
                <form method="post">
                    <label for="firstName">First name</label>
                    <input id="firstName" name="firstName" class="inputField" type="text" placeholder="Enter your first name" required>
                    <label for="lastName">Last name</label>
                    <input id="lastName" name="lastName" class="inputField" type="text" placeholder="Enter your last name" required>
                    <label for="email">Email</label>
                    <input id="email" name="email" class="inputField" type="email" placeholder="name@example.com" required>
                    <label for="password">Password</label>
                    <input id="password" name="password" class="inputField" minlength="8" type="password" placeholder="Minimum 8 characters" required>
                    <label for="confirmPassword">Confirm Password</label>
                    <input id="confirmPassword" name="confirmPassword" class="inputField" minlength="8" type="password" placeholder="Repeat Password" required>
                    <input value="Sign Up" type="submit" name="submit" class="signupbutton">
                    <div class="haveaccount">
                        <p>Already have an account?</p>
                        <a href="signin.php">Sign In</a>
                    </div>
                    <?php
                    if ($error !== '') {
                        echo '<p class="form-error" role="alert">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>';
                    }
                    ?>
                </form>
            </div>
            <div class="signupdisplay">
                <h2>Why join BaladiReports?</h2>
                <p>Your city, your voice</p>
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
            </div>
        </section>

        <section class="signuploginhead">
            <h3>Need help signing up?</h3>
            <p>Contact the municipality support team  · <a href="mailto:support@baladi.com">support@baladi.com</a></p>
        </section>
    </main>

    <footer>
        <p>&copy; 2026 BaladiReports</p>
    </footer>
</body>
</html>