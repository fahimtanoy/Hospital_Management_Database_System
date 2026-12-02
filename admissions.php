<?php
require_once 'db.php';
checkAuth(['admin']);

$error = '';
$success = '';

// Admit Patient
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'admit') {
    $p_id = intval($_POST['patient_id']);
    $r_id = intval($_POST['room_id']);
    $date = $_POST['admission_date'];

    try {
        $stmt = $conn->prepare("INSERT INTO admission (Admission_Date, Discharge_Date, Patient_ID, Room_ID) VALUES (?, NULL, ?, ?)");
        $stmt->bind_param("sii", $date, $p_id, $r_id);
        if ($stmt->execute()) {
            $success = "Patient successfully admitted to room.";
        }
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        $error = $e->getMessage();
    }
}

// Discharge Patient & Auto Generate Daily Room Bill
if (isset($_GET['discharge'])) {
    $adm_id = intval($_GET['discharge']);
    $dis_date = date('Y-m-d');

    $adm = $conn->query("SELECT a.Admission_Date, a.Patient_ID, r.Daily_Charge FROM admission a JOIN room r ON a.Room_ID = r.Room_ID WHERE a.Admission_ID = $adm_id")->fetch_assoc();

    if ($adm) {
        $days = max(1, (strtotime($dis_date) - strtotime($adm['Admission_Date'])) / 86400);
        $total_charge = $days * $adm['Daily_Charge'];

        $conn->query("UPDATE admission SET Discharge_Date = '$dis_date' WHERE Admission_ID = $adm_id");
        $conn->query("INSERT INTO bill (Bill_Date, Total_Charge, Discount, Tax, Payment_Method, Payment_Status, Patient_ID) VALUES ('$dis_date', $total_charge, 0.00, 0.00, 'Cash', 'Unpaid', {$adm['Patient_ID']})");
        $success = "Patient discharged and ward bill generated.";
    }
}

$admissions = $conn->query("SELECT a.*, p.Full_Name AS Patient_Name, r.Room_Number, r.Room_Type FROM admission a JOIN patient p ON a.Patient_ID = p.Patient_ID JOIN room r ON a.Room_ID = r.Room_ID ORDER BY a.Admission_ID DESC");
$avail_rooms = $conn->query("SELECT * FROM room WHERE Availability_Status = 'Available'");
$patients = $conn->query("SELECT Patient_ID, Full_Name FROM patient");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admissions & Wards - HMS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="app-container">
    <div class="sidebar">
      <div class="sidebar-header">HMS Portal</div>
      <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="patients.php">Patients</a></li>
        <li><a href="doctors.php">Doctors</a></li>
        <li><a href="admissions.php" class="active">Admissions</a></li>
        <li><a href="appointments.php">Appointments</a></li>
        <li><a href="bills.php">Invoices &amp; Billing</a></li>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </div>

    <div class="main-content">
      <h2>Inpatient Admission & Ward Management</h2>
      <br>
      <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

      <div class="form-card">
        <h3>Admit Patient</h3>
        <br>
        <form method="POST" action="admissions.php">
          <input type="hidden" name="action" value="admit">
          <div class="form-row">
            <div class="form-group">
              <label>Select Patient</label>
              <select name="patient_id" required>
                <option value="">-- Choose Patient --</option>
                <?php while ($p = $patients->fetch_assoc()): ?>
                  <option value="<?= $p['Patient_ID'] ?>"><?= htmlspecialchars($p['Full_Name']) ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Available Room</label>
              <select name="room_id" required>
                <option value="">-- Choose Room --</option>
                <?php while ($r = $avail_rooms->fetch_assoc()): ?>
                  <option value="<?= $r['Room_ID'] ?>"><?= $r['Room_Number'] ?> (<?= $r['Room_Type'] ?> - $<?= $r['Daily_Charge'] ?>/day)</option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Admission Date</label>
              <input type="date" name="admission_date" value="<?= date('Y-m-d') ?>" required>
            </div>
          </div>
          <button type="submit" class="btn">Confirm Admission</button>
        </form>
      </div>

      <div class="table-container">
        <table>
          <thead>
            <tr><th>ID</th><th>Patient</th><th>Room</th><th>Type</th><th>Admitted On</th><th>Discharged On</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php while ($row = $admissions->fetch_assoc()): ?>
            <tr>
              <td><?= $row['Admission_ID'] ?></td>
              <td><b><?= htmlspecialchars($row['Patient_Name']) ?></b></td>
              <td><?= htmlspecialchars($row['Room_Number']) ?></td>
              <td><?= htmlspecialchars($row['Room_Type']) ?></td>
              <td><?= $row['Admission_Date'] ?></td>
              <td><?= $row['Discharge_Date'] ?? '<span class="badge badge-warning">Admitted</span>' ?></td>
              <td>
                <?php if (empty($row['Discharge_Date'])): ?>
                  <a href="admissions.php?discharge=<?= $row['Admission_ID'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Discharge patient and generate bill?');">Discharge</a>
                <?php else: ?>
                  <span class="badge badge-success">Closed</span>
                <?php endif; ?>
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