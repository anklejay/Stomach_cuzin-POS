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
                            <h3 class="mb-0">Payment Reports</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-items-center table-flush">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Payment Code</th>
                                        <th>Order Code</th>
                                        <th>Staff</th>
                                        <th>Amount (₵)</th>
                                        <th>Method</th>
                                        <th>Date Paid</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $ret = "
                                        SELECT p.*, c.customer_name 
                                        FROM rpos_payments p
                                        LEFT JOIN rpos_customers c ON p.customer_id = c.customer_id
                                        ORDER BY p.created_at DESC
                                    ";
                                    $stmt = $mysqli->prepare($ret);
                                    $stmt->execute();
                                    $res = $stmt->get_result();

                                    while ($payment = $res->fetch_object()) {
                                        $methodBadge = $payment->pay_method === 'Cash'
                                            ? "<span class='badge badge-success'>Cash</span>"
                                            : "<span class='badge badge-info'>Mobile Money</span>";
                                        ?>
                                        <tr>
                                            <td class="text-success"><?php echo htmlspecialchars($payment->pay_code); ?></td>
                                            <td><?php echo htmlspecialchars($payment->order_code); ?></td>
                                            <td><?php echo htmlspecialchars($payment->customer_name ?? 'Unknown'); ?></td>
                                            <td>₵ <?php echo number_format((float)$payment->pay_amt, 2); ?></td>
                                            <td><?php echo $methodBadge; ?></td>
                                            <td><?php echo date('d/M/Y g:i A', strtotime($payment->created_at)); ?></td>
                                        </tr>
                                    <?php } ?>
                                    <?php $stmt->close(); ?>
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
