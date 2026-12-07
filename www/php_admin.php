<?php 

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['isAdmin'])) {
    header("Location: php_home.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require "php_connection.php"; 

// genres
$genres = ['Action','Adventure','Animation/Family','Comedy','Drama','Horror','Mystery','Romance','Sci-Fi','Sport'];

function saveUpload($field, $folder, $types) {
    $file = $_FILES[$field] ?? null;
    if ($file && $file['error'] === UPLOAD_ERR_NO_FILE) {
    return null;   // nothing chosen, so store NULL
    }
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Upload failed for $field. File is too large or something else went wrong.");
    }
    $type = mime_content_type($file['tmp_name']);
    if (!isset($types[$type])) {
        throw new RuntimeException("Wrong file type for $field.");
    }
    if (!is_dir(__DIR__ . "/$folder")) {
        mkdir(__DIR__ . "/$folder");
    }
    $path = "$folder/" . uniqid($folder . "-") . "." . $types[$type];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/$path")) {
        throw new RuntimeException("Could not save the file for $field.");
    }
    return $path;
}

$result = $conn->query("SELECT movieID, title, movieImg, trailer FROM Movie ORDER BY title");

// form submission ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $panel  = 'gridA';
    $saved  = [];
 
    try {
        if (empty($_POST)) {
            throw new RuntimeException("Upload too large. Raise post_max_size in php.ini.");
        }
 
        if ($action === 'addMovie') {
            $title    = trim($_POST['title']);
            $genre    = $_POST['genre'];
            $summary  = trim($_POST['summary']);
            $year     = (int) $_POST['releaseYear'];
            $director = trim($_POST['director']);
            $cast     = trim($_POST['movieCast']);
            $rating   = $_POST['contentRating'];
            $time     = trim($_POST['movieTime']);
            $language = trim($_POST['language']);
 
            if ($title === '' || !in_array($genre, $genres, true)) {
                throw new RuntimeException("A title and genre are required.");
            }
 
            $image = saveUpload('movieImg', 'images',
                ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif']);
            $saved[] = $image;
            $trailer = saveUpload('trailer', 'trailers',
                ['video/mp4' => 'mp4', 'video/webm' => 'webm']);
            $saved[] = $trailer;
 
            $stmt = $conn->prepare(
                "INSERT INTO Movie (title, movieImg, genre, summary, releaseYear, director,
                                    movieCast, contentRating, movieTime, language, trailer)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssissssss", $title, $image, $genre, $summary, $year,
                              $director, $cast, $rating, $time, $language, $trailer);
            $stmt->execute();
            $message = "Added \"$title\".";
 
        } elseif ($action === 'deleteMovie') {
            $panel   = 'gridB';
            $movieID = (int) $_POST['movieID'];
 
            $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM Rental WHERE movieID = ?");
            $stmt->bind_param("i", $movieID);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()['total'] > 0) {
                throw new RuntimeException("That movie has rental records, so it can't be removed.");
            }
 
            $stmt = $conn->prepare("DELETE FROM Movie WHERE movieID = ?");
            $stmt->bind_param("i", $movieID);
            $stmt->execute();
            $message = $stmt->affected_rows ? "Movie removed." : "No movie was removed.";
 
        } elseif ($action === 'editUser') {
            $panel     = 'gridC';
            $userID    = (int) $_POST['userID'];
            $firstName = trim($_POST['firstName']);
            $lastName  = trim($_POST['lastName']);
            $email     = trim($_POST['userEmail']);
            $address   = trim($_POST['userAddress']);
            $phone     = trim($_POST['userPhoneNum']);
            $makeAdmin = isset($_POST['isAdmin']);
 
            if ($lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException("A last name and valid email are required.");
            }
            if ($userID === (int) $_SESSION['userID'] && !$makeAdmin) {
                throw new RuntimeException("You can't remove your own admin rights.");
            }
 
            $stmt = $conn->prepare("SELECT userID FROM Users WHERE userEmail = ? AND userID <> ?");
            $stmt->bind_param("si", $email, $userID);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                throw new RuntimeException("Another account already uses that email.");
            }
 
            $adminID = $makeAdmin ? $userID : null;
            $stmt = $conn->prepare(
                "UPDATE Users SET firstName = ?, lastName = ?, userEmail = ?,
                                  userAddress = ?, userPhoneNum = ?, adminID = ?
                 WHERE userID = ?");
            $stmt->bind_param("sssssii", $firstName, $lastName, $email,
                              $address, $phone, $adminID, $userID);
            $stmt->execute();
 
            if ($userID === (int) $_SESSION['userID']) {
                $_SESSION['firstName'] = $firstName;
                $_SESSION['lastName']  = $lastName;
                $_SESSION['email']     = $email;
            }
            $message = "User updated.";
 
        } else {
            throw new RuntimeException("Unknown action.");
        }
    } catch (Exception $e) {
        foreach (array_filter($saved) as $path) {
            unlink(__DIR__ . "/$path");
        }
        $message = $e->getMessage();
    }
 
    $_SESSION['adminFlash'] = ['message' => $message, 'panel' => $panel];
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ============================================================================

$movies = $conn->query("SELECT movieID, title FROM Movie ORDER BY title")->fetch_all(MYSQLI_ASSOC);
$users  = $conn->query("SELECT userID, firstName, lastName, userEmail, userAddress, userPhoneNum, adminID
                        FROM Users ORDER BY userEmail")->fetch_all(MYSQLI_ASSOC);
 
$flash = $_SESSION['adminFlash'] ?? null;
unset($_SESSION['adminFlash']);

require "php_navbar.php";
?>



  <div class="adminButtonsBox">  
    <button class="adminButtons" id="btn1"> Add Movie </button>
    <button class="adminButtons" id="btn2"> Remove Movie </button>
    <button class="adminButtons" id="btn3"> Edit Users </button>
  </div>

  <?php if ($flash): ?>
    <p style="color: #FFA903; text-align: center; font-size: 25px;">
        <?= htmlspecialchars($flash['message']) ?>
    </p>
  <?php endif; ?>


<form id="gridA" class="grid-container" method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="addMovie">
 
    <div><h1 style="text-align: center;">Add Movie</h1></div>
        <div class="grid-item-A">
            <label for="movieAdd">Enter Movie Title:</label><br>
            <input type="text" id="movieAdd" name="title" required>
        </div>
    <div class="grid-item-A">
        <label for="movImageUpload">Upload movie poster (Optional):</label><br>
        <input type="file" id="movImageUpload" name="movieImg" accept="image/*">
        <img id="image-preview" alt="Image preview" style="max-width: 300px; display: none;">
    </div>
    <div class="grid-item-A">
        <label for="genreDropdown">Select the Genre:</label><br>
        <select id="genreDropdown" name="genre" required>
            <option value="">Please Select a Genre</option>
            <?php foreach ($genres as $g): ?>
                <option value="<?= $g ?>"><?= $g ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="grid-item-A">
        <label for="movSummary">Enter Summary:</label><br>
        <textarea id="movSummary" name="summary" rows="4" cols="50" required></textarea>
    </div>
    <div class="grid-item-A">
        <label for="movYear">Enter Release Year:</label><br>
        <input type="number" id="movYear" name="releaseYear" min="1888" max="2100" required>
    </div>
    <div class="grid-item-A">
        <label for="movDirector">Enter The Director:</label><br>
        <input type="text" id="movDirector" name="director" required>
    </div>
    <div class="grid-item-A">
        <label for="movCast">Enter The Cast:<br>Example: First Last, First Last, First Last</label><br>
        <input type="text" id="movCast" name="movieCast" required>
    </div>
    <div class="grid-item-A">
        <label for="movRating">Select The Content Rating:</label><br>
        <select id="movRating" name="contentRating" required>
            <option>G</option>
            <option>PG</option>
            <option>PG-13</option>
            <option>R</option>
            <option>Not Rated</option>
        </select>
    </div>
    <div class="grid-item-A">
        <label for="movTime">Enter The Runtime (example: 1h 45min):</label><br>
        <input type="text" id="movTime" name="movieTime" required>
    </div>
    <div class="grid-item-A">
        <label for="movLang">Enter The Language:</label><br>
        <input type="text" id="movLang" name="language" required>
    </div>
    <div class="grid-item-A">
        <label for="movVideoUpload">Upload the Trailer (mp4 or webm) (Optional):</label><br>
        <input type="file" id="movVideoUpload" name="trailer" accept="video/mp4,video/webm">
        <video id="video-preview" controls style="max-width: 500px; display: none;"></video>
    </div>
    <div class="grid-item-A">
        <label for="addMovChk">Is all information correct?</label>
        <input type="checkbox" id="addMovChk" required><br>
        <button type="submit">Submit</button>
    </div>
</form>
 
<form id="gridB" class="grid-container" method="post">
    <input type="hidden" name="action" value="deleteMovie">
 
    <div class="RmMovHead"><h1>Remove Movie</h1></div>
    <div class="grid-item-B">
        <label for="movieDropdown">Select the Movie:</label><br>
        <select id="movieDropdown" name="movieID" required>
            <option value="">Please Select a Movie</option>
            <?php foreach ($movies as $m): ?>
                <option value="<?= $m['movieID'] ?>"><?= htmlspecialchars($m['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="grid-item-B">
        <label for="deleteMovChk">Are you sure you want to delete this movie?</label>
        <input type="checkbox" id="deleteMovChk" required><br><br>
        <button type="submit">Submit</button>
    </div>
</form>
 
<form id="gridC" class="grid-container" method="post">
    <input type="hidden" name="action" value="editUser">
 
    <div class="RmMovHead"><h1>Edit Users</h1></div>
    <div class="grid-item-A">
        <label for="userDropdown">Select the User:</label><br>
        <select id="userDropdown" name="userID" required>
            <option value="">Please Select a User</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= $u['userID'] ?>"><?= htmlspecialchars($u['userEmail']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="grid-item-A">
        <label for="editFirstName">First Name:</label><br>
        <input type="text" id="editFirstName" name="firstName" maxlength="50">
    </div>
    <div class="grid-item-A">
        <label for="editLastName">Last Name:</label><br>
        <input type="text" id="editLastName" name="lastName" maxlength="50" required>
    </div>
    <div class="grid-item-A">
        <label for="editEmail">Email:</label><br>
        <input type="email" id="editEmail" name="userEmail" maxlength="50" required>
    </div>
    <div class="grid-item-A">
        <label for="editAddress">Address:</label><br>
        <input type="text" id="editAddress" name="userAddress" maxlength="150">
    </div>
    <div class="grid-item-A">
        <label for="editPhone">Phone Number:</label><br>
        <input type="text" id="editPhone" name="userPhoneNum" maxlength="30">
    </div>
    <div class="grid-item-A">
        <label for="editIsAdmin">Admin account?</label>
        <input type="checkbox" id="editIsAdmin" name="isAdmin"><br><br>
        <button type="submit">Save Changes</button>
    </div>
</form>

<script>
const gridA = document.getElementById('gridA');
const gridB = document.getElementById('gridB');
const gridC = document.getElementById('gridC');
const imagePreview = document.getElementById('image-preview');
const videoPreview = document.getElementById('video-preview');

if (btn1) {
    btn1.addEventListener('click', function() {
        gridA.style.display = 'grid';
        gridB.style.display = 'none';
        gridC.style.display = 'none';
    });
}

if (btn2) {
    btn2.addEventListener('click', function() {
        gridA.style.display = 'none';
        gridB.style.display = 'grid';
        gridC.style.display = 'none';
    });
}

if (btn3) {
    btn3.addEventListener('click', function() {
        gridA.style.display = 'none';
        gridB.style.display = 'none';
        gridC.style.display = 'grid';
    });
}

if (movImageUpload) {
    movImageUpload.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            imagePreview.src = URL.createObjectURL(file);
            imagePreview.style.display = 'block';
        }
    });
}

/* Video Media Preview */
if (movVideoUpload) {
    movVideoUpload.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            videoPreview.src = URL.createObjectURL(file);
            videoPreview.style.display = 'block';
            videoPreview.load();
        }
    });
}
</script>

<?php require "php_footer.php"; ?>