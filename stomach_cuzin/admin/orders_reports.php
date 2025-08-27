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
                            <h3 class="mb-0">Orders Report</h3>
                        </div>

                        <div class="table-responsive">
                            <table class="table align-items-center table-flush">
                                <thead class="thead-light">
                                    <tr>
                                        <th scope="col">Order Code</th>
                                        <th scope="col">Staff</th>
                                        <th scope="col">Products</th>
                                        <th scope="col">Total Amount (₵)</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Fetch aggregated orders grouped by order_code
                                    $query = "
                                        SELECT 
                                            order_code,
                                            customer_name,
                                            MAX(created_at) AS date,
                                            GROUP_CONCAT(CONCAT(prod_name, ' (x', prod_qty, ')') SEPARATOR ', ') AS products,
                                            SUM(prod_price * prod_qty) AS total_amount,
                                            MAX(order_status) AS status
                                        FROM rpos_orders
                                        GROUP BY order_code
                                        ORDER BY date DESC
                                    ";

                                    $stmt = $mysqli->prepare($query);
                                    $stmt->execute();
                                    $res = $stmt->get_result();

                                    while ($order = $res->fetch_object()) {
                                        $badge = $order->status === 'Paid' 
                                            ? "<span class='badge badge-success'>Paid</span>" 
                                            : "<span class='badge badge-danger'>Not Paid</span>";
                                    ?>
                                        <tr>
                                            <td class="text-success"><?php echo htmlspecialchars($order->order_code); ?></td>
                                            <td><?php echo htmlspecialchars($order->customer_name); ?></td>
                                            <td style="white-space: normal;"><?php echo htmlspecialchars($order->products); ?></td>
                                            <td>₵ <?php echo number_format($order->total_amount, 2); ?></td>
                                            <td><?php echo $badge; ?></td>
                                            <td><?php echo date('d/M/Y g:i A', strtotime($order->date)); ?></td>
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
