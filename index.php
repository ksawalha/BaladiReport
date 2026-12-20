<?php
session_start();

include 'connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <script src="js/script.js" defer></script>
    <title>BaladiReport - Home</title>
</head>
<body>
    <header>
        <a href="index.php" class="logo-container">
            <img src="./media/logo.svg" alt="BaladiReport" class="logoimg">
            <p class="appTitle">Baladi<span>Reports</span></p>
        </a>
        <nav>
            <?php
                $isSignedIn = isset($_SESSION["user_id"]);
                $username = '';
                $isAdmin = false;
                if($isSignedIn){
                    $username = htmlspecialchars($_SESSION["username"], ENT_QUOTES, 'UTF-8');
                    if($_SESSION["role"] === 'admin'){
                        $isAdmin = true;
                    }
                }

                if(!$isSignedIn){
                    echo "<a href='signin.php'>Sign In</a> <a href='signup.php' class='signup-link'>Sign Up</a>";
                } else {
                    echo "<span class='nav-greeting'>Hi, $username</span>";
                    echo "<a href='myreports.php'>My Reports</a>";
                    echo "<a href='submitreport.php'>Submit Report</a>";
                    if($isAdmin){
                        echo "<a href='admin.php'>Admin Panel</a>";
                    }
                    echo "<a href='signout.php'>Sign Out</a>";
                }
            ?>
        </nav>
        <nav id="mobilenav">
            <img onclick="openSideNav()" src="./media/menu.svg" alt="Menu Icon">
        </nav>
        <div id="sidenav">
            <img onclick="closeSideNav()" src="./media/x.svg" alt="Close menu">
            <?php
                if(!$isSignedIn){
                    echo "<a href='signin.php'>Sign In</a> <a href='signup.php' class='signup-link'>Sign Up</a>";
                } else {
                    echo "<span class='nav-greeting'>Hi, $username</span>";
                    echo "<a href='myreports.php'>My Reports</a>";
                    echo "<a href='submitreport.php'>Submit Report</a>";
                    if($isAdmin){
                        echo "<a href='admin.php'>Admin Panel</a>";
                    }
                    echo "<a href='signout.php'>Sign Out</a>";
                }
            ?>
        </div>
    </header>
    <main>
        <section id="hero">
            <div class="hero-text">
                <h1>Report a city problem.</br><span>Track it until it is fixed.</span></h1>
                <p>BaladiReports connects citizens with their municipality. Submit a report in under two minutes and follow its progress online.</p>
                <a href="signin.php">Get Started</a>
            </div>
            <div class="hero-visual">
                <img src="./media/hero.jpg" alt="Hero Image">
            </div>
        </section>
        <section id="howitworks">
            <h1>How it works</h1>
            <div class="howitworkscards">
                <div class="howitworkscard">
                    <div class="card-title">
                        <img src="./media/user-plus.svg" alt="">
                        <h3>1. Sign Up</h3>
                    </div>
                    <p>Create a free citizen account</p>
                </div>
                <div class="howitworkscard">
                    <div class="card-title">
                        <img src="./media/flag.svg" alt="">
                        <h3>2. Report</h3>
                    </div>
                    <p>Choose a category, add location and photo</p>
                </div>
                <div class="howitworkscard">
                    <div class="card-title">
                        <img src="./media/info.svg" alt="">
                        <h3>3. Track</h3>
                    </div>
                    <p>See the status and the municipality response</p>
                </div>
            </div>
        </section>
        <?php
            $total = 0;
            $pending = 0;
            $inProgress = 0;
            $resolved = 0;

            $statement = "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(status = 'Pending'), 0) AS pending,
                COALESCE(SUM(status = 'In Progress'), 0) AS in_progress,
                COALESCE(SUM(status = 'Resolved'), 0) AS resolved
                FROM report";

            $result = mysqli_query($con, $statement);

            if($result){
                $summary = mysqli_fetch_assoc($result);

                $total = $summary['total'];
                $pending = $summary['pending'];
                $inProgress = $summary['in_progress'];
                $resolved = $summary['resolved'];
            }

            echo "<section id='statistics'>
                    <div class='statisticCard'>
                        <h1 id='totalreports'>$total</h1>
                        <p>Total Reports</p>
                    </div>
                    <div class='statisticCard'>
                        <h1 id='pending'>$pending</h1>
                        <p>Pending</p>
                    </div>
                    <div class='statisticCard'>
                        <h1 id='inprogress'>$inProgress</h1>
                        <p>In progress</p>
                    </div>
                    <div class='statisticCard'>
                        <h1 id='resolved'>$resolved</h1>
                        <p>Resolved</p>
                    </div>
                </section>";
        ?>
        <section id="issuetypes">
            <h1>Report any local issue</h1>
            <div id="issuelist">
                <div class="issuetype">
                    <img src="./media/pothole.svg" alt="">
                    <p>Pothole</p>
                </div>
                <div class="issuetype">
                    <img src="./media/streetlight.svg" alt="">
                    <p>Streetlight</p>
                </div>
                <div class="issuetype">
                    <img src="./media/waste.svg" alt="">
                    <p>Waste</p>
                </div>
                <div class="issuetype">
                    <img src="./media/waterleak.svg" alt="">
                    <p>Water leak</p>
                </div>
                <div class="issuetype">
                    <img src="./media/other.svg" alt="">
                    <p>Other</p>
                </div>
            </div>
        </section>
        <section id="recentlyresolved">
            <h1>Recently resolved</h1>
            <div id="recentlyresolvedlist">
                <?php
                    $statement = "SELECT * FROM report
                                  WHERE status = 'Resolved'
                                  ORDER BY report_id DESC
                                  LIMIT 3;";

                    $result = mysqli_query($con, $statement);

                    if($result){
                        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
                        foreach($rows as $row){
                            // htmlspecialchars makes the text safe to print (stops people injecting html or scripts)
                            $title = htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8');
                            $location = htmlspecialchars($row['location'], ENT_QUOTES, 'UTF-8');
                            $date = htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8');
                            $photo = htmlspecialchars($row['image_url'], ENT_QUOTES, 'UTF-8');

                            echo "<div class='resolveditem'>";
                            if(!empty($photo)){
                                echo "<img src='$photo' alt='Issue Photo'>";
                            }
                            echo "<div class='resolveditemsubdev'>
                                        <h3>$title</h3>
                                        <p>$location</p>
                                        <div class='statusanddate'>
                                            <p class='statusflag'>Resolved</p>
                                            <p>$date</p>
                                        </div>
                                    </div>
                                </div>";
                        }

                        if(mysqli_num_rows($result) === 0){
                            echo "<p>No resolved reports yet.</p>";
                        }
                    }
                ?>
            </div>
        </section>
        <?php if(!isset($_SESSION["user_id"])){
            echo "<section id='invitation'>
            <h1>Ready to make your city better?</h1>
            <p>Create a free account and send your first report today</p>
            <a href='signup.php' class='signup-link'>Sign Up</a>
        </section>";
        } ?>

    </main>

    <footer>
        <p>&copy; 2026 BaladiReports</p>
    </footer>
</body>
</html>