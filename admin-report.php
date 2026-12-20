<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header('Location: signin.php');
    exit;
}

if($_SESSION['role'] != 'admin'){
    header('Location: index.php');
    exit;
}

if(!isset($_GET['id'])){
    header('Location: admin.php');
    exit;
}

include 'connect.php';

$id = $_GET['id'];
$message = '';
$error = '';

if(isset($_POST['save'])){
    $status = $_POST['status'];
    $note = $_POST['note'];

    $statement = "UPDATE report
                  SET
                    status = '$status',
                    admin_note = '$note'
                  WHERE report_id = '$id';";

    $result = mysqli_query($con, $statement);

    if($result){
        $message = 'Report updated successfully.';
    } else {
        $error = mysqli_error($con);
    }
}

if(isset($_POST['delete'])){
    $statement = "DELETE FROM report WHERE report_id = '$id';";

    $result = mysqli_query($con, $statement);

    if($result){
        header('Location: admin.php');
        exit;
    } else {
        $error = mysqli_error($con);
    }
}

$statement = "SELECT
              report.*,
              Category.category_name,
              users.full_name
              FROM report
              INNER JOIN Category ON report.category_id = Category.category_id
              INNER JOIN users ON report.user_id = users.user_id
              WHERE report.report_id = '$id';";

$result = mysqli_query($con, $statement);

if($result && ($row = mysqli_fetch_assoc($result))){
    $title = htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8');
    $category = htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8');
    $location = htmlspecialchars($row['location'], ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8');
    $description = htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8');
    $note = $row['admin_note'];
    if($note === null){
        $note = '';
    }
    $note = htmlspecialchars($note, ENT_QUOTES, 'UTF-8');
    $status = $row['status'];
    $date = htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8');
    $photo = htmlspecialchars($row['image_url'], ENT_QUOTES, 'UTF-8');
} else {
    header('Location: admin.php');
    exit;
}

$safeStatus = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');

if($status === 'In Progress') {
    $statusCSS = 'progress';
} else {
    $statusCSS = htmlspecialchars(strtolower($status), ENT_QUOTES, 'UTF-8');
}

// these decide which of the 3 timeline steps are marked as done
$reviewCSS = '';
$reviewText = 'Awaiting admin';

$resolvedCSS = '';
$resolvedText = 'Not yet';

if($status == 'In Progress'){
    $reviewCSS = 'is-complete';
    $reviewText = 'Work in progress';
}

if($status == 'Resolved'){
    $reviewCSS = 'is-complete';
    $reviewText = 'Reviewed';
    $resolvedCSS = 'is-complete';
    $resolvedText = 'Resolved';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin-report.css">
    <script src="js/script.js" defer></script>
    <title>BaladiReports - Report Details</title>
</head>
<body>
    <header>
        <a href="index.php" class="logo-container">
            <img src="./media/logo.svg" alt="BaladiReport" class="logoimg">
            <p class="appTitle">Baladi<span>Reports</span></p>
        </a>
        <nav>
            <span class="nav-greeting">Hi, <?php echo htmlspecialchars($_SESSION["username"], ENT_QUOTES, 'UTF-8'); ?></span>
            <a href="index.php">Home</a>
            <a href="admin.php">Admin Panel</a>
            <a href="signout.php">Sign Out</a>
        </nav>
        <nav id="mobilenav">
            <img onclick="openSideNav()" src="./media/menu.svg" alt="Open menu">
        </nav>
        <div id="sidenav">
            <img onclick="closeSideNav()" src="./media/x.svg" alt="Close menu">
            <span class="nav-greeting">Hi, <?php echo htmlspecialchars($_SESSION["username"], ENT_QUOTES, 'UTF-8'); ?></span>
            <a href="index.php">Home</a>
            <a href="admin.php">Admin Panel</a>
            <a href="signout.php">Sign Out</a>
        </div>
    </header>
    <main>
        <section class="admin-report-page">
            <a class="back-link" href="admin.php">&larr; Back to Admin Panel</a>
            <div class="detail-heading">
                <h1 id="adminDetailId">Report #<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?></h1>
                <span id="adminDetailStatus" class="report-status status-<?php echo $statusCSS; ?>"><?php echo $safeStatus; ?></span>
            </div>

            <div class="detail-layout">
                <article class="report-detail-card">
                    <h2 id="adminDetailTitle"><?php echo $title; ?></h2>
                    <p class="report-card-meta" id="adminDetailMeta"><?php echo "$category · $location · $date · $name"; ?></p>
                    <?php if(!empty($photo)){ ?>
                        <img class="admin-detail-photo" src="<?php echo $photo; ?>" alt="Photo attached to this report">
                    <?php } ?>
                    <h3>Description</h3>
                    <p id="adminDetailDescription"><?php echo $description; ?></p>
                </article>

                <aside class="update-report-card">
                    <h2>Update report</h2>
                    <form id="adminDetailForm" method="post">
                        <label for="adminDetailStatusSelect">Status</label>
                        <select class="inputField" id="adminDetailStatusSelect" name="status">
                            <option value="Pending" <?php if($status == 'Pending') echo 'selected'; ?>>Pending</option>
                            <option value="In Progress" <?php if($status == 'In Progress') echo 'selected'; ?>>In Progress</option>
                            <option value="Resolved" <?php if($status == 'Resolved') echo 'selected'; ?>>Resolved</option>
                        </select>
                        <label for="adminDetailNote">Note to citizen</label>
                        <textarea class="inputField" id="adminDetailNote" name="note" rows="5" placeholder="Write a response..."><?php echo $note; ?></textarea>
                        <button class="signupbutton" type="submit" name="save">Save</button>
                        <button class="secondary-button delete-report-button" id="deleteAdminReport" type="submit" name="delete">Delete Report</button>
                    </form>
                    <p class="form-success" id="adminDetailMessage" aria-live="polite"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php if($error != ''){ echo "<p>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</p>"; } ?>
                </aside>
            </div>

            <section class="report-timeline" aria-labelledby="timelineHeading">
                <h2 id="timelineHeading">Report timeline</h2>
                <ol>
                    <li id="timelineSubmitted" class="timeline-step is-complete">
                        <span class="timeline-dot"></span>
                        <div><h3>Submitted</h3><p id="timelineSubmittedDate"><?php echo $date; ?></p></div>
                    </li>
                    <li id="timelineReview" class="timeline-step <?php echo $reviewCSS; ?>">
                        <span class="timeline-dot"></span>
                        <div><h3>Under review</h3><p id="timelineReviewText"><?php echo $reviewText; ?></p></div>
                    </li>
                    <li id="timelineResolved" class="timeline-step <?php echo $resolvedCSS; ?>">
                        <span class="timeline-dot"></span>
                        <div><h3>Resolved</h3><p id="timelineResolvedText"><?php echo $resolvedText; ?></p></div>
                    </li>
                </ol>
            </section>
        </section>
    </main>
    <footer>
        <p>&copy; 2026 BaladiReports</p>
    </footer>
</body>
</html>