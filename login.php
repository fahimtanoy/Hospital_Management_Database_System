<?php
require_once 'db.php';
$err = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (!empty($email) && !empty($password)) {
        $stmt = $conn->prepare("SELECT id, fullname, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($user = $res->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_role'] = $user['role'];

                // Attach Doctor or Patient ID context
                if ($user['role'] === 'doctor') {
                    $d = $conn->query("SELECT Doctor_ID FROM doctor WHERE User_ID = " . $user['id'])->fetch_assoc();
                    $_SESSION['doctor_id'] = $d ? $d['Doctor_ID'] : null;
                } elseif ($user['role'] === 'patient') {
                    $p = $conn->query("SELECT Patient_ID FROM patient WHERE User_ID = " . $user['id'])->fetch_assoc();
                    $_SESSION['patient_id'] = $p ? $p['Patient_ID'] : null;
                }

                header("Location: dashboard.php");
                exit();
            } else {
                $err = "Invalid credentials entered.";
            }
        } else {
            $err = "No account found with that email.";
        }
        $stmt->close();
    } else {
        $err = "Please enter both email and password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Hospital System - Login</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-wrapper">
  <div class="auth-box">
    <h2 style="margin-bottom: 18px; text-align: center;">Portal Sign In</h2>
    <?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>
    
    <form action="login.php" method="POST">
      <div class="form-group" style="margin-bottom: 14px;">
        <label>Email Address</label>
        <input type="email" name="email" required>
      </div>
      <div class="form-group" style="margin-bottom: 20px;">
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <button type="submit" class="btn" style="width: 100%;">Sign In</button>
    </form>
    <p style="margin-top: 15px; text-align: center; font-size: 0.85rem;">
      New user? <a href="register.php">Register here</a>
    </p>
  </div>
</body>
</html>