<?php
require_once 'db.php';
checkAuth();

$role = $_SESSION['user_role'];
$msg = '';
$err = '';

// 1. Admin/Cashier creates custom bill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_bill' && $role === 'admin') {
    $patient_id = intval($_POST['patient_id']);
    $total      = floatval($_POST['total_charge']);
    $discount   = floatval($_POST['discount']);
    $tax        = floatval($_POST['tax']);
    $method     = $_POST['payment_method'];
    $status     = $_POST['payment_status'];
    $b_date     = $_POST['bill_date'];

    $stmt = $conn->prepare("INSERT INTO bill (Bill_Date, Total_Charge, Discount, Tax, Payment_Method, Payment_Status, Patient_ID) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sdddssi", $b_date, $total, $discount, $tax, $method, $status, $patient_id);
    if ($stmt->execute()) {
        $msg = "Invoice created successfully.";
    } else {
        $err = "Error creating invoice.";
    }
    $stmt->close();
}

// 2. Admin approves / marks pending invoice as Paid
if (isset($_GET['approve_id']) && $role === 'admin') {
    $bill_id = intval($_GET['approve_id']);
    $method  = isset($_GET['method']) ? $_GET['method'] : 'Cash';
    
    $stmt = $conn->prepare("UPDATE bill SET Payment_Status = 'Paid', Payment_Method = ? WHERE Bill_ID = ?");
    $stmt->bind_param("si", $method, $bill_id);
    if ($stmt->execute()) {
        $msg = "Invoice #$bill_id has been approved and marked as Paid.";
    }
    $stmt->close();
}

// Fetch invoices based on role
if ($role === 'patient') {
    $p_id = $_SESSION['patient_id'] ?? 0;
    $bills = $conn->query("
        SELECT b.*, p.Full_Name AS Patient_Name 
        FROM bill b 
        JOIN patient p ON b.Patient_ID = p.Patient_ID 
        WHERE b.Patient_ID = $p_id 
        ORDER BY b.Bill_ID DESC
    ");
} else {
    $bills = $conn->query("
        SELECT b.*, p.Full_Name AS Patient_Name 
        FROM bill b 
        JOIN patient p ON b.Patient_ID = p.Patient_ID 
        ORDER BY b.Bill_ID DESC
    ");
}

$patients = $conn->query("SELECT Patient_ID, Full_Name FROM patient ORDER BY Full_Name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Invoices & Billing - HMS</title>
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
        <li><a href="appointments.php">Appointments</a></li>
        <li><a href="bills.php" class="active">Invoices & Billing</a></li>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </div>

    <div class="main-content">
      <h2>Invoices & Billing Operations</h2>
      <br>
      <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>

      <?php if ($role === 'admin'): ?>
      <div class="form-card">
        <h3>Create New Invoice / Bill</h3>
        <br>
        <form method="POST" action="bills.php">
          <input type="hidden" name="action" value="create_bill">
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
              <label>Bill Date</label>
              <input type="date" name="bill_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
              <label>Total Charge ($)</label>
              <input type="number" step="0.01" name="total_charge" required placeholder="e.g. 500.00">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Discount ($)</label>
              <input type="number" step="0.01" name="discount" value="0.00">
            </div>
            <div class="form-group">
              <label>Tax ($)</label>
              <input type="number" step="0.01" name="tax" value="0.00">
            </div>
            <div class="form-group">
              <label>Payment Method</label>
              <select name="payment_method">
                <option value="Cash">Cash</option>
                <option value="Card">Credit/Debit Card</option>
                <option value="Online">Online / Mobile Banking</option>
                <option value="Insurance">Insurance</option>
              </select>
            </div>
            <div class="form-group">
              <label>Initial Status</label>
              <select name="payment_status">
                <option value="Unpaid">Unpaid / Pending</option>
                <option value="Paid">Paid</option>
              </select>
            </div>
          </div>
          <button type="submit" class="btn">Generate Bill</button>
        </form>
      </div>
      <?php endif; ?>

      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>Invoice #</th>
              <th>Patient</th>
              <th>Date</th>
              <th>Gross Charge</th>
              <th>Discount</th>
              <th>Tax</th>
              <th>Net Amount</th>
              <th>Method</th>
              <th>Payment Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($b = $bills->fetch_assoc()): ?>
            <tr>
              <td>#INV-<?= $b['Bill_ID'] ?></td>
              <td><b><?= htmlspecialchars($b['Patient_Name']) ?></b></td>
              <td><?= $b['Bill_Date'] ?></td>
              <td>$<?= number_format($b['Total_Charge'], 2) ?></td>
              <td>-$<?= number_format($b['Discount'], 2) ?></td>
              <td>+$<?= number_format($b['Tax'], 2) ?></td>
              <td style="font-weight:bold; color:var(--primary);">$<?= number_format($b['Final_Amount'], 2) ?></td>
              <td><?= htmlspecialchars($b['Payment_Method'] ?? 'N/A') ?></td>
              <td>
                <?php if ($b['Payment_Status'] === 'Paid'): ?>
                  <span class="badge badge-success">Paid</span>
                <?php else: ?>
                  <span class="badge badge-danger">Pending / Unpaid</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($b['Payment_Status'] === 'Unpaid' && $role === 'admin'): ?>
                  <a href="bills.php?approve_id=<?= $b['Bill_ID'] ?>&method=Cash" class="btn btn-sm btn-success" onclick="return confirm('Approve payment for this bill?');">Approve (Cash)</a>
                  <a href="bills.php?approve_id=<?= $b['Bill_ID'] ?>&method=Card" class="btn btn-sm" onclick="return confirm('Approve payment via Card?');">Approve (Card)</a>
                <?php elseif ($b['Payment_Status'] === 'Paid'): ?>
                  <span style="color:#2e7d32; font-weight:600; font-size:0.85rem;">Cleared</span>
                <?php else: ?>
                  <span style="color:#e65100; font-size:0.85rem;">Awaiting Cashier</span>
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