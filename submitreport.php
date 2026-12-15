<?php
session_start();

include 'connect.php';

if(!isset($_SESSION['user_id'])){
  header('Location: signin.php');
  exit;
}

$uploadFailed = 0;
$error ='';

if(isset($_POST['submit'])){
    $category = $_POST['category'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $location = $_POST['location'];
    $file = $_FILES['photo'];
    $photoUrl = '';

    if(isset($file['name']) && $file['name'] != ''){
        $fileName = uniqid() . "_" . basename($file['name']);

        $url = "https://ksawalhab207.blob.core.windows.net/ksawalhab207/$fileName?sv=2026-02-06&ss=b&srt=co&sp=rwctfx&se=2027-03-09T01:46:03Z&st=2026-12-09T17:31:03Z&spr=https,http&sig=Xzhv0pdJW7hh2rolH1EKbPhHi2Wh2v32BBrefWlf3v0%3D";

        $content = file_get_contents($file['tmp_name']);

        $curl = curl_init($url);

        curl_setopt($curl, CURLOPT_PUT, true);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            "x-ms-blob-type: BlockBlob",
            "Content-Type: " . mime_content_type($file['tmp_name'])
        ]);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $content);

        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($status == 201) {
            $photoUrl = "https://ksawalhab207.blob.core.windows.net/ksawalhab207/$fileName";
        } else {
            $uploadFailed = 1;
            $error = "Photo upload failed. Please try again.";
        }
    }

    if($uploadFailed !== 1){
        $user_id = $_SESSION['user_id'];
        $statement = "INSERT INTO baladireports.report (title, description, location, image_url, status, admin_note, created_at, user_id, category_id) VALUES ('$title', '$description', '$location', '$photoUrl', 'Pending', NULL, CURRENT_TIMESTAMP, $user_id, $category);";
        $result = mysqli_query($con, $statement);

        if($result){
            header('Location: myreports.php?created=1');
            exit;
        } else {
            $error = mysqli_error($con);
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
    <script src="js/script.js" defer></script>
    <title>BaladiReport - Submit Report</title>
</head>
<body>
    <header>
        <a href="index.php" class="logo-container">
            <img src="./media/logo.svg" alt="BaladiReport" class="logoimg">
            <p class="appTitle">Baladi<span>Reports</span></p>
        </a>
        <nav>
            <a href="index.php">Home</a>
            <a href="myreports.php">My Reports</a>
            <a style="font-weight: bold;" href="">Submit Report</a>
            <a href="signout.php">Sign Out</a>
        </nav>
        <nav id="mobilenav">
            <img onclick="openSideNav()" src="./media/menu.svg" alt="Menu Icon">
        </nav>
        <div id="sidenav">
            <img onclick="closeSideNav()" src="./media/x.svg">
            <a href="index.php">Home</a>
            <a href="myreports.php">My Reports</a>
            <a style="font-weight: bold;" href="">Submit Report</a>
            <a href="signout.php">Sign Out</a>
        </div>
    </header>
    <main>
        <section class="signuploginhead">
            <h1>Submit a Report</h1>
            <p>Tell the municipality about a problem in your area</p>
        </section>

        <section id="formsection">
            <div class="formcontainer">
                <form id="submitReportForm" method="post" enctype="multipart/form-data">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="inputField" required>
                        <option disabled selected value="">Select a category</option>
                        <?php
                            $statement = "SELECT * FROM Category;";
                            $result = mysqli_query($con, $statement);
                            $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
                            foreach($rows as $row){
                                $id = $row['category_id'];
                                $name = $row['category_name'];
                                echo "<option value='$id'>$name</option>";
                            }
                        ?>
                    </select>
                    <label for="title">Title</label>
                    <input id="title" name="title" class="inputField" type="text" placeholder="Short title of the problem" required>
                    <label for="description">Description</label>
                    <textarea class="inputField" id="description" name="description" placeholder="Describe the problem in detail..." required></textarea>
                    <label for="location">Location</label>
                    <input id="location" name="location" class="inputField" type="text" placeholder="Street, area, city" required>
                    <label for="file">Photo (JPG or PNG)</label>
                    <input id="file" name="photo" class="inputField" type="file" accept="image/jpeg,image/png">
                    <p>The uploaded photo cannot be viewed or modified to ensure privacy and maintain data accuracy.</p>
                    <div class="form-actions">
                        <button type="submit" name="submit" class="signupbutton">Submit Report</button>
                        <button type="reset" class="secondary-button">Cancel</button>
                    </div>
                    <?php
                        if ($error !== '') {
                            echo '<p class="form-error" role="alert">' . $error . '</p>';
                        }
                    ?>
                    <p class="form-error" id="submitReportMessage"></p>
                </form>
            </div>
            <div class="signupdisplay">
                <h3>Tips for a good report</h3>
                <ul>
                    <li>Use a clear, short title</li>
                    <li>Add the exact street or area</li>
                    <li>Attach a clear photo</li>
                    <li>One problem per report</li>
                </ul> 
            </div>
        </section>

        <section class="signuploginhead">
            <h3>What happens next?</h3>
            <div class="howitworkscards">
                <div class="howitworkscard">
                    <img src="./media/user-plus.svg">
                    <h3>1. Received</h3>
                    <p>Your report is saved</p>
                </div>
                <div class="howitworkscard">
                    <img src="./media/flag.svg">
                    <h3>2. Reviewed</h3>
                    <p>Municipality checks it</p>
                </div>
                <div class="howitworkscard">
                    <img src="./media/info.svg">
                    <div id="cardTitle">
                        <h3>3. Resolved</h3>
                        <p>You see the response</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <p>&copy 2026 BaladiReports</p>
    </footer>
</body>
</html>