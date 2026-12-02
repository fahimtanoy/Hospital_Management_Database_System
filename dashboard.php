<?php
require_once 'db.php';
checkAuth();

$role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - HMS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="app-container">
    <div class="sidebar">
      <div class="sidebar-header">HMS Portal</div>
      <ul class="nav-links">
        <li><a href="dashboard.php" class="active">Dashboard</a></li>
        <?php if ($role === 'admin'): ?>
          <li><a href="patients.php">Patients</a></li>
          <li><a href="doctors.php">Doctors</a></li>
          <li><a href="admissions.php">Admissions</a></li>
        <?php endif; ?>
        <li><a href="appointments.php">Appointments</a></li>
        <?php if ($role === 'admin' || $role === 'patient'): ?>
          <li><a href="bills.php">Invoices &amp; Billing</a></li>
        <?php endif; ?>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </div>

    <div class="main-content">
      <div class="top-bar">
        <h2>Dashboard Overview</h2>
        <span class="user-badge"><?= htmlspecialchars($_SESSION['user_name']) ?> (<?= ucfirst($role) ?>)</span>
      </div>

      <?php if ($role === 'admin'): 
        $t_patients = $conn->query("SELECT COUNT(*) AS total FROM patient")->fetch_assoc()['total'];
        $t_doctors  = $conn->query("SELECT COUNT(*) AS total FROM doctor WHERE Employment_Status = 'Active'")->fetch_assoc()['total'];
        $t_admitted = $conn->query("SELECT COUNT(*) AS total FROM admission WHERE Discharge_Date IS NULL")->fetch_assoc()['total'];
        $t_revenue  = $conn->query("SELECT IFNULL(SUM(Final_Amount), 0) AS total FROM bill WHERE Payment_Status = 'Paid'")->fetch_assoc()['total'];
      ?>
        <div class="card-grid">
          <div class="card"><h4>Total Patients</h4><div class="stat-val"><?= $t_patients ?></div></div>
          <div class="card"><h4>Active Doctors</h4><div class="stat-val"><?= $t_doctors ?></div></div>
          <div class="card"><h4>Current Inpatients</h4><div class="stat-val"><?= $t_admitted ?></div></div>
          <div class="card"><h4>Total Revenue</h4><div class="stat-val">$<?= number_format($t_revenue, 2) ?></div></div>
        </div>

        <h3>Doctors by Department</h3>
        <div class="table-container" style="margin-top: 15px;">
          <table>
            <thead>
              <tr><th>Department</th><th>Location</th><th>Doctor Name</th><th>Specialization</th><th>Fee</th></tr>
            </thead>
            <tbody>
              <?php
              $docs = $conn->query("SELECT d.Department_Name, d.Location, doc.Full_Name, doc.Specialization, doc.Consultation_Fee FROM doctor doc JOIN department d ON doc.Department_ID = d.Department_ID ORDER BY d.Department_Name");
              while ($d = $docs->fetch_assoc()): ?>
              <tr>
                <td><b><?= htmlspecialchars($d['Department_Name']) ?></b></td>
                <td><?= htmlspecialchars($d['Location']) ?></td>
                <td><?= htmlspecialchars($d['Full_Name']) ?></td>
                <td><?= htmlspecialchars($d['Specialization']) ?></td>
                <td>$<?= number_format($d['Consultation_Fee'], 2) ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

      <?php elseif ($role === 'doctor'): 
        $doc_id = $_SESSION['doctor_id'] ?? 0;
        $my_appts = $conn->query("SELECT COUNT(*) AS total FROM appointment WHERE Doctor_ID = $doc_id AND Status = 'Scheduled'")->fetch_assoc()['total'];
        $my_treats = $conn->query("SELECT COUNT(*) AS total FROM treatment WHERE Doctor_ID = $doc_id")->fetch_assoc()['total'];
      ?>
        <div class="card-grid">
          <div class="card"><h4>Scheduled Consultations</h4><div class="stat-val"><?= $my_appts ?></div></div>
          <div class="card"><h4>Total Prescriptions Given</h4><div class="stat-val"><?= $my_treats ?></div></div>
        </div>

        <h3>Upcoming Patient Consultations</h3>
        <div class="table-container" style="margin-top: 15px;">
          <table>
            <thead>
              <tr><th>Patient Name</th><th>Date</th><th>Time</th><th>Purpose</th><th>Action</th></tr>
            </thead>
            <tbody>
              <?php
              $app_list = $conn->query("SELECT ap.*, p.Full_Name AS Patient_Name FROM appointment ap JOIN patient p ON ap.Patient_ID = p.Patient_ID WHERE ap.Doctor_ID = $doc_id AND ap.Status = 'Scheduled' ORDER BY ap.Appointment_Date ASC");
              while ($a = $app_list->fetch_assoc()): ?>
              <tr>
                <td><b><?= htmlspecialchars($a['Patient_Name']) ?></b></td>
                <td><?= $a['Appointment_Date'] ?></td>
                <td><?= $a['Appointment_Time'] ?></td>
                <td><?= htmlspecialchars($a['Purpose']) ?></td>
                <td><a href="appointments.php" class="btn btn-sm">Treat / Prescribe</a></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

      <?php elseif ($role === 'patient'): 
        $p_id = $_SESSION['patient_id'] ?? 0;
        $my_active_adm = $conn->query("SELECT r.Room_Number, r.Room_Type, a.Admission_Date FROM admission a JOIN room r ON a.Room_ID = r.Room_ID WHERE a.Patient_ID = $p_id AND a.Discharge_Date IS NULL")->fetch_assoc();
        $unpaid_bills = $conn->query("SELECT IFNULL(SUM(Final_Amount), 0) AS total FROM bill WHERE Patient_ID = $p_id AND Payment_Status = 'Unpaid'")->fetch_assoc()['total'];
      ?>
        <div class="card-grid">
          <div class="card">
            <h4>Admission Status</h4>
            <div style="margin-top: 8px; font-weight:600; color:var(--primary);">
              <?= $my_active_adm ? "Room " . $my_active_adm['Room_Number'] . " (" . $my_active_adm['Room_Type'] . ")" : "Not Admitted" ?>
            </div>
          </div>
          <div class="card">
            <h4>Pending Invoices</h4>
            <div class="stat-val" style="color:var(--danger);">$<?= number_format($unpaid_bills, 2) ?></div>
          </div>
        </div>

        <h3>My Prescriptions & Treatments</h3>
        <div class="table-container" style="margin-top: 15px;">
          <table>
            <thead>
              <tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th>Prescribed Medicines</th><th>Instructions</th></tr>
            </thead>
            <tbody>
              <?php
              $treats = $conn->query("SELECT t.*, d.Full_Name AS Doctor_Name FROM treatment t JOIN doctor d ON t.Doctor_ID = d.Doctor_ID WHERE t.Patient_ID = $p_id ORDER BY t.Treatment_Date DESC");
              while ($t = $treats->fetch_assoc()): ?>
              <tr>
                <td><?= $t['Treatment_Date'] ?></td>
                <td><?= htmlspecialchars($t['Doctor_Name']) ?></td>
                <td><?= htmlspecialchars($t['Diagnosis_Details']) ?></td>
                <td><b><?= htmlspecialchars($t['Prescribed_Medicines']) ?></b></td>
                <td><?= htmlspecialchars($t['Followup_Instructions']) ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>