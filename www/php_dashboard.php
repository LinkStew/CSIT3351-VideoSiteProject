<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require "php_connection.php";

if (!isset($_SESSION['userID'])) {
    header("Location: php_login.php");
    exit;
}
$userID = $_SESSION['userID'];

$stmt = $conn->prepare("SELECT firstName, lastName, userEmail FROM Users WHERE userID = ?");
$stmt->bind_param("i", $userID);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare(
    "SELECT m.title, r.returnDate,
            (r.returnDate IS NULL OR r.returnDate > NOW()) AS isCurrent
     FROM Rental r
     JOIN Movie m ON m.movieID = r.movieID
     WHERE r.userID = ?
     ORDER BY r.rentDate DESC");
$stmt->bind_param("i", $userID);
$stmt->execute();

$current = [];
$previous = [];
foreach ($stmt->get_result() as $row) {
    if ($row['isCurrent']) $current[] = $row;
    else $previous[] = $row;
}

function showRentals($rentals) { ?>
    <div class="rentalGrid">
        <div class="rentalGridHead"><h3>Movie Name</h3></div>
        <div class="rentalGridHead"><h3>Status</h3></div>
        <div class="rentalGridHead"><h3>Return Date</h3></div>

        <?php foreach ($rentals as $r): ?>
            <div class="rentalGridLabel"><p><?= htmlspecialchars($r['title']) ?></p></div>
            <div class="rentalGridLabel"><p>Rented</p></div>
            <div class="rentalGridLabel"><p><?= $r['returnDate'] ? date("m/d/Y", strtotime($r['returnDate'])) : "Not returned" ?></p></div>
        <?php endforeach; ?>
    </div>
<?php }

require "php_navbar.php";
?>

<?php if (!empty($_SESSION['isAdmin'])): ?>
    <div class="profileGridHead" style="margin-top: 40px;">
        <a href="php_admin.php" class="adminButton" id="rentBtn">Admin Panel</a>
    </div>
<?php endif; ?>

<div class="profileGrid">
    <div class="profileGridHead"><h1>Account</h1></div>

    <div class="profileGridLabel"><p>Name:</p></div>
    <div class="profileGridInfo"><p><?= htmlspecialchars($user['firstName'] . " " . $user['lastName']) ?></p></div>

    <div class="profileGridLabel"><p>Email:</p></div>
    <div class="profileGridInfo"><p><?= htmlspecialchars($user['userEmail']) ?></p></div>

    <div class="profileGridHead"><h1>Current Rentals:</h1></div>
    <?php showRentals($current); ?>

    <div class="profileGridHead"><h1>Previous Rentals:</h1></div>
    <?php showRentals($previous); ?>
</div>

<?php require "php_footer.php"; ?>