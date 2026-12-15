<?php
session_start();
$statusFilter = $_GET['statusFilter'] ?? '';


include 'connect.php';

if(!isset($_SESSION['user_id'])){
  header('Location: signin.php');
  exit;
}

$user_id = $_SESSION['user_id'];

$updating_report_id = 0;
$updating_report_title = '';
$updating_report_category ='';
$updating_report_location = '';
$updating_report_status = '';
$updating_report_date = '';
$updating_report_description = '';
$update_modal = 'hidden';


if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $statement = "DELETE FROM report where report_id = $id and user_id = $user_id and status = 'Pending';";

    $result = mysqli_query($con, $statement);

    if($result){
        header('Location: myreports.php');
        exit;
    }
}

if(isset($_GET['edit'])){
    $id = $_GET['edit'];
    $statement = "SELECT * FROM report where report_id = $id and user_id = $user_id";

    $result = mysqli_query($con, $statement);

    if($result){
        $row = mysqli_fetch_assoc($result);
        $updating_report_id = $row['report_id'];
        $updating_report_title = $row['title'];
        $updating_report_category = $row['category_id'];
        $updating_report_location = $row['location'];
        $updating_report_status = $row['status'];
        $updating_report_date = $row['date'];
        $updating_report_description = $row['description'];
        $update_modal = '';
    }
}

if(isset($_POST['cancel'])){
    $update_modal = 'hidden';
}

if(isset($_POST['postupdate'])){
    $updating_report_id = $_POST['report_id'];
    $updating_report_title = $_POST['title'];
    $updating_report_category = $_POST['category'];
    $updating_report_location = $_POST['location'];
    $updating_report_status = $_POST['status'];
    $updating_report_date = $_POST['date'];
    $updating_report_description = $_POST['description'];
    $update_modal = 'hidden';

    $statement = "UPDATE baladireports.report 
                  SET 
                    title = '$updating_report_title',
                    description = '$updating_report_description',
                    location = '$updating_report_location',
                    category_id = $updating_report_category
                  WHERE report_id = $updating_report_id
                  AND user_id = $user_id
                  AND status = 'Pending';";

    $result = mysqli_query($con, $statement);

    if($result){
        header('Location: myreports.php');
        exit;
    } else {
        $error = mysqli_error($con);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/myreports.css">
    <script src="js/script.js" defer></script>
    <title>BaladiReports - My Reports</title>
</head>
<body>
    <header>
        <a href="index.php" class="logo-container">
            <img src="./media/logo.svg" alt="BaladiReport" class="logoimg">
            <p class="appTitle">Baladi<span>Reports</span></p>
        </a>
        <nav>
            <a href="index.php">Home</a>
            <a style="font-weight: bold;" href="myreports.php">My Reports</a>
            <a href="submitreport.php">Submit Report</a>
            <a href="signout.php">Sign Out</a>
        </nav>
        <nav id="mobilenav">
            <img onclick="openSideNav()" src="./media/menu.svg" alt="Open menu">
        </nav>
        <div id="sidenav">
            <img onclick="closeSideNav()" src="./media/x.svg" alt="Close menu">
            <a href="index.php">Home</a>
            <a style="font-weight: bold;" href="myreports.php">My Reports</a>
            <a href="submitreport.php">Submit Report</a>
            <a href="signout.php">Sign Out</a>
        </div>
    </header>
    <main>
        <section class="page-heading reports-page-heading">
            <div>
                <h1>My Reports</h1>
                <p>View and manage the issues you have reported.</p>
            </div>
            <a href="submitreport.php" class="primary-link">+ Submit Report</a>
        </section>
        <?php
            $statement = "SELECT
                        COUNT(*) AS total,
                        SUM(status = 'Pending') AS pending,
                        SUM(status = 'In Progress') AS in_progress,
                        SUM(status = 'Resolved') AS resolved
                        FROM report
                        WHERE user_id = $user_id";

            $result = mysqli_query($con, $statement);

            if($result){
                $summary = mysqli_fetch_assoc($result);

                $total = $summary['total'];
                $pending = $summary['pending'];
                $inProgress = $summary['in_progress'];
                $resolved = $summary['resolved'];
            }

            echo "<section class='report-summary'>
                    <div class='report-summary-card'>
                        <h2 id='myTotalReports'>$total</h2>
                        <p>Total</p>
                    </div>
                    <div class='report-summary-card'>
                        <h2 id='myPendingReports'>$pending</h2>
                        <p>Pending</p>
                    </div>
                    <div class='report-summary-card'>
                        <h2 id='myInProgressReports'>$inProgress</h2>
                        <p>In progress</p>
                    </div>
                    <div class='report-summary-card'>
                        <h2 id='myResolvedReports'>$resolved</h2>
                        <p>Resolved</p>
                    </div>
                </section>";
        ?>

        <section class="reports-section">
            <div class="reports-toolbar">
                <div>
                    <h2>Your reports</h2>
                </div>
                <form method='GET'>
                    <div class="report-filters">
                        <label class="visually-hidden" for="statusFilter">Filter by status</label>
                        <select class="inputField" id="statusFilter" name="statusFilter" onchange='this.form.submit()'>
                            <option value="">All statuses</option>
                            <option value="Pending" <?php if($statusFilter == 'Pending') echo 'selected'; ?>>Pending</option>
                            <option value="In Progress" <?php if($statusFilter == 'In Progress') echo 'selected'; ?>>In progress</option>
                            <option value="Resolved" <?php if($statusFilter == 'Resolved') echo 'selected'; ?>>Resolved</option>
                        </select>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <table class="reports-table citizen-reports-table" id="myReportTable">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Title</th>
                            <th scope="col">Category</th>
                            <th scope="col">Location</th>
                            <th scope="col">Status</th>
                            <th scope="col">Date</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $statement = "SELECT
                                          report.report_id,
                                          report.title,
                                          Category.category_name,
                                          report.location,
                                          report.status,
                                          report.created_at,
                                          report.description
                                          FROM report
                                          INNER JOIN Category ON report.category_id = Category.category_id
                                          WHERE report.user_id = $user_id";

                            if($statusFilter != ''){
                                $statement .= " AND report.status = '" . mysqli_real_escape_string($con, $statusFilter) . "'";
                            }
                            
                            $statement .= ";";

                            $result = mysqli_query($con, $statement);

                            if($result){
                                $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
                                foreach($rows as $row){
                                    $id = $row['report_id'];
                                    $title = $row['title'];
                                    $category = $row['category_name'];
                                    $location = $row['location'];
                                    $status = $row['status'];
                                    $date = $row['created_at'];
                                    $description = $row['description'];
                                    if($row['status'] === 'In Progress') {
                                        $statusCSS = 'progress';
                                    } else {
                                        $statusCSS = strtolower($row['status']);
                                    }

                                    echo "<tr>
                                        <td>$id</td>
                                        <td>$title</td>
                                        <td>$category</td>
                                        <td>$location</td>
                                        <td><span class='report-status status-$statusCSS'>$status</span></td>
                                        <td>$date</td>
                                        <td class='table-actions'>
                                        <form method='GET'>
                                            <button class='secondary-button' name='edit' value='$id' type='submit'>Edit</button>
                                            <button class='secondary-button' name='delete' value='$id' type='submit'>Delete</button>
                                        </form>
                                        </td>
                                    </tr>";
                                }

                                if(mysqli_num_rows($result) === 0){
                                    echo "<tr><td colspan='7'>No reports found.</td></tr>";
                                }
                            } else {
                                $error = mysqli_error($con);
                            }                        
                        ?>
                    </tbody>
                </table>
            </div>
            <p class="reports-tip"><strong>Tip:</strong> Pending reports can still be edited or deleted. Once the municipality starts work, reports become read-only.</p>
        </section>

    <!-- bootstrap modal for update -->
    <div class="modal" id="updateModal">
        <div class='modal-dialog modal-dialog-centered modal-dialog-scrollable'>
                <form id="submitReportForm" method="post" enctype="multipart/form-data">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="inputField" value="<?php echo $updating_report_category; ?>" required>
                        <option disabled selected value="">Select a category</option>
                        <?php
                            $statement = "SELECT * FROM Category;";
                            $result = mysqli_query($con, $statement);
                            $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
                            foreach($rows as $row){
                                $id = $row['category_id'];
                                $name = $row['category_name'];
                                echo "<option value='$id'";
                                if($id == $updating_report_category){
                                    echo " selected";
                                }
                                echo ">$name</option>";
                            }
                        ?>
                    </select>
                    <input type="hidden" name="report_id" value="<?php echo $updating_report_id; ?>">
                    <label for="title">Title</label>
                    <input id="title" name="title" class="inputField" type="text" value="<?php echo $updating_report_title; ?>" placeholder="Short title of the problem" required>
                    <label for="description">Description</label>
                    <textarea class="inputField" id="description" name="description" placeholder="Describe the problem in detail..." required><?php echo $updating_report_description; ?></textarea>
                    <label for="location">Location</label>
                    <input id="location" name="location" class="inputField" type="text" value="<?php echo $updating_report_location; ?>" placeholder="Street, area, city" required>
                    <p>The uploaded photo cannot be viewed or modified to ensure privacy and maintain data accuracy.</p>
                    <div class="form-actions">
                        <button type="submit" name="postupdate" class="signupbutton">Save Changes</button>
                        <button type="submit" name="cancel" class="secondary-button" onclick="closeUpdateModal()">Cancel</button>
                    </div>
                </form>  
        </div>
    </div>
    </main>

    <footer>
        <p>&copy 2026 BaladiReports</p>
    </footer>
    <?php if($update_modal != 'hidden'){ ?>
        <script>
            document.getElementById('updateModal').style.display = 'block';
            document.getElementById('updateModal').classList.add('show');
            document.body.classList.add('modal-open');
        </script>
    <?php } ?>
</body>
</html>
