<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();

// Fetch total distinct orders count
$stmt = $mysqli->prepare("SELECT COUNT(DISTINCT order_code) AS total_orders FROM rpos_orders");
$stmt->execute();
$stmt->bind_result($orders);
$stmt->fetch();
$stmt->close();

// You might want to fetch other stats like $customers, $products, $sales as well here
// For example (assuming you have similar queries):
// $stmt = $mysqli->prepare("SELECT COUNT(*) FROM staffs");
// $stmt->execute();
// $stmt->bind_result($customers);
// $stmt->fetch();
// $stmt->close();

require_once('partials/_head.php');
require_once('partials/_analytics.php');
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
        <div class="header-body">
          <!-- Card stats -->
          <div class="row">
            <div class="col-xl-3 col-lg-6">
              <div class="card card-stats mb-4 mb-xl-0">
                <div class="card-body">
                  <div class="row">
                    <div class="col">
                      <h5 class="card-title text-uppercase text-muted mb-0">Staffs</h5>
                      <span class="h2 font-weight-bold mb-0"><?php echo htmlspecialchars($customers); ?></span>
                    </div>
                    <div class="col-auto">
                      <div class="icon icon-shape bg-danger text-white rounded-circle shadow">
                        <i class="fas fa-users"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="col-xl-3 col-lg-6">
              <div class="card card-stats mb-4 mb-xl-0">
                <div class="card-body">
                  <div class="row">
                    <div class="col">
                      <h5 class="card-title text-uppercase text-muted mb-0">Products</h5>
                      <span class="h2 font-weight-bold mb-0"><?php echo htmlspecialchars($products); ?></span>
                    </div>
                    <div class="col-auto">
                      <div class="icon icon-shape bg-primary text-white rounded-circle shadow">
                        <i class="fas fa-utensils"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="col-xl-3 col-lg-6">
              <div class="card card-stats mb-4 mb-xl-0">
                <div class="card-body">
                  <div class="row">
                    <div class="col">
                      <h5 class="card-title text-uppercase text-muted mb-0">Orders</h5>
                      <span class="h2 font-weight-bold mb-0"><?php echo htmlspecialchars($orders); ?></span>
                    </div>
                    <div class="col-auto">
                      <div class="icon icon-shape bg-warning text-white rounded-circle shadow">
                        <i class="fas fa-shopping-cart"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="col-xl-3 col-lg-6">
              <div class="card card-stats mb-4 mb-xl-0">
                <div class="card-body">
                  <div class="row">
                    <div class="col">
                      <h5 class="card-title text-uppercase text-muted mb-0">Sales</h5>
                      <span class="h2 font-weight-bold mb-0">₵<?php echo number_format($sales, 2); ?></span>
                    </div>
                    <div class="col-auto">
                      <div class="icon icon-shape bg-green text-white rounded-circle shadow">
                        <i class="fas">₵</i>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Page content -->
    <div class="container-fluid mt--7">
      <div class="row mt-5">
        <div class="col-xl-12 mb-5 mb-xl-0">
          <div class="card shadow">
            <div class="card-header border-0">
              <div class="row align-items-center">
                <div class="col">
                  <h3 class="mb-0">Recent Orders</h3>
                </div>
                <div class="col text-right">
                  <a href="orders_reports.php" class="btn btn-sm btn-primary">See all</a>
                </div>
              </div>
            </div>
            <div class="table-responsive">
              <!-- Aggregated orders table -->
              <table class="table align-items-center table-flush">
                <thead class="thead-light">
                  <tr>
                    <th class="text-success" scope="col">Order Code</th>
                    <th scope="col">Staff</th>
                    <th class="text-success" scope="col">Products</th>
                    <th scope="col">Total Amount (₵)</th>
                    <th scope="col">Status</th>
                    <th class="text-success" scope="col">Date</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $ret = "
                    SELECT 
                      order_code,
                      customer_name,
                      GROUP_CONCAT(CONCAT(prod_name, ' (x', prod_qty, ')') SEPARATOR ', ') AS products,
                      SUM(prod_price * prod_qty) AS total_amount,
                      MAX(order_status) AS order_status,
                      MAX(created_at) AS created_at
                    FROM rpos_orders
                    GROUP BY order_code
                    ORDER BY created_at DESC
                    LIMIT 5
                  ";

                  $stmt = $mysqli->prepare($ret);
                  $stmt->execute();
                  $res = $stmt->get_result();

                  while ($order = $res->fetch_object()) {
                    $badge = $order->order_status === 'Paid' 
                        ? "<span class='badge badge-success'>Paid</span>" 
                        : "<span class='badge badge-danger'>Not Paid</span>";
                  ?>
                    <tr>
                      <th class="text-success" scope="row"><?php echo htmlspecialchars($order->order_code); ?></th>
                      <td><?php echo htmlspecialchars($order->customer_name); ?></td>
                      <td class="text-success" style="white-space: normal;"><?php echo htmlspecialchars($order->products); ?></td>
                      <td>₵<?php echo number_format($order->total_amount, 2); ?></td>
                      <td><?php echo $badge; ?></td>
                      <td class="text-success"><?php echo date('d/M/Y g:i A', strtotime($order->created_at)); ?></td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row mt-5">
        <div class="col-xl-12">
          <div class="card shadow">
            <div class="card-header border-0">
              <div class="row align-items-center">
                <div class="col">
                  <h3 class="mb-0">Recent Payments</h3>
                </div>
                <div class="col text-right">
                  <a href="payments_reports.php" class="btn btn-sm btn-primary">See all</a>
                </div>
              </div>
            </div>
            <div class="table-responsive">
              <!-- Payments table -->
              <table class="table align-items-center table-flush">
                <thead class="thead-light">
                  <tr>
                    <th class="text-success" scope="col">Code</th>
                    <th scope="col">Amount</th>
                    <th class='text-success' scope="col">Order Code</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $ret = "SELECT * FROM rpos_payments ORDER BY created_at DESC LIMIT 7";
                  $stmt = $mysqli->prepare($ret);
                  $stmt->execute();
                  $res = $stmt->get_result();
                  while ($payment = $res->fetch_object()) {
                  ?>
                    <tr>
                      <th class="text-success" scope="row"><?php echo htmlspecialchars($payment->pay_code); ?></th>
                      <td>₵<?php echo number_format((float)$payment->pay_amt, 2); ?></td>
                      <td class='text-success'><?php echo htmlspecialchars($payment->order_code); ?></td>
                    </tr>
                  <?php } ?>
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
