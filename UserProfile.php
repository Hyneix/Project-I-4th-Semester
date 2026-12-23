<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include "dbconnection.php";

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];

$upload_msg = "";
$profile_error = "";

// Save new name and phone number
if (isset($_POST['save_details'])) {

    $new_name = trim($_POST['full_name']);
    $new_phone = trim($_POST['phone']);

    // Login works with the name, so two users cannot have the same one
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE full_name = ? AND user_id != ?");
    $stmt->bind_param("si", $new_name, $user_id);
    $stmt->execute();
    $name_taken = $stmt->get_result()->num_rows > 0;

    if (!preg_match("/^[A-Za-z ]+$/", $new_name)) {
        $profile_error = "Name should contain only letters and spaces.";
    } elseif (!preg_match("/^[0-9]{10}$/", $new_phone)) {
        $profile_error = "Phone number must be exactly 10 digits.";
    } elseif ($name_taken) {
        $profile_error = "That name is already used.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $new_name, $new_phone, $user_id);
        $stmt->execute();

        $_SESSION['full_name'] = $new_name; // so the header shows the new name
        header("Location: UserProfile.php?saved=details");
        exit();
    }
}

// Change password
if (isset($_POST['change_password'])) {

    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $saved = $stmt->get_result()->fetch_assoc();

    if (!password_verify($current, $saved['password'])) {
        $profile_error = "Current password is wrong.";
    } elseif (strlen($new) < 6) {
        $profile_error = "New password must be at least 6 characters.";
    } elseif ($new !== $confirm) {
        $profile_error = "New passwords do not match.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->bind_param("si", $hash, $user_id);
        $stmt->execute();

        header("Location: UserProfile.php?saved=password");
        exit();
    }
}

$sql = "SELECT full_name, phone, created_at FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$account_created = date("m/d/Y", strtotime($user['created_at']));

$stmt->close();


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['profile_pic'])) {

    $upload_folder = "uploads/";

    if (!is_dir($upload_folder)) {
        mkdir($upload_folder, 0755, true);
    }

    $tmp_file = $_FILES['profile_pic']['tmp_name'];
    $image_info = false;

    if ($_FILES['profile_pic']['error'] == 0) {
        $image_info = @getimagesize($tmp_file);
    }

    if ($_FILES['profile_pic']['error'] != 0) {
        $upload_msg = "Upload failed.";
    } elseif ($_FILES['profile_pic']['size'] > 2 * 1024 * 1024) {
        $upload_msg = "Photo must be smaller than 2 MB.";
    } elseif ($image_info === false || !in_array($image_info['mime'], ["image/jpeg", "image/png"])) {
        $upload_msg = "Please choose a JPG or PNG image.";
    } else {
        $file = $upload_folder . "user_" . $user_id . ".jpg";

        if (move_uploaded_file($tmp_file, $file)) {
            $upload_msg = "Photo updated!";
        } else {
            $upload_msg = "Upload failed.";
        }
    }
}

// This user's messages that have a reply
$stmt = $conn->prepare("SELECT subject, message, reply FROM contact_messages
                        WHERE user_id = ? AND reply IS NOT NULL
                        ORDER BY message_id DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$replies = $stmt->get_result();
$stmt->close();

$profile_pic = "uploads/user_" . $user_id . ".jpg";
$has_profile_pic = file_exists($profile_pic);


$sql = "SELECT r.room_name, b.booking_status,
               COALESCE(b.check_in_date, b.booking_date) AS stay_date
        FROM bookings b
        JOIN rooms r ON r.room_id = b.room_id
        WHERE b.user_id = ?
        AND COALESCE(b.check_in_date, b.booking_date) >= CURDATE()
        AND b.booking_status IN ('Pending', 'Approved')
        ORDER BY stay_date ASC
        LIMIT 4";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$upcoming_result = $stmt->get_result();

$stmt->close();


$sql = "SELECT r.room_name, b.booking_status, b.cancel_reason,
               COALESCE(b.check_in_date, b.booking_date) AS stay_date
        FROM bookings b
        JOIN rooms r ON r.room_id = b.room_id
        WHERE b.user_id = ?
        AND (COALESCE(b.check_in_date, b.booking_date) < CURDATE()
             OR b.booking_status = 'Cancelled')
        ORDER BY stay_date DESC
        LIMIT 5";

$stmt2 = $conn->prepare($sql);
$stmt2->bind_param("i", $user_id);
$stmt2->execute();

$history_result = $stmt2->get_result();

$stmt2->close();


$sql = "SELECT COUNT(*) AS total
        FROM bookings
        WHERE user_id = ?";

$stmt4 = $conn->prepare($sql);
$stmt4->bind_param("i", $user_id);
$stmt4->execute();

$count_result = $stmt4->get_result();
$total_bookings = $count_result->fetch_assoc()['total'];

$stmt4->close();


function timeAgo($date)
{
    $difference = time() - strtotime($date);

    if ($difference < 86400) {
        return "Today";
    }

    if ($difference < 604800) {
        return floor($difference / 86400) . " days ago";
    }

    if ($difference < 2592000) {
        return floor($difference / 604800) . " weeks ago";
    }

    if ($difference < 31536000) {
        return floor($difference / 2592000) . " months ago";
    }

    return floor($difference / 31536000) . " years ago";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Profile - Room Booking System</title>

    <link rel="stylesheet" href="style.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f9fa;
            color: #212529;
        }

        .card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #212529;
        }

        .card-body {
            padding: 20px;
        }

        .card-title {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #555;
        }

        .profile-avatar,
        .profile-pic-img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto;
        }

        .profile-avatar {
            background-color: #555;
            text-align: center;
            line-height: 100px;
            font-size: 32px;
            color: #fff;
        }

        .profile-pic-img {
            object-fit: cover;
            display: block;
        }

        .profile-name {
            text-align: center;
            font-size: 17px;
            font-weight: bold;
            margin-top: 10px;
        }

        .change-photo {
            text-align: center;
            margin-top: 8px;
        }

        .change-photo label {
            color: #888;
            font-size: 12px;
            cursor: pointer;
        }

        .change-photo label:hover {
            color: #333;
        }

        .section-heading {
            font-size: 12px;
            color: #888;
            margin-bottom: 8px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .info-label {
            color: #888;
        }

        .info-value {
            color: #333;
        }

        .notification-box {
            background-color: #f1f3f5;
            padding: 12px;
            border-radius: 6px;
            margin-top: 15px;
        }

        .notification-box p {
            font-size: 11px;
            color: #666;
            margin: 0;
            line-height: 1.5;
        }

        .notification-box strong {
            color: #212529;
        }

        .booking-item {
            background-color: #f8f9fa;
            border: 1px solid #eee;
            padding: 10px;
            margin-bottom: 8px;
            border-radius: 4px;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
        }

        .booking-date {
            color: #888;
            font-size: 12px;
        }

        .history-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        .history-item:last-child {
            border-bottom: none;
        }

        .history-arrow {
            float: right;
            color: #aaa;
            font-size: 14px;
        }

        footer {
            margin-top: 40px;
            padding: 20px 0;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <?php include "header.php"; ?>


    <div class="container py-4">

        <div class="profile-layout">

            <div>

                <div class="card">

                    <div class="card-body text-center">

                        <?php if ($has_profile_pic) { ?>

                            <img src="<?php echo $profile_pic; ?>?t=<?php echo time(); ?>"
                                class="profile-pic-img"
                                alt="Profile">

                        <?php } else { ?>

                            <div class="profile-avatar">
                                <?php
                                $name_parts = explode(" ", $user_name);
                                echo strtoupper(substr($name_parts[0], 0, 1));
                                ?>
                            </div>

                        <?php } ?>

                        <div class="change-photo">

                            <form method="POST" enctype="multipart/form-data">

                                <input type="file"
                                    name="profile_pic"
                                    id="profile_pic"
                                    style="display:none;"
                                    onchange="this.form.submit();">

                                <label for="profile_pic">
                                    &#128247; Change Photo
                                </label>

                            </form>

                            <?php if ($upload_msg != "") { ?>

                                <small class="text-success">
                                    <?php echo $upload_msg; ?>
                                </small>

                            <?php } ?>

                        </div>

                        <div class="profile-name">
                            <?php echo htmlspecialchars($user_name); ?>
                        </div>

                        <button type="button" class="btn btn-dark mt-3" onclick="toggleEdit()">Edit profile</button>

                        <div class="text-start" style="margin-top:20px;">

                            <p class="section-heading">
                                Account info:
                            </p>

                            <div class="info-row">

                                <span class="info-label">
                                    Account Created
                                </span>

                                <span class="info-value">
                                    <?php echo $account_created; ?>
                                </span>

                            </div>

                            <div class="info-row">

                                <span class="info-label">
                                    User ID
                                </span>

                                <span class="info-value">
                                    <?php echo $user_id; ?>
                                </span>

                            </div>

                        </div>

                        <div class="notification-box text-start">

                            <p>
                                <strong>
                                    Welcome back!
                                </strong>
                            </p>

                            <p style="margin-top:5px;">
                                You have <?php echo $total_bookings; ?> total
                                booking(s). Manage your room bookings from this panel.
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            <div>

                <?php if ($profile_error != "") { ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($profile_error); ?></div>
                <?php } elseif (isset($_GET['saved'])) { ?>
                    <div class="alert alert-success">Your changes have been saved.</div>
                <?php } ?>

                <!-- Hidden until "Edit profile" is clicked. It stays open if there is an error. -->
                <div id="edit_box" style="display: <?php echo $profile_error != "" ? "block" : "none"; ?>;">

                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">Edit profile</h6>

                        <form method="POST" action="UserProfile.php">
                            <label for="full_name">Full Name</label>
                            <input type="text" class="form-control mb-3" id="full_name" name="full_name"
                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>

                            <label for="phone">Phone</label>
                            <input type="text" class="form-control mb-3" id="phone" name="phone"
                                   value="<?php echo htmlspecialchars((string) $user['phone']); ?>" required>

                            <button type="submit" name="save_details" class="btn btn-dark">Save changes</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">Change password</h6>

                        <form method="POST" action="UserProfile.php" onsubmit="return checkPassword()">
                            <label for="current_password">Current password</label>
                            <input type="password" class="form-control mb-3" id="current_password" name="current_password" required>

                            <label for="new_password">New password (at least 6 characters)</label>
                            <input type="password" class="form-control mb-3" id="new_password" name="new_password" minlength="6" required>

                            <label for="confirm_password">Confirm new password</label>
                            <input type="password" class="form-control mb-3" id="confirm_password" name="confirm_password" required>

                            <button type="submit" name="change_password" class="btn btn-dark">Change password</button>
                        </form>
                    </div>
                </div>

                </div>

                <?php if ($replies->num_rows > 0) { ?>
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Replies to your messages</h6>

                            <?php while ($row = $replies->fetch_assoc()) { ?>
                                <div class="history-item">
                                    <strong><?php echo htmlspecialchars($row['subject']); ?></strong>
                                    <div class="text-muted">You: <?php echo htmlspecialchars($row['message']); ?></div>
                                    <div>Reply: <?php echo nl2br(htmlspecialchars($row['reply'])); ?></div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>

                <div class="card">

                    <div class="card-body">

                        <h6 class="card-title">
                            Upcoming bookings
                            <a href="my_bookings.php" class="float-end small">View all</a>
                        </h6>

                        <?php if ($upcoming_result->num_rows > 0) { ?>

                            <?php while ($row = $upcoming_result->fetch_assoc()) { ?>

                                <?php
                                $display_name = $row['room_name'];

                                $date = date(
                                    "M j",
                                    strtotime($row['stay_date'])
                                );
                                ?>

                                <div class="booking-item">

                                    <span>
                                        &#128205;
                                        <?php echo htmlspecialchars($display_name); ?>
                                    </span>

                                    <span class="booking-date">
                                        <?php echo $date; ?> &middot; <?php echo htmlspecialchars($row['booking_status']); ?>
                                    </span>

                                </div>

                            <?php } ?>

                        <?php } else { ?>

                            <div class="empty-msg">
                                No upcoming bookings
                            </div>

                        <?php } ?>

                    </div>

                </div>


                <div class="card">

                    <div class="card-body">

                        <h6 class="card-title">
                            Booking history
                        </h6>

                        <?php if ($history_result->num_rows > 0) { ?>

                            <?php while ($row = $history_result->fetch_assoc()) { ?>

                                <?php
                                $display_name = $row['room_name'];

                                $ago = ($row['booking_status'] == 'Cancelled') ? 'Cancelled' : timeAgo($row['stay_date']);
                                ?>

                                <div class="history-item">

                                    <span>
                                        &#128336;
                                        <?php echo htmlspecialchars($display_name); ?>
                                    </span>

                                    <span class="history-arrow">
                                        &#8250;
                                    </span>

                                    <br>

                                    <small class="text-muted">
                                        <?php echo $ago; ?>
                                    </small>

                                    <?php if (!empty($row['cancel_reason'])) { ?>
                                        <div>Message from admin: <?php echo htmlspecialchars($row['cancel_reason']); ?></div>
                                    <?php } ?>

                                </div>

                            <?php } ?>

                        <?php } else { ?>

                            <div class="empty-msg">
                                No booking history
                            </div>

                        <?php } ?>

                    </div>

                </div>

            </div>




        </div>

    </div>

    <?php include "Footer.php"; ?>

    <script>
        function toggleEdit() {
            var box = document.getElementById("edit_box");

            if (box.style.display == "none") {
                box.style.display = "block";
                box.scrollIntoView();
            } else {
                box.style.display = "none";
            }
        }

        function checkPassword() {
            var newPassword = document.getElementById("new_password").value;
            var confirmPassword = document.getElementById("confirm_password").value;

            if (newPassword != confirmPassword) {
                alert("New passwords do not match.");
                return false;
            }
            return true;
        }
    </script>


</body>

</html>