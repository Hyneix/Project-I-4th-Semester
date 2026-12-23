<?php
session_start();

// Only logged in users can see this page
if (!isset($_SESSION['user_id'])) {
    $_SESSION['after_login'] = "my_bookings.php";
    header("Location: login.php");
    exit();
}

include "dbconnection.php";
include "cancel_rule.php";

$user_id = $_SESSION['user_id'];

// Cancel a booking
if (isset($_POST['cancel_booking'])) {

    $booking_id = (int) $_POST['booking_id'];

    // Check the date rule first
    $stmt = $conn->prepare("SELECT check_in_date FROM bookings WHERE booking_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();

    if (!$found || !can_cancel($found['check_in_date'])) {
        header("Location: my_bookings.php?msg=failed");
        exit();
    }

    // "user_id = ?" makes sure users can only cancel their own booking
    $stmt = $conn->prepare("UPDATE bookings SET booking_status = 'Cancelled'
                            WHERE booking_id = ? AND user_id = ?
                            AND booking_status IN ('Pending', 'Approved')");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows == 1) {
        header("Location: my_bookings.php?msg=cancelled");
    } else {
        header("Location: my_bookings.php?msg=failed");
    }
    exit();
}

// Get this user's bookings, newest first
$stmt = $conn->prepare("SELECT b.booking_id, r.room_name, b.check_in_date, b.check_out_date,
                               b.guests, b.total_price, b.booking_status, b.cancel_reason
                        FROM bookings b
                        JOIN rooms r ON b.room_id = r.room_id
                        WHERE b.user_id = ?
                        ORDER BY b.booking_id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings = $stmt->get_result();

$msg = isset($_GET['msg']) ? $_GET['msg'] : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Bookings - Room Booking System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "header.php"; ?>

<div class="container py-4">

    <h2 class="mb-3">My Bookings</h2>

    <p>You can cancel only when check-in is more than <?php echo $cancel_limit_days; ?> days away.</p>

    <?php if ($msg == "cancelled") { ?>
        <div class="alert alert-success">Your booking has been cancelled.</div>
    <?php } elseif ($msg == "failed") { ?>
        <div class="alert alert-danger">This booking cannot be cancelled.</div>
    <?php } ?>

    <?php if ($bookings->num_rows == 0) { ?>

        <p>You have no bookings yet. <a href="Search.php">Find a room</a></p>

    <?php } else { ?>

        <div class="table-box">
            <table class="bookings-table">
                <tr>
                    <th>Room</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Guests</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php while ($row = $bookings->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['room_name']); ?></td>
                        <td><?php echo date("d M Y", strtotime($row['check_in_date'])); ?></td>
                        <td><?php echo date("d M Y", strtotime($row['check_out_date'])); ?></td>
                        <td><?php echo (int) $row['guests']; ?></td>
                        <td>Rs. <?php echo number_format($row['total_price']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($row['booking_status']); ?>
                            <?php if (!empty($row['cancel_reason'])) { ?>
                                <br><small>Reason: <?php echo htmlspecialchars($row['cancel_reason']); ?></small>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($row['booking_status'] != "Cancelled" && can_cancel($row['check_in_date'])) { ?>
                                <form method="POST" onsubmit="return confirm('Cancel this booking?');">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                    <button type="submit" name="cancel_booking" class="btn btn-danger">Cancel</button>
                                </form>
                            <?php } else { ?>
                                -
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>

    <?php } ?>

</div>

<?php include "Footer.php"; ?>

</body>
</html>
