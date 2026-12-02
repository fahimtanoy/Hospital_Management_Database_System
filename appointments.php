<?php
require_once 'db.php';
checkAuth();

$role = $_SESSION['user_role'];
$msg = '';

// Patient books or Admin schedules
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book') {
    $p_id = ($role === 'patient') ? $_SESSION['patient_id'] : intval($_POST['patient_id']);
    $d_id = intval($_POST['doctor_id']);
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    $purp = trim($_POST['purpose']);

    $stmt = $conn->prepare("INSERT INTO appointment (Appointment_Date, Appointment_Time, Purpose, Status, Patient_ID, Doctor_ID) VALUES (?, ?, ?, 'Scheduled', ?, ?)");
    $stmt->bind_param("sssii", $date, $time, $purp, $p_id, $d_id);
    if ($stmt->execute()) {
        $msg = "Appointment scheduled successfully.";
    }
    $stmt->close();
}

// Doctor completes consultation and prescribes treatment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'prescribe') {
    $app_id = intval($_POST['appointment_id']);
    $p_id   = intval($_POST['patient_id']);
    $d_id   = $_SESSION['doctor_id'];
    $diag   = trim($_POST['diagnosis']);
    $meds   = trim($_POST['medicines']);
    $notes  = trim($_POST['notes']);

    // 1. Record treatment
    $t_stmt = $conn->prepare("INSERT INTO treatment (Diagnosis_Details, Prescribed_Medicines, Followup_Instructions, Patient_ID, Doctor_ID) VALUES (?, ?, ?, ?, ?)");
    $t_stmt->bind_param("sssii", $diag, $meds, $notes, $p_id, $d_id);
    $t_stmt->execute();
    $t_stmt->close();

    // 2. Mark appointment completed
    $conn->query("UPDATE appointment SET Status = 'Completed', Consultation_Notes = '$notes' WHERE Appointment_ID = $app_id");

    // 3. Bill the consultation fee
    $doc = $conn->query("SELECT Consultation_Fee FROM doctor WHERE Doctor_ID = $d_id")->fetch_assoc();
    $fee = $doc['Consultation_Fee'];
    $conn->query("INSERT INTO bill (Total_Charge, Discount, Tax, Payment_Method, Payment_Status, Patient_ID) VALUES ($fee, 0.00, 0.00, 'Cash', 'Unpaid', $p_id)");

    $msg = "Consultation recorded, prescription issued, and invoice created.";
}

// Delete / Cancel Appointment
if (isset($_GET['cancel'])) {
    $del_id = intval($_GET['cancel']);
    $conn->query("DELETE FROM appointment WHERE Appointment_ID = $del_id");
    header("Location: appointments.php");
    exit();
}

// Data loading based on active role
if ($role === 'doctor') {
    $doc_id = $_SESSION['doctor_id'] ?? 0;
    $query = "SELECT ap.*, p.Full_Name AS Patient_Name, d.Full_Name AS Doctor_Name FROM appointment ap JOIN patient p ON ap.Patient_ID = p.Patient_ID JOIN doctor d ON ap.Doctor_ID = d.Doctor_ID WHERE ap.Doctor_ID = $doc_id ORDER BY ap.Appointment_Date DESC";
} elseif ($role === 'patient') {
    $p_id = $_SESSION['patient_id'] ?? 0;
    $query = "SELECT ap.*, p.Full_Name AS Patient_Name, d.Full_Name AS Doctor_Name FROM appointment ap JOIN patient p ON ap.Patient_ID = p.Patient_ID JOIN doctor d ON ap.Doctor_ID = d.Doctor_ID WHERE ap.Patient_ID = $p_id ORDER BY ap.Appointment_Date DESC";
} else {
    $query = "SELECT ap.*, p.Full_Name AS Patient_Name, d.Full_Name AS Doctor_Name FROM appointment ap JOIN patient p ON ap.Patient_ID = p.Patient_ID JOIN doctor d ON ap.Doctor_ID = d.Doctor_ID ORDER BY ap.Appointment_Date DESC";
}

$appointments = $conn->query($query);
$doctors = $conn->query("SELECT Doctor_ID, Full_Name, Specialization, Consultation_Fee FROM doctor WHERE Employment_Status = 'Active'");
$patients = $conn->query("SELECT Patient_ID, Full_Name FROM patient");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Appointments - HMS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="app-container">
    <div class="sidebar">
      <div class="sidebar-header">HMS Portal</div>
      <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <?php if ($role === 'admin'): ?>
          <li><a href="patients.php">Patients</a></li>
          <li><a href="doctors.php">Doctors</a></li>
          <li><a href="admissions.php">Admissions</a></li>
        <?php endif; ?>
        <li><a href="appointments.php" class="active">Appointments</a></li>
        <?php if ($role === 'admin' || $role === 'patient'): ?>
          <li><a href="bills.php">Invoices &amp; Billing</a></li>
        <?php endif; ?>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </div>

    <div class="main-content">
      <h2>Appointment Scheduling & Consultations</h2>
      <br>
      <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>

      <?php if ($role === 'doctor' && isset($_GET['prescribe_id'])): 
        $target_app_id = intval($_GET['prescribe_id']);
        $target_app = $conn->query("SELECT ap.*, p.Full_Name AS Patient_Name FROM appointment ap JOIN patient p ON ap.Patient_ID = p.Patient_ID WHERE ap.Appointment_ID = $target_app_id")->fetch_assoc();
      ?>
      <div class="form-card" style="border: 2px solid var(--primary);">
        <h3>Prescribe Treatment for <?= htmlspecialchars($target_app['Patient_Name']) ?></h3>
        <br>
        <form method="POST" action="appointments.php">
          <input type="hidden" name="action" value="prescribe">
          <input type="hidden" name="appointment_id" value="<?= $target_app_id ?>">
          <input type="hidden" name="patient_id" value="<?= $target_app['Patient_ID'] ?>">

          <div class="form-group" style="margin-bottom: 12px;">
            <label>Diagnosis Details</label>
            <textarea name="diagnosis" rows="2" required placeholder="e.g. Acute Bronchitis"></textarea>
          </div>
          <div class="form-group" style="margin-bottom: 12px;">
            <label>Prescribed Medicines & Dosage</label>
            <textarea name="medicines" rows="3" required placeholder="e.g. Azithromycin 500mg daily for 5 days"></textarea>
          </div>
          <div class="form-group" style="margin-bottom: 15px;">
            <label>Follow-up Instructions / Notes</label>
            <input type="text" name="notes" placeholder="e.g. Return if fever persists after 3 days">
          </div>
          <button type="submit" class="btn btn-success">Submit Prescription & Finalize</button>
          <a href="appointments.php" class="btn" style="background:#64748b;">Cancel</a>
        </form>
      </div>
      <?php endif; ?>

      <?php if ($role !== 'doctor'): ?>
      <div class="form-card">
        <h3>Book New Appointment</h3>
        <br>
        <form method="POST" action="appointments.php">
          <input type="hidden" name="action" value="book">
          <div class="form-row">
            <?php if ($role === 'admin'): ?>
            <div class="form-group">
              <label>Patient</label>
              <select name="patient_id" required>
                <option value="">-- Choose Patient --</option>
                <?php while ($p = $patients->fetch_assoc()): ?>
                  <option value="<?= $p['Patient_ID'] ?>"><?= htmlspecialchars($p['Full_Name']) ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <?php endif; ?>

            <div class="form-group">
              <label>Doctor</label>
              <select name="doctor_id" required>
                <option value="">-- Choose Specialist Doctor --</option>
                <?php while ($d = $doctors->fetch_assoc()): ?>
                  <option value="<?= $d['Doctor_ID'] ?>"><?= htmlspecialchars($d['Full_Name']) ?> (<?= $d['Specialization'] ?> - $<?= $d['Consultation_Fee'] ?>)</option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Date</label>
              <input type="date" name="appointment_date" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
              <label>Time</label>
              <input type="time" name="appointment_time" required>
            </div>
          </div>
          <div class="form-group" style="margin-bottom: 15px;">
            <label>Purpose of Visit</label>
            <input type="text" name="purpose" placeholder="e.g. Chest pain, routine checkup" required>
          </div>
          <button type="submit" class="btn">Schedule Appointment</button>
        </form>
      </div>
      <?php endif; ?>

      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Patient</th>
              <th>Doctor</th>
              <th>Date</th>
              <th>Time</th>
              <th>Purpose</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $appointments->fetch_assoc()): ?>
            <tr>
              <td><?= $row['Appointment_ID'] ?></td>
              <td><b><?= htmlspecialchars($row['Patient_Name']) ?></b></td>
              <td><?= htmlspecialchars($row['Doctor_Name']) ?></td>
              <td><?= $row['Appointment_Date'] ?></td>
              <td><?= $row['Appointment_Time'] ?></td>
              <td><?= htmlspecialchars($row['Purpose']) ?></td>
              <td>
                <?php if ($row['Status'] === 'Completed'): ?>
                  <span class="badge badge-success">Completed</span>
                <?php else: ?>
                  <span class="badge badge-warning">Scheduled</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($role === 'doctor' && $row['Status'] === 'Scheduled'): ?>
                  <a href="appointments.php?prescribe_id=<?= $row['Appointment_ID'] ?>" class="btn btn-sm btn-success">Prescribe</a>
                <?php elseif ($role !== 'doctor' && $row['Status'] === 'Scheduled'): ?>
                  <a href="appointments.php?cancel=<?= $row['Appointment_ID'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this appointment?');">Cancel</a>
                <?php else: ?>
                  <span style="color:#64748b;font-size:0.8rem;">None</span>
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