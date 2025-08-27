<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();

// Enable error reporting during development (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Cancel Order
if (isset($_GET['cancel'])) {
    $cancel_code = $_GET['cancel'];

    // Delete all rows with this order_code
    $adn = "DELETE FROM rpos_orders WHERE order_code = ?";
    $stmt = $mysqli->prepare($adn);
    $stmt->bind_param('s', $cancel_code);
    $stmt->execute();

    if ($stmt) {
        $success = "Order deleted successfully.";
        header("refresh:1; url=payments.php");
        exit();
    } else {
        $err = "Error deleting order. Please try again later.";
    }

    $stmt->close();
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
                            <!-- Success/Error messages -->
                            <?php if (isset($success)) { ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php } ?>
                            <?php if (isset($err)) { ?>
                                <div class="alert alert-danger"><?php echo $err; ?></div>
                            <?php } ?>

                            <a href="orders.php" class="btn btn-outline-success">
                                <i class="fas fa-plus"></i> <i class="fas fa-utensils"></i> Make A New Order
                            </a>
                        </div>

                        <div class="table-responsive">
                            <table class="table align-items-center table-flush">
                                <thead class="thead-light">
                                    <tr>
                                        <th scope="col">Code</th>
                                        <th scope="col">Staff</th>
                                        <th scope="col" style="min-width: 250px;">Products</th>
                                        <th scope="col">Total Price</th>
                                        <th scope="col">Date</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Fetch orders grouped by order_code
                                    $ret = "SELECT order_code, customer_name, customer_id, created_at, 
                                                    SUM(prod_price * prod_qty) AS total_price
                                            FROM rpos_orders 
                                            WHERE order_status = '' 
                                            GROUP BY order_code 
                                            ORDER BY created_at DESC";
                                    $stmt = $mysqli->prepare($ret);
                                    $stmt->execute();
                                    $res = $stmt->get_result();

                                    while ($order = $res->fetch_object()) {
                                        // Get all products for this order_code
                                        $prod_stmt = $mysqli->prepare("SELECT prod_name, prod_qty, prod_price FROM rpos_orders WHERE order_code = ?");
                                        $prod_stmt->bind_param('s', $order->order_code);
                                        $prod_stmt->execute();
                                        $prod_res = $prod_stmt->get_result();

                                        $products_display = [];
                                        while ($prod = $prod_res->fetch_object()) {
                                            $products_display[] = htmlspecialchars($prod->prod_name) . " (Qty: {$prod->prod_qty})";
                                        }
                                        $prod_stmt->close();

                                        // Join product names with line breaks
                                        $products_text = implode("<br>", $products_display);
                                    ?>
                                        <tr>
                                            <th class="text-success" scope="row"><?php echo htmlspecialchars($order->order_code); ?></th>
                                            <td><?php echo htmlspecialchars($order->customer_name); ?></td>
                                            <td style="white-space: normal; word-wrap: break-word;"><?php echo $products_text; ?></td>
                                            <td>₵ <?php echo number_format($order->total_price, 2); ?></td>
                                            <td><?php echo date('d/M/Y g:i A', strtotime($order->created_at)); ?></td>
                                            <td>
                                                <a href="pay_order.php?order_code=<?php echo urlencode($order->order_code); ?>&customer_id=<?php echo urlencode($order->customer_id); ?>&order_status=Paid">
                                                    <button class="btn btn-sm btn-success">
                                                        <i class="fas fa-handshake"></i> Pay Order
                                                    </button>
                                                </a>

                                                <a href="payments.php?cancel=<?php echo urlencode($order->order_code); ?>" onclick="return confirm('Are you sure you want to cancel this order?');">
                                                    <button class="btn btn-sm btn-danger">
                                                        <i class="fas fa-window-close"></i> Cancel Order
                                                    </button>
                                                </a>
                                                
                                                <!-- Edit Button Added -->
                                                <a href="edit_order.php?order_code=<?php echo urlencode($order->order_code); ?>">
                                                    <button class="btn btn-sm btn-warning">
                                                        <i class="fas fa-edit"></i> Edit Order
                                                    </button>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php
                                    }
                                    $stmt->close();
                                    ?>
                                </tbody>
                            </table>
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
