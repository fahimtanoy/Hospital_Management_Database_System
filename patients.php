<?php
require_once 'db.php';
checkAuth(['admin']);

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name    = trim($_POST['full_name']);
    $gender  = $_POST['gender'];
    $dob     = $_POST['dob'];
    $blood   = $_POST['blood_group'];
    $phone   = trim($_POST['phone_number']);
    $address = trim($_POST['address']);
    $emer    = trim($_POST['emergency_contact']);

    $stmt = $conn->prepare("INSERT INTO patient (Full_Name, Gender, Date_Of_Birth, Blood_Group, Address, Phone_Number, Emergency_Contact) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $name, $gender, $dob, $blood, $address, $phone, $emer);
    
    if ($stmt->execute()) {
        $msg = "Patient record successfully registered.";
    }
    $stmt->close();
}

if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $del = $conn->prepare("DELETE FROM patient WHERE Patient_ID = ?");
    $del->bind_param("i", $del_id);
    $del->execute();
    $del->close();
    header("Location: patients.php");
    exit();
}

$patients = $conn->query("SELECT * FROM patient ORDER BY Patient_ID DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Patients - HMS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="app-container">
    <div class="sidebar">
      <div class="sidebar-header">HMS Portal</div>
      <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="patients.php" class="active">Patients</a></li>
        <li><a href="doctors.php">Doctors</a></li>
        <li><a href="admissions.php">Admissions</a></li>
        <li><a href="appointments.php">Appointments</a></li>
        <li><a href="bills.php">Invoices &amp; Billing</a></li>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </div>

    <div class="main-content">
      <h2>Patient Directory</h2>
      <br>
      <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>

      <div class="form-card">
        <h3>Register Walk-in Patient</h3>
        <br>
        <form method="POST" action="patients.php">
          <input type="hidden" name="action" value="add">
          <div class="form-row">
            <div class="form-group">
              <label>Full Name</label>
              <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
              <label>Gender</label>
              <select name="gender" required>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div class="form-group">
              <label>Date of Birth</label>
              <input type="date" name="dob" required>
            </div>
            <div class="form-group">
              <label>Blood Group</label>
              <select name="blood_group">
                <option value="A+">A+</option><option value="A-">A-</option>
                <option value="B+">B+</option><option value="B-">B-</option>
                <option value="O+">O+</option><option value="O-">O-</option>
                <option value="AB+">AB+</option><option value="AB-">AB-</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Phone Number</label>
              <input type="text" name="phone_number" required>
            </div>
            <div class="form-group">
              <label>Emergency Contact</label>
              <input type="text" name="emergency_contact">
            </div>
            <div class="form-group">
              <label>Address</label>
              <input type="text" name="address">
            </div>
          </div>
          <button type="submit" class="btn">Register Patient</button>
        </form>
      </div>

      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Full Name</th>
              <th>Gender</th>
              <th>DOB</th>
              <th>Blood</th>
              <th>Phone</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($r = $patients->fetch_assoc()): ?>
            <tr>
              <td><?= $r['Patient_ID'] ?></td>
              <td><?= htmlspecialchars($r['Full_Name']) ?></td>
              <td><?= htmlspecialchars($r['Gender']) ?></td>
              <td><?= $r['Date_Of_Birth'] ?></td>
              <td><?= htmlspecialchars($r['Blood_Group']) ?></td>
              <td><?= htmlspecialchars($r['Phone_Number']) ?></td>
              <td>
                <a href="edit_patient.php?id=<?= $r['Patient_ID'] ?>" class="btn btn-sm">Edit</a>
                <a href="patients.php?delete=<?= $r['Patient_ID'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete patient and associated medical records?');">Delete</a>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>