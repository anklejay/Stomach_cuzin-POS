<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();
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
                            <h3 class="mb-0">Paid Orders</h3>
                        </div>

                        <div class="table-responsive">
                            <table class="table align-items-center table-flush">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Order Code</th>
                                        <th>Staff</th>
                                        <th>Products</th>
                                        <th>Total Amount (₵)</th>
                                        <th>Paid Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get all paid orders grouped by order_code
                                    $ret = "SELECT order_code, customer_name, MAX(created_at) AS paid_date, SUM(prod_price * prod_qty) AS total_price
                                            FROM rpos_orders 
                                            WHERE order_status = 'Paid' 
                                            GROUP BY order_code 
                                            ORDER BY paid_date DESC";
                                    $stmt = $mysqli->prepare($ret);
                                    $stmt->execute();
                                    $res = $stmt->get_result();

                                    while ($order = $res->fetch_object()) {
                                        // Fetch all products in this order
                                        $products_stmt = $mysqli->prepare("SELECT prod_name, prod_price, prod_qty FROM rpos_orders WHERE order_code = ?");
                                        $products_stmt->bind_param('s', $order->order_code);
                                        $products_stmt->execute();
                                        $products_result = $products_stmt->get_result();

                                        $product_lines = [];
                                        while ($prod = $products_result->fetch_object()) {
                                            $line = "{$prod->prod_name} (Qty: {$prod->prod_qty}, ₵" . number_format($prod->prod_price, 2) . ")";
                                            $product_lines[] = $line;
                                        }
                                        $products_stmt->close();

                                        $product_display = implode('<br>', $product_lines);
                                    ?>
                                        <tr>
                                            <td class="text-success"><?php echo htmlspecialchars($order->order_code); ?></td>
                                            <td><?php echo htmlspecialchars($order->customer_name); ?></td>
                                            <td style="white-space: normal;"><?php echo $product_display; ?></td>
                                            <td>₵ <?php echo number_format($order->total_price, 2); ?></td>
                                            <td><?php echo date('d/M/Y g:i A', strtotime($order->paid_date)); ?></td>
                                            <td>
                                                <a target="_blank" href="print_receipt.php?order_code=<?php echo urlencode($order->order_code); ?>">
                                                    <button class="btn btn-sm btn-primary">
                                                        <i class="fas fa-print"></i> Print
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
