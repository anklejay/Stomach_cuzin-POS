<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

$order_code = $_GET['order_code'] ?? '';

if (!$order_code) {
    die("Order code is required.");
}

// Calculate total price of all products in the order
$ret = "SELECT SUM(prod_price * prod_qty) AS total_price FROM rpos_orders WHERE order_code = ?";
$stmt = $mysqli->prepare($ret);
$stmt->bind_param('s', $order_code);
$stmt->execute();
$res = $stmt->get_result();
$order_data = $res->fetch_object();
$total_price = $order_data->total_price ?? 0;

// Get customer_id for the order (assuming same for all items in order)
$ret_customer = "SELECT customer_id FROM rpos_orders WHERE order_code = ? LIMIT 1";
$stmt_customer = $mysqli->prepare($ret_customer);
$stmt_customer->bind_param('s', $order_code);
$stmt_customer->execute();
$res_customer = $stmt_customer->get_result();
$customer = $res_customer->fetch_object();
$customer_id = $customer->customer_id ?? '';

if (isset($_POST['pay'])) {
    // Prevent Posting Blank Values
    if (empty($_POST["pay_code"]) || empty($_POST["pay_amt"]) || empty($_POST['pay_method'])) {
        $err = "Blank Values Not Accepted";
    } else {
        $pay_code = $_POST['pay_code'];
        $pay_amt  = $_POST['pay_amt'];
        $pay_method = $_POST['pay_method'];
        $pay_id = $_POST['pay_id'];
        $order_status = "Paid"; // You can fix this to a constant instead of GET param for security

        // Insert payment info
        $postQuery = "INSERT INTO rpos_payments (pay_id, pay_code, order_code, customer_id, pay_amt, pay_method) VALUES(?,?,?,?,?,?)";
        $upQry = "UPDATE rpos_orders SET order_status = ? WHERE order_code = ?";

        $postStmt = $mysqli->prepare($postQuery);
        $upStmt = $mysqli->prepare($upQry);

        $postStmt->bind_param('ssssss', $pay_id, $pay_code, $order_code, $customer_id, $pay_amt, $pay_method);
        $upStmt->bind_param('ss', $order_status, $order_code);

        $postStmt->execute();
        $upStmt->execute();

        if ($postStmt && $upStmt) {
            header("Location: receipts.php");
            exit();
        } else {
            $err = "Please Try Again Or Try Later";
        }
    }
}

require_once('partials/_head.php');
?>

<body>
<!-- Sidenav -->
<?php require_once('partials/_sidebar.php'); ?>

<!-- Main content -->
<div class="main-content">
    <!-- Top navbar -->
    <?php require_once('partials/_topnav.php'); ?>

    <!-- Header -->
    <div style="background-image: url(../admin/assets/img/theme/restro00.jpg); background-size: cover;" class="header pb-8 pt-5 pt-md-8">
        <span class="mask bg-gradient-dark opacity-8"></span>
        <div class="container-fluid">
            <div class="header-body"></div>
        </div>
    </div>

    <!-- Page content -->
    <div class="container-fluid mt--8">
        <div class="row">
            <div class="col">
                <div class="card shadow">
                    <div class="card-header border-0">
                        <h3>Pay Order: <strong><?php echo htmlspecialchars($order_code); ?></strong></h3>
                        <?php if (isset($err)) { ?>
                            <div class="alert alert-danger"><?php echo $err; ?></div>
                        <?php } ?>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <label>Payment ID</label>
                                    <input type="text" name="pay_id" readonly value="<?php echo $payid;?>" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label>Payment Code</label>
                                    <input type="text" name="pay_code" value="<?php echo $mpesaCode; ?>" class="form-control">
                                </div>
                            </div>
                            <hr>
                            <div class="form-row">
                                <div class="col-md-6">
                                    <label>Amount (₵)</label>
                                    <input type="text" name="pay_amt" readonly value="<?php echo number_format($total_price, 2); ?>" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label>Payment Method</label>
                                    <select class="form-control" name="pay_method" required>
                                        <option value="Cash" selected>Cash</option>
                                        <option value="MobileMoney">Mobile Money</option>
                                    </select>
                                </div>
                            </div>
                            <br>
                            <div class="form-row">
                                <div class="col-md-6">
                                    <input type="submit" name="pay" value="Pay Order" class="btn btn-success">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <?php require_once('partials/_footer.php'); ?>
    </div>
</div>

<!-- Argon Scripts -->
<?php require_once('partials/_scripts.php'); ?>
</body>
</html>
