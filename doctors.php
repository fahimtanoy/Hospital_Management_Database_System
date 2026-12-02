<?php
require_once 'db.php';
checkAuth(['admin']);

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name   = trim($_POST['full_name']);
    $spec   = trim($_POST['specialization']);
    $email  = trim($_POST['email']);
    $phone  = trim($_POST['phone']);
    $qual   = trim($_POST['qualification']);
    $fee    = floatval($_POST['fee']);
    $dept   = intval($_POST['department_id']);
    $status = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO doctor (Full_Name, Specialization, Phone_Number, Email, Qualification, Joining_Date, Consultation_Fee, Employment_Status, Department_ID) VALUES (?, ?, ?, ?, ?, CURRENT_DATE(), ?, ?, ?)");
    $stmt->bind_param("sssssdsi", $name, $spec, $phone, $email, $qual, $fee, $status, $dept);
    if ($stmt->execute()) {
        $msg = "Doctor details and specialization saved successfully.";
    } else {
        $err = "Error: Could not register doctor (email may already exist).";
    }
    $stmt->close();
}

$departments = $conn->query("SELECT * FROM department ORDER BY Department_Name ASC");
$doctors = $conn->query("
    SELECT doc.*, dept.Department_Name 
    FROM doctor doc 
    LEFT JOIN department dept ON doc.Department_ID = dept.Department_ID 
    ORDER BY doc.Doctor_ID DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Doctors - HMS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="app-container">
    <div class="sidebar">
      <div class="sidebar-header">HMS Portal</div>
      <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="patients.php">Patients</a></li>
        <li><a href="doctors.php" class="active">Doctors</a></li>
        <li><a href="admissions.php">Admissions</a></li>
        <li><a href="appointments.php">Appointments</a></li>
        <li><a href="bills.php">Invoices & Billing</a></li>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </div>

    <div class="main-content">
      <h2>Doctor & Specialist Management</h2>
      <br>
      <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>

      <div class="form-card">
        <h3>Add & Configure Doctor</h3>
        <br>
        <form method="POST" action="doctors.php">
          <input type="hidden" name="action" value="add">
          <div class="form-row">
            <div class="form-group">
              <label>Doctor Full Name</label>
              <input type="text" name="full_name" placeholder="e.g. Dr. Ayesha Siddiqa" required>
            </div>
            <div class="form-group">
              <label>Department</label>
              <select name="department_id" required>
                <option value="">-- Choose Department --</option>
                <?php while ($d = $departments->fetch_assoc()): ?>
                  <option value="<?= $d['Department_ID'] ?>"><?= htmlspecialchars($d['Department_Name']) ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Specialization</label>
              <input type="text" name="specialization" placeholder="e.g. Pediatric Surgeon" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Qualification</label>
              <input type="text" name="qualification" placeholder="e.g. MBBS, FCPS, MS" required>
            </div>
            <div class="form-group">
              <label>Consultation Fee ($)</label>
              <input type="number" step="0.01" name="fee" placeholder="e.g. 1200.00" required>
            </div>
            <div class="form-group">
              <label>Employment Status</label>
              <select name="status">
                <option value="Active">Active</option>
                <option value="On Leave">On Leave</option>
                <option value="Resigned">Resigned</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Email</label>
              <input type="email" name="email" required>
            </div>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="text" name="phone" required>
            </div>
          </div>

          <button type="submit" class="btn">Register Specialist</button>
        </form>
      </div>

      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Doctor Name</th>
              <th>Department</th>
              <th>Specialization</th>
              <th>Qualification</th>
              <th>Fee</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($doc = $doctors->fetch_assoc()): ?>
            <tr>
              <td><?= $doc['Doctor_ID'] ?></td>
              <td><b><?= htmlspecialchars($doc['Full_Name']) ?></b></td>
              <td><?= htmlspecialchars($doc['Department_Name'] ?? 'Unassigned') ?></td>
              <td><?= htmlspecialchars($doc['Specialization']) ?></td>
              <td><?= htmlspecialchars($doc['Qualification']) ?></td>
              <td>$<?= number_format($doc['Consultation_Fee'], 2) ?></td>
              <td>
                <span class="badge <?= $doc['Employment_Status'] === 'Active' ? 'badge-success' : 'badge-warning' ?>">
                  <?= $doc['Employment_Status'] ?>
                </span>
              </td>
              <td>
                <a href="edit_doctor.php?id=<?= $doc['Doctor_ID'] ?>" class="btn btn-sm">Edit</a>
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