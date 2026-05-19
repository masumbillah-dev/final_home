<?php 
require "php/db_connection.php"; // Assumes $con is defined here

$message = "";
$edit_mode = false;
$edit_data = [];

// HANDLE DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $query = "DELETE FROM carton_stock WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $message = "Medicine deleted successfully.";
}

// HANDLE EDIT
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $query = "SELECT * FROM carton_stock WHERE id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_data = mysqli_fetch_assoc($result);
    if ($edit_data) {
        $edit_mode = true;
    }
}

// HANDLE INSERT/UPDATE
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $medicine_name = mysqli_real_escape_string($con, $_POST['medicine_name']);
    $packing_size = mysqli_real_escape_string($con, $_POST['packing_size']);
    $add_quantity = (int)$_POST['quantity_add'];
    $gone_out = (int)$_POST['quantity_gone_out'];
    $carton_added_date = !empty($_POST['carton_added_date']) ? $_POST['carton_added_date'] : null;
    $carton_gone_out_date = !empty($_POST['carton_gone_out_date']) ? $_POST['carton_gone_out_date'] : null;

    if (isset($_POST['update']) && isset($_POST['id'])) {
        // Update existing row
        $id = (int)$_POST['id'];
        $query = "UPDATE carton_stock 
                  SET medicine_name = ?, packing_size = ?, quantity_add = ?, quantity_gone_out = ?, 
                      carton_added_date = ?, carton_gone_out_date = ?
                  WHERE id = ?";
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "ssiissi", $medicine_name, $packing_size, $add_quantity, $gone_out, $carton_added_date, $carton_gone_out_date, $id);
        mysqli_stmt_execute($stmt);
        $message = "Medicine updated successfully.";
    } elseif (isset($_POST['submit'])) {
        // Always insert a new row, no check for duplicates
        $query = "INSERT INTO carton_stock 
                  (medicine_name, packing_size, quantity_add, quantity_gone_out, carton_added_date, carton_gone_out_date) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($con, $query);
        mysqli_stmt_bind_param($stmt, "ssisss", $medicine_name, $packing_size, $add_quantity, $gone_out, $carton_added_date, $carton_gone_out_date);
        mysqli_stmt_execute($stmt);
        $message = "New medicine entry added.";
    }
}

// FETCH ALL RECORDS
$query = "SELECT *, (quantity_add - quantity_gone_out) AS present_balance FROM carton_stock ORDER BY id DESC";
$result = mysqli_query($con, $query);
$medicines = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Medicine Inventory</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="bootstrap/js/jquery.min.js"></script>
    <script src="bootstrap/js/bootstrap.min.js"></script>
    <style>
        table { border-collapse: collapse; width: 90%; margin: 20px auto; }
        th, td { border: 1px solid #999; padding: 10px; text-align: center; }
        form { width: 90%; margin: 20px auto; }
        .message { color: green; margin: 10px auto; text-align: center; font-weight: bold; }
    </style>
</head>
<body>

<h2 class="text-center">Carton Description List</h2>
<div class="mb-3 text-center"><a href="home.php" class="btn btn-info">Back</a></div>

<?php if (!empty($message)): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- Inventory Form -->
<table class="table">
    <form method="POST" class="border p-4 bg-light rounded">
        <input type="hidden" name="id" value="<?= $edit_mode ? $edit_data['id'] : '' ?>">
        <div class="row">
            <div class="col-md-3">
                <label>Medicine Name:</label>
                <input type="text" name="medicine_name" class="form-control" required
                       value="<?= $edit_mode ? htmlspecialchars($edit_data['medicine_name']) : '' ?>">
            </div>

            <div class="col-md-3">
                <label>Packing Size:</label>
                <input type="text" name="packing_size" class="form-control" required
                       value="<?= $edit_mode ? htmlspecialchars($edit_data['packing_size']) : '' ?>">
            </div>

            <div class="col-md-2">
                <label>Carton Added:</label>
                <input type="number" name="quantity_add" class="form-control"
                       value="<?= $edit_mode ? $edit_data['quantity_add'] : 0 ?>">
            </div>

            <div class="col-md-2">
                <label>Added Date:</label>
                <input type="date" name="carton_added_date" class="form-control"
                       value="<?= $edit_mode && !empty($edit_data['carton_added_date']) ? $edit_data['carton_added_date'] : '' ?>">
            </div>

            <div class="col-md-2">
                <label>Carton Gone Out:</label>
                <input type="number" name="quantity_gone_out" class="form-control"
                       value="<?= $edit_mode ? $edit_data['quantity_gone_out'] : 0 ?>">
            </div>

            <div class="col-md-2">
                <label>Gone Out Date:</label>
                <input type="date" name="carton_gone_out_date" class="form-control"
                       value="<?= $edit_mode && !empty($edit_data['carton_gone_out_date']) ? $edit_data['carton_gone_out_date'] : '' ?>">
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" name="<?= $edit_mode ? 'update' : 'submit' ?>"
                        class="btn btn-<?= $edit_mode ? 'primary' : 'success' ?> w-100">
                    <?= $edit_mode ? 'Update' : 'Submit' ?>
                </button>
            </div>
        </div>
    </form>
</table>

<!-- Inventory Table -->
<table class="table table-striped table-bordered">
    <thead class="thead-dark">
    <tr>
        <th>Serial No.</th>
        <th>Medicine Name</th>
        <th>Packing Size</th>
        <th>Carton Added</th>
        <th>Added Date</th>
        <th>Carton Gone Out</th>
        <th>Gone Out Date</th>
        <th>Present Balance</th>
        <th>Action</th>
    </tr>
    </thead>
    <tbody>
    <?php 
        $serial = 1;
        $total_added = 0;
        $total_gone_out = 0;
        $total_present_balance = 0;

        foreach ($medicines as $med): 
            $total_added += $med['quantity_add'];
            $total_gone_out += $med['quantity_gone_out'];
            $total_present_balance += $med['present_balance'];
    ?>
        <tr>
            <td><?= $serial++ ?></td>
            <td><?= htmlspecialchars($med['medicine_name']) ?></td>
            <td><?= htmlspecialchars($med['packing_size']) ?></td>
            <td><?= $med['quantity_add'] ?></td>
            <td><?= $med['carton_added_date'] ?? '-' ?></td>
            <td><?= $med['quantity_gone_out'] ?></td>
            <td><?= $med['carton_gone_out_date'] ?? '-' ?></td>
            <td><?= $med['present_balance'] ?></td>
            <td>
                <a href="?edit=<?= $med['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                <a href="?delete=<?= $med['id'] ?>" onclick="return confirm('Are you sure you want to delete this record?');" class="btn btn-danger btn-sm">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>

    <!-- Totals -->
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
