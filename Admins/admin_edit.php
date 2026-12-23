<?php
include "admin_header.php";
require_privilege('manage_admins');

$edit_id = isset($_GET['admin_id']) ? (int) $_GET['admin_id'] : (int) ($_POST['admin_id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT full_name, username, email FROM admins WHERE admin_id = ?");
mysqli_stmt_bind_param($stmt, "i", $edit_id);
mysqli_stmt_execute($stmt);
$person = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$person) {
    header("Location: manage_admins.php?error=" . urlencode("Admin not found."));
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $person['full_name'] = trim($_POST['full_name']);
    $person['username'] = trim($_POST['username']);
    $person['email'] = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // Is the username or email used by a different admin?
    $stmt = mysqli_prepare($conn, "SELECT admin_id FROM admins WHERE (username = ? OR email = ?) AND admin_id != ?");
    mysqli_stmt_bind_param($stmt, "ssi", $person['username'], $person['email'], $edit_id);
    mysqli_stmt_execute($stmt);
    $taken = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;

    if ($person['full_name'] == "" || $person['username'] == "" || $person['email'] == "") {
        $error = "Name, username and email are required.";
    } elseif (!filter_var($person['email'], FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($taken) {
        $error = "That username or email is already used.";
    } elseif ($password != "" && strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password != $confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE admins SET full_name = ?, username = ?, email = ? WHERE admin_id = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $person['full_name'], $person['username'], $person['email'], $edit_id);
        mysqli_stmt_execute($stmt);

        // Change the password only if a new one was typed
        if ($password != "") {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE admins SET password = ? WHERE admin_id = ?");
            mysqli_stmt_bind_param($stmt, "si", $hash, $edit_id);
            mysqli_stmt_execute($stmt);
        }

        if ($edit_id == $_SESSION['admin_id']) {
            $_SESSION['admin_name'] = $person['full_name'];
        }

        header("Location: manage_admins.php?msg=" . urlencode("Admin updated."));
        exit();
    }
}
?>

<div class="page-top">
    <h1 class="page-title">Edit Admin</h1>
    <a href="manage_admins.php" class="btn btn-outline-dark">Back</a>
</div>

<?php if ($error != "") { ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php } ?>

<div class="box">
    <form method="POST" action="admin_edit.php">
        <input type="hidden" name="admin_id" value="<?php echo $edit_id; ?>">

        <label class="form-label" for="full_name">Full Name</label>
        <input type="text" class="form-control mb-3" id="full_name" name="full_name"
               value="<?php echo htmlspecialchars($person['full_name']); ?>" required>

        <label class="form-label" for="username">Username</label>
        <input type="text" class="form-control mb-3" id="username" name="username"
               value="<?php echo htmlspecialchars($person['username']); ?>" required>

        <label class="form-label" for="email">Email</label>
        <input type="email" class="form-control mb-3" id="email" name="email"
               value="<?php echo htmlspecialchars($person['email']); ?>" required>

        <label class="form-label" for="password">New Password (leave empty to keep the old one)</label>
        <input type="password" class="form-control mb-3" id="password" name="password" minlength="6">

        <label class="form-label" for="confirm_password">Confirm New Password</label>
        <input type="password" class="form-control mb-3" id="confirm_password" name="confirm_password">

        <button type="submit" class="btn btn-dark">Save changes</button>
    </form>
</div>

</div>

<?php include "Footer.php"; ?>
</body>
</html>
