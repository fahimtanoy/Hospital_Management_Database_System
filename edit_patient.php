<?php
require_once 'db.php';
checkAuth(['admin']);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['full_name']);
    $gender  = $_POST['gender'];
    $dob     = $_POST['dob'];
    $blood   = $_POST['blood_group'];
    $phone   = trim($_POST['phone_number']);
    $address = trim($_POST['address']);
    $emer    = trim($_POST['emergency_contact']);

    $stmt = $conn->prepare("UPDATE patient SET Full_Name = ?, Gender = ?, Date_Of_Birth = ?, Blood_Group = ?, Address = ?, Phone_Number = ?, Emergency_Contact = ? WHERE Patient_ID = ?");
    $stmt->bind_param("sssssssi", $name, $gender, $dob, $blood, $address, $phone, $emer, $id);
    if ($stmt->execute()) {
        header("Location: patients.php");
        exit();
    }
    $stmt->close();
}

$stmt = $conn->prepare("SELECT * FROM patient WHERE Patient_ID = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$patient) {
    die("Patient record not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Patient - HMS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="app-container">
    <div class="main-content">
      <h2>Edit Patient Record</h2>
      <br>
      <div class="form-card">
        <form method="POST" action="edit_patient.php?id=<?= $id ?>">
          <div class="form-row">
            <div class="form-group">
              <label>Full Name</label>
              <input type="text" name="full_name" value="<?= htmlspecialchars($patient['Full_Name']) ?>" required>
            </div>
            <div class="form-group">
              <label>Gender</label>
              <select name="gender" required>
                <option value="Male" <?= $patient['Gender'] == 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= $patient['Gender'] == 'Female' ? 'selected' : '' ?>>Female</option>
                <option value="Other" <?= $patient['Gender'] == 'Other' ? 'selected' : '' ?>>Other</option>
              </select>
            </div>
            <div class="form-group">
              <label>Date of Birth</label>
              <input type="date" name="dob" value="<?= $patient['Date_Of_Birth'] ?>" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Blood Group</label>
              <input type="text" name="blood_group" value="<?= htmlspecialchars($patient['Blood_Group']) ?>">
            </div>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="text" name="phone_number" value="<?= htmlspecialchars($patient['Phone_Number']) ?>" required>
            </div>
            <div class="form-group">
              <label>Emergency Contact</label>
              <input type="text" name="emergency_contact" value="<?= htmlspecialchars($patient['Emergency_Contact']) ?>">
            </div>
          </div>

          <div class="form-group" style="margin-bottom: 20px;">
            <label>Address</label>
            <input type="text" name="address" value="<?= htmlspecialchars($patient['Address']) ?>">
          </div>

          <button type="submit" class="btn">Update Details</button>
          <a href="patients.php" class="btn" style="background:#64748b;">Cancel</a>
        </form>
      </div>
    </div>
  </div>
</body>
</html>