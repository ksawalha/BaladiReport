<?php
session_start();

if(!isset($_SESSION['user_id'])){
  header('Location: signin.php');
  exit;
}

include 'connect.php';

$uploadFailed = 0;
$error ='';

function uploadToAzureBlob(string $putUrl, string $filePath, string $contentType): bool {
    if (function_exists('curl_init')) {
        $ch = curl_init($putUrl);
        $content = file_get_contents($filePath);
        if ($ch === false || $content === false) {
            return false;
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $content,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'x-ms-blob-type: BlockBlob',
                "Content-Type: $contentType",
                'Content-Length: ' . strlen($content),
            ],
        ]);
        curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $statusCode === 201;
    }

    if (in_array('https', stream_get_wrappers(), true)) {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return false;
        }
        $context = stream_context_create([
            'http' => [
                'method' => 'PUT',
                'header' => "x-ms-blob-type: BlockBlob\r\nContent-Type: $contentType\r\nContent-Length: " . strlen($content) . "\r\n",
                'content' => $content,
                'ignore_errors' => true,
            ]
        ]);
        @file_get_contents($putUrl, false, $context);
        $headers = http_get_last_response_headers();
        return isset($headers[0]) && str_contains($headers[0], '201');
    }

    $curlBin = PHP_OS_FAMILY === 'Windows' ? 'curl.exe' : 'curl';
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = @proc_open(
        [
            $curlBin,
            '-sS',
            '-w',
            "\n%{http_code}",
            '-X',
            'PUT',
            '-H',
            'x-ms-blob-type: BlockBlob',
            '-H',
            "Content-Type: $contentType",
            '--upload-file',
            $filePath,
            $putUrl,
        ],
        $descriptors,
        $pipes
    );
    if (!is_resource($proc)) {
        return false;
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($proc);
    if ($exitCode !== 0 || $stdout === false) {
        return false;
    }
    $lines = explode("\n", trim($stdout));
    return end($lines) === '201';
}

if(isset($_POST['submit'])){
    $category = (int)$_POST['category'];
    $title = mysqli_real_escape_string($con, $_POST['title']);
    $description = mysqli_real_escape_string($con, $_POST['description']);
    $location = mysqli_real_escape_string($con, $_POST['location']);
    $file = $_FILES['photo'] ?? null;
    $photoUrl = '';

    if($file && $file['error'] === UPLOAD_ERR_OK){
        $imageInfo = getimagesize($file['tmp_name']);
        $contentType = $imageInfo['mime'] ?? '';

        if($contentType !== 'image/jpeg' && $contentType !== 'image/png'){
            $uploadFailed = 1;
            $error = "Please choose a JPG or PNG image.";
        } else {
            $ext = $contentType === 'image/png' ? '.png' : '.jpg';
            $base = pathinfo(basename($file['name']), PATHINFO_FILENAME);
            $safeBase = substr(preg_replace('/[^A-Za-z0-9._-]/', '_', $base), 0, 24);
            $safeBase = $safeBase !== '' ? $safeBase : 'photo';
            $fileName = uniqid() . "_" . $safeBase . $ext;
            $sas = "sv=2026-02-06&ss=b&srt=co&sp=rwctfx&se=2027-03-09T01:46:03Z&st=2026-12-09T17:31:03Z&spr=https,http&sig=Xzhv0pdJW7hh2rolH1EKbPhHi2Wh2v32BBrefWlf3v0%3D";
            $url = "https://ksawalhab207.blob.core.windows.net/ksawalhab207/$fileName?$sas";

            if(uploadToAzureBlob($url, $file['tmp_name'], $contentType)){
                $photoUrl = $url;
            } else {
                $uploadFailed = 1;
                $error = "Photo upload failed. Please try again.";
            }
        }
    } elseif($file && $file['error'] !== UPLOAD_ERR_NO_FILE){
        $uploadFailed = 1;
        $error = "Photo upload failed. Please try again.";
    }

    if($uploadFailed !== 1){
        $user_id = (int)$_SESSION['user_id'];
        $escapedPhotoUrl = mysqli_real_escape_string($con, $photoUrl);
        $statement = "INSERT INTO baladireports.report (title, description, location, image_url, status, admin_note, created_at, user_id, category_id) VALUES ('$title', '$description', '$location', '$escapedPhotoUrl', 'Pending', NULL, CURRENT_TIMESTAMP, $user_id, $category);";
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
            <span class="nav-greeting">Hi, <?php echo htmlspecialchars($_SESSION["username"] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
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
            <span class="nav-greeting">Hi, <?php echo htmlspecialchars($_SESSION["username"] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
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