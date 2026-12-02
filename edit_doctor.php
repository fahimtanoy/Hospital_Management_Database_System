<?php
require_once 'db.php';
checkAuth(['admin']);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['full_name']);
    $spec   = trim($_POST['specialization']);
    $email  = trim($_POST['email']);
    $phone  = trim($_POST['phone']);
    $qual   = trim($_POST['qualification']);
    $fee    = floatval($_POST['fee']);
    $dept   = intval($_POST['department_id']);
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE doctor SET Full_Name = ?, Specialization = ?, Phone_Number = ?, Email = ?, Qualification = ?, Consultation_Fee = ?, Employment_Status = ?, Department_ID = ? WHERE Doctor_ID = ?");
    $stmt->bind_param("sssssdsii", $name, $spec, $phone, $email, $qual, $fee, $status, $dept, $id);
    if ($stmt->execute()) {
        header("Location: doctors.php");
        exit();
    } else {
        $err = "Error updating doctor record.";
    }
    $stmt->close();
}

$stmt = $conn->prepare("SELECT * FROM doctor WHERE Doctor_ID = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$doctor) {
    die("Doctor record not found.");
}

$departments = $conn->query("SELECT * FROM department ORDER BY Department_Name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Doctor - HMS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="app-container">
    <div class="main-content">
      <h2>Edit Doctor & Specialization Details</h2>
      <br>
      <?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>

      <div class="form-card">
        <form method="POST" action="edit_doctor.php?id=<?= $id ?>">
          <div class="form-row">
            <div class="form-group">
              <label>Doctor Full Name</label>
              <input type="text" name="full_name" value="<?= htmlspecialchars($doctor['Full_Name']) ?>" required>
            </div>
            <div class="form-group">
              <label>Department</label>
              <select name="department_id" required>
                <?php while ($d = $departments->fetch_assoc()): ?>
                  <option value="<?= $d['Department_ID'] ?>" <?= $doctor['Department_ID'] == $d['Department_ID'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($d['Department_Name']) ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Specialization</label>
              <input type="text" name="specialization" value="<?= htmlspecialchars($doctor['Specialization']) ?>" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Qualification</label>
              <input type="text" name="qualification" value="<?= htmlspecialchars($doctor['Qualification']) ?>" required>
            </div>
            <div class="form-group">
              <label>Consultation Fee ($)</label>
              <input type="number" step="0.01" name="fee" value="<?= $doctor['Consultation_Fee'] ?>" required>
            </div>
            <div class="form-group">
              <label>Employment Status</label>
              <select name="status">
                <option value="Active" <?= $doctor['Employment_Status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="On Leave" <?= $doctor['Employment_Status'] === 'On Leave' ? 'selected' : '' ?>>On Leave</option>
                <option value="Resigned" <?= $doctor['Employment_Status'] === 'Resigned' ? 'selected' : '' ?>>Resigned</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Email</label>
              <input type="email" name="email" value="<?= htmlspecialchars($doctor['Email']) ?>" required>
            </div>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="text" name="phone" value="<?= htmlspecialchars($doctor['Phone_Number']) ?>" required>
            </div>
          </div>

          <button type="submit" class="btn">Update Doctor</button>
          <a href="doctors.php" class="btn" style="background:#64748b;">Cancel</a>
        </form>
      </div>
    </div>
  </div>
</body>
</html>