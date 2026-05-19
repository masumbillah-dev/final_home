<?php
require "db_connection.php"; // Must define $con (MySQLi connection)

$message = "";
$edit_mode = false;
$edit_data = [];

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($con, "DELETE FROM medicine_inventory WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $message = "Medicine deleted successfully.";
}

// Handle Edit (fetch data to prefill form)
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($con, "SELECT * FROM medicine_inventory WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_data = mysqli_fetch_assoc($result);
    if ($edit_data) $edit_mode = true;
}

// Handle Insert / Update
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $medicine_name = mysqli_real_escape_string($con, $_POST['medicine_name']);
    $packing_size  = mysqli_real_escape_string($con, $_POST['packing_size']);
    $add_quantity  = (int)$_POST['quantity_added'];
    $gone_out      = (int)$_POST['quantity_gone_out'];
    $add_date      = trim($_POST['quantity_added_date'] ?? '');
    $gone_out_date = trim($_POST['quantity_gone_out_date'] ?? '');
    $action        = $_POST['action'] ?? '';

    if ($action === 'update' && isset($_POST['id'])) {
        // UPDATE logic
        $id   = (int)$_POST['id'];
        $stmt = mysqli_prepare($con, "
            UPDATE medicine_inventory
            SET medicine_name = ?, packing_size = ?, quantity_added = ?, quantity_added_date = ?, quantity_gone_out = ?, quantity_gone_out_date = ?
            WHERE id = ?
        ");
        mysqli_stmt_bind_param($stmt,
            "ssisssi",
            $medicine_name, $packing_size, $add_quantity, $add_date, $gone_out, $gone_out_date, $id
        );
        if (mysqli_stmt_execute($stmt)) {
            $message = "Medicine updated successfully.";
        } else {
            $message = "Update failed: " . mysqli_stmt_error($stmt);
        }
    } elseif ($action === 'insert') {
        // INSERT logic
        $stmt = mysqli_prepare($con, "
            INSERT INTO medicine_inventory
            (medicine_name, packing_size, quantity_added, quantity_added_date, quantity_gone_out, quantity_gone_out_date)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param($stmt,
            "ssisss",
            $medicine_name, $packing_size, $add_quantity, $add_date, $gone_out, $gone_out_date
        );
        if (mysqli_stmt_execute($stmt)) {
            $message = "Medicine added successfully.";
        } else {
            $message = "Insert failed: " . mysqli_stmt_error($stmt);
        }
    }
}

// Fetch all entries
$allQuery = mysqli_query($con, "
    SELECT *, (quantity_added - quantity_gone_out) AS present_balance
    FROM medicine_inventory
    ORDER BY id DESC
");
$medicines = mysqli_fetch_all($allQuery, MYSQLI_ASSOC);

// Summary by medicine name
$sumQuery = mysqli_query($con, "
    SELECT medicine_name,
           SUM(quantity_added) AS total_added,
           SUM(quantity_gone_out) AS total_gone_out,
           SUM(quantity_added - quantity_gone_out) AS total_balance
    FROM medicine_inventory
    GROUP BY medicine_name
    ORDER BY medicine_name ASC
");
$summary = mysqli_fetch_all($sumQuery, MYSQLI_ASSOC);

// ✅ Fix: Calculate overall totals safely
$total_added = 0;
$total_gone_out = 0;
$total_present_balance = 0;

foreach ($summary as $s) {
    $total_added += (int)($s['total_added'] ?? 0);
    $total_gone_out += (int)($s['total_gone_out'] ?? 0);
    $total_present_balance += (int)($s['total_balance'] ?? 0);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Medicine Inventory</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <style>
        table { width: 90%; margin: 20px auto; border-collapse: collapse; }
        th, td { padding: 10px; text-align: center; border: 1px solid #0d6b66; }
        .message { font-weight: bold; text-align: center; margin-top: 15px; color: green; }
    </style>
</head>
<body>
<h2 class="text-center mt-4">Medicine Inventory System</h2>
<div class="text-center mb-4"><a href="../home.php" class="btn btn-info">Back</a></div>

<?php if ($message): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- Inventory Form -->
<form method="POST" class="border p-4 bg-light rounded mx-auto" style="width: 90%;">
    <input type="hidden" name="id" value="<?= $edit_mode ? $edit_data['id'] : '' ?>">
    <input type="hidden" name="action" value="<?= $edit_mode ? 'update' : 'insert' ?>">
    <div class="row g-3">
        <div class="col-md-3">
            <label>Medicine Name:</label>
            <input type="text" name="medicine_name" class="form-control" required value="<?= $edit_mode ? htmlspecialchars($edit_data['medicine_name']) : '' ?>">
        </div>
        <div class="col-md-3">
            <label>Packing Size:</label>
            <input type="text" name="packing_size" class="form-control" required value="<?= $edit_mode ? htmlspecialchars($edit_data['packing_size']) : '' ?>">
        </div>
        <div class="col-md-2">
            <label>Quantity Added:</label>
            <input type="number" min="0" name="quantity_added" class="form-control" value="<?= $edit_mode ? $edit_data['quantity_added'] : 0 ?>">
        </div>
        <div class="col-md-2">
            <label>Added Date:</label>
            <input type="date" name="quantity_added_date" class="form-control" value="<?= $edit_mode ? $edit_data['quantity_added_date'] : '' ?>">
        </div>
        <div class="col-md-2">
            <label>Quantity Gone Out:</label>
            <input type="number" min="0" name="quantity_gone_out" class="form-control" value="<?= $edit_mode ? $edit_data['quantity_gone_out'] : 0 ?>">
        </div>
        <div class="col-md-2">
            <label>Gone Out Date:</label>
            <input type="date" name="quantity_gone_out_date" class="form-control" value="<?= $edit_mode ? $edit_data['quantity_gone_out_date'] : '' ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-<?= $edit_mode ? 'primary' : 'success' ?> w-100">
                <?= $edit_mode ? 'Update' : 'Submit' ?>
            </button>
        </div>
    </div>
</form>

<!-- Full Inventory Table -->
<h3 class="text-center mt-5">All Entries</h3>
<table class="table table-bordered mt-3">
    <thead class="thead-dark">
        <tr>
            <th>#</th><th>Medicine</th><th>Packing size</th><th>Quantity Added</th><th>Quantity Added Date</th>
            <th>Quantity Gone Out</th><th>Quantity Gone Out Date</th><th>Balance</th><th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $serial = 1;
        foreach ($medicines as $m): ?>
            <tr>
                <td><?= $serial++ ?></td>
                <td><?= htmlspecialchars($m['medicine_name']) ?></td>
                <td><?= htmlspecialchars($m['packing_size']) ?></td>
                <td><?= $m['quantity_added'] ?></td>
                <td><?= $m['quantity_added_date'] ?: '-' ?></td>
                <td><?= $m['quantity_gone_out'] ?></td>
                <td><?= $m['quantity_gone_out_date'] ?: '-' ?></td>
                <td><?= $m['present_balance'] ?></td>
                <td>
                    <a href="?edit=<?= $m['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                    <a href="?delete=<?= $m['id'] ?>" onclick="return confirm('Are you sure?')" class="btn btn-danger btn-sm">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <!-- ✅ Total Row -->
    <tfoot>
        <tr style="font-weight: bold;">
            <td colspan="3" style="text-align: right;">Total:</td>
            <td><?= $total_added ?></td>
            <td></td>
            <td><?= $total_gone_out ?></td>
            <td></td>
            <td><?= $total_present_balance ?></td>
            <td></td>
        </tr>
    </tfoot>
</table>
</body>
</html>
