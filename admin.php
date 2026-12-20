<?php
session_start();
$statusFilter = '';
if(isset($_GET['statusFilter'])){
    $statusFilter = $_GET['statusFilter'];
}
$categoryFilter = '';
if(isset($_GET['categoryFilter'])){
    $categoryFilter = $_GET['categoryFilter'];
}

if(!isset($_SESSION['user_id'])){
    header('Location: signin.php');
    exit;
}

if($_SESSION['role'] != 'admin'){
    header('Location: index.php');
    exit;
}

include 'connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <script src="js/script.js" defer></script>
    <title>BaladiReports - Admin Panel</title>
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
            <a style="font-weight: bold;" href="admin.php">Admin Panel</a>
            <a href="signout.php">Sign Out</a>
        </nav>
        <nav id="mobilenav">
            <img onclick="openSideNav()" src="./media/menu.svg" alt="Open menu">
        </nav>
        <div id="sidenav">
            <img onclick="closeSideNav()" src="./media/x.svg" alt="Close menu">
            <span class="nav-greeting">Hi, <?php echo htmlspecialchars($_SESSION["username"], ENT_QUOTES, 'UTF-8'); ?></span>
            <a href="index.php">Home</a>
            <a style="font-weight: bold;" href="admin.php">Admin Panel</a>
            <a href="signout.php">Sign Out</a>
        </div>
    </header>
    <main>
        <section class="admin-page">
            <div class="admin-title">
                <h1>Admin Panel</h1>
                <p>Review and manage all citizen reports.</p>
            </div>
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

            echo "<section class='report-summary admin-summary' aria-label='Report overview'>
                    <div class='report-summary-card'>
                        <h2>$total</h2>
                        <p>Total</p>
                    </div>
                    <div class='report-summary-card'>
                        <h2>$pending</h2>
                        <p>Pending</p>
                    </div>
                    <div class='report-summary-card'>
                        <h2>$inProgress</h2>
                        <p>In progress</p>
                    </div>
                    <div class='report-summary-card'>
                        <h2>$resolved</h2>
                        <p>Resolved</p>
                    </div>
                </section>";
        ?>

            <section class="admin-filter-section" aria-label="Filter reports">
                <form method="GET">
                    <div class="report-filters">
                        <label class="visually-hidden" for="adminStatusFilter">Status</label>
                        <select class="inputField" id="adminStatusFilter" name="statusFilter">
                            <option value="">All statuses</option>
                            <option value="Pending" <?php if($statusFilter == 'Pending') echo 'selected'; ?>>Pending</option>
                            <option value="In Progress" <?php if($statusFilter == 'In Progress') echo 'selected'; ?>>In progress</option>
                            <option value="Resolved" <?php if($statusFilter == 'Resolved') echo 'selected'; ?>>Resolved</option>
                        </select>
                        <label class="visually-hidden" for="adminCategoryFilter">Category</label>
                        <select class="inputField" id="adminCategoryFilter" name="categoryFilter">
                            <option value="">All categories</option>
                            <?php
                                $statement = "SELECT * FROM Category;";
                                $result = mysqli_query($con, $statement);

                                if($result){
                                    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
                                    foreach($rows as $row){
                                        $id = $row['category_id'];
                                        $name = htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8');
                                        echo "<option value='$id'";
                                        if($id == $categoryFilter){
                                            echo " selected";
                                        }
                                        echo ">$name</option>";
                                    }
                                }
                            ?>
                        </select>
                        <button class="signupbutton" id="adminFilterButton" type="submit">Filter</button>
                    </div>
                </form>
            </section>

            <section class="admin-table-section">
                <div class="table-container">
                    <table class="reports-table admin-table" id="adminReportTable">
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Citizen</th>
                                <th scope="col">Title</th>
                                <th scope="col">Category</th>
                                <th scope="col">Status</th>
                                <th scope="col">Date</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                $statement = "SELECT
                                              report.report_id,
                                              users.full_name,
                                              report.title,
                                              Category.category_name,
                                              report.status,
                                              report.created_at
                                              FROM report
                                              INNER JOIN Category ON report.category_id = Category.category_id
                                              INNER JOIN users ON report.user_id = users.user_id
                                              WHERE report.report_id > 0";

                                if($statusFilter != ''){
                                    $statement .= " AND report.status = '$statusFilter'";
                                }

                                if($categoryFilter != ''){
                                    $statement .= " AND report.category_id = '$categoryFilter'";
                                }

                                $statement .= ";";

                                $result = mysqli_query($con, $statement);

                                if($result){
                                    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
                                    foreach($rows as $row){
                                        $id = $row['report_id'];
                                        $name = htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8');
                                        $title = htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8');
                                        $category = htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8');
                                        $status = htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8');
                                        $date = htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8');
                                        if($row['status'] === 'In Progress') {
                                            $statusCSS = 'progress';
                                        } else {
                                            $statusCSS = htmlspecialchars(strtolower($row['status']), ENT_QUOTES, 'UTF-8');
                                        }

                                        echo "<tr>
                                            <td data-label='ID'>$id</td>
                                            <td data-label='Citizen'>$name</td>
                                            <td data-label='Title'>$title</td>
                                            <td data-label='Category'>$category</td>
                                            <td data-label='Status'><span class='report-status status-$statusCSS'>$status</span></td>
                                            <td data-label='Date'>$date</td>
                                            <td data-label='Actions'><a class='secondary-button' href='admin-report.php?id=$id'>View</a></td>
                                        </tr>";
                                    }

                                    if(mysqli_num_rows($result) === 0){
                                        echo "<tr><td colspan='7'>No reports match these filters.</td></tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='7'>Could not load reports. Please try again later.</td></tr>";
                                }
                            ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="recent-activity">
                <h2>Recent activity</h2>
                <ul>
                    <?php
                        $statement = "SELECT report.report_id, users.full_name
                                      FROM report
                                      INNER JOIN users ON report.user_id = users.user_id
                                      ORDER BY report.report_id DESC
                                      LIMIT 3;";

                        $result = mysqli_query($con, $statement);

                        if($result){
                            $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
                            foreach($rows as $row){
                                $id = $row['report_id'];
                                $name = htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8');
                                echo "<li>$name submitted report $id</li>";
                            }
                        }
                    ?>
                </ul>
            </section>
        </section>
    </main>
    <footer>
        <p>&copy; 2026 BaladiReports</p>
    </footer>
</body>
</html>