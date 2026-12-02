<?php
require_once 'db.php';
$msg = '';
$err = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    if (!empty($fullname) && !empty($email) && !empty($password)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $err = "Email already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $ins = $conn->prepare("INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
            $ins->bind_param("ssss", $fullname, $email, $hashed, $role);
            
            if ($ins->execute()) {
                $user_id = $ins->insert_id;
                
                // Automatically populate role specific entities
                if ($role === 'patient') {
                    $p_stmt = $conn->prepare("INSERT INTO patient (User_ID, Full_Name, Phone_Number) VALUES (?, ?, '')");
                    $p_stmt->bind_param("is", $user_id, $fullname);
                    $p_stmt->execute();
                    $p_stmt->close();
                } elseif ($role === 'doctor') {
                    $d_stmt = $conn->prepare("INSERT INTO doctor (User_ID, Full_Name, Email) VALUES (?, ?, ?)");
                    $d_stmt->bind_param("iss", $user_id, $fullname, $email);
                    $d_stmt->execute();
                    $d_stmt->close();
                }
                $msg = "Account registered successfully! <a href='login.php'>Login here</a>.";
            } else {
                $err = "Registration failed.";
            }
            $ins->close();
        }
        $stmt->close();
    } else {
        $err = "Please fill in all required fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Hospital System - Register</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-wrapper">
  <div class="auth-box">
    <h2 style="margin-bottom: 18px; text-align: center;">Register Account</h2>
    <?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    
    <form action="register.php" method="POST">
      <div class="form-group" style="margin-bottom: 14px;">
        <label>Full Name</label>
        <input type="text" name="fullname" required>
      </div>
      <div class="form-group" style="margin-bottom: 14px;">
        <label>Email Address</label>
        <input type="email" name="email" required>
      </div>
      <div class="form-group" style="margin-bottom: 14px;">
        <label>Account Role</label>
        <select name="role" required>
          <option value="patient">Patient</option>
          <option value="doctor">Doctor</option>
          <option value="admin">Admin / Receptionist</option>
        </select>
      </div>
      <div class="form-group" style="margin-bottom: 20px;">
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <button type="submit" class="btn" style="width: 100%;">Create Account</button>
    </form>
    <p style="margin-top: 15px; text-align: center; font-size: 0.85rem;">
      Already have an account? <a href="login.php">Sign In</a>
    </p>
  </div>
</body>
</html>