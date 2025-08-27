<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');
check_login();
require_once('partials/_head.php');
?>

<body>
  <?php require_once('partials/_sidebar.php'); ?>
  <div class="main-content">
    <?php require_once('partials/_topnav.php'); ?>

    <div style="background-image: url(../admin/assets/img/theme/restro00.jpg); background-size: cover;" class="header pb-8 pt-5 pt-md-8">
      <span class="mask bg-gradient-dark opacity-8"></span>
      <div class="container-fluid">
        <div class="header-body"></div>
      </div>
    </div>

    <div class="container-fluid mt--8">
      <div class="row">
        <div class="col">
          <div class="card shadow">
            <div class="card-header border-0">
              <h3>Select Customer and Products</h3>
            </div>

            <!-- Begin form -->
            <form method="post" action="make_oder.php">
              <div class="card-body">
                <div class="form-row mb-3">
                  <div class="col-md-6">
                    <label for="customer_id">Select Staff Name</label>
                    <select name="customer_id" id="customer_id" class="form-control" required>
                      <option value="">-- Select Staff Name --</option>
                      <?php
                      $ret = "SELECT customer_id, customer_name FROM rpos_customers ORDER BY customer_name ASC";
                      $stmt = $mysqli->prepare($ret);
                      $stmt->execute();
                      $res = $stmt->get_result();
                      while ($cust = $res->fetch_object()) {
                        echo "<option value='{$cust->customer_id}'>" . htmlspecialchars($cust->customer_name) . "</option>";
                      }
                      ?>
                    </select>
                  </div>

                  <div class="col-md-3">
                    <label for="order_code">Order Code</label>
                    <input type="text" name="order_code" class="form-control" value="<?php echo $alpha . '-' . $beta; ?>" readonly>
                  </div>

                  <div class="col-md-3">
                    <label for="order_id">Order ID</label>
                    <input type="text" name="order_id" class="form-control" value="<?php echo $orderid; ?>" readonly>
                  </div>
                </div>

                <div class="table-responsive">
                  <table class="table align-items-center table-flush">
                    <thead class="thead-light">
                      <tr>
                        <th>Select</th>
                        <th>Image</th>
                        <th>Product Code</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Quantity</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $ret = "SELECT * FROM rpos_products ORDER BY created_at DESC";
                      $stmt = $mysqli->prepare($ret);
                      $stmt->execute();
                      $res = $stmt->get_result();
                      while ($prod = $res->fetch_object()) {
                      ?>
                        <tr>
                          <td>
                            <input type="checkbox" name="products[<?php echo $prod->prod_id; ?>][selected]" value="1">
                          </td>
                          <td>
                            <?php
                            $img = $prod->prod_img ?: 'default.jpg';
                            echo "<img src='../admin/assets/img/products/$img' height='60' width='60' class='img-thumbnail'>";
                            ?>
                          </td>
                          <td><?php echo htmlspecialchars($prod->prod_code); ?></td>
                          <td><?php echo htmlspecialchars($prod->prod_name); ?></td>
                          <td>₵<?php echo number_format($prod->prod_price, 2); ?></td>
                          <td>
                            <input type="number" name="products[<?php echo $prod->prod_id; ?>][quantity]" value="1" min="1" style="width: 60px;">
                          </td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
              </div>

              <div class="card-footer text-right">
                <button type="submit" name="make" class="btn btn-primary">
                  <i class="fas fa-cart-plus"></i> Place Order
                </button>
              </div>
            </form>
            <!-- End form -->

          </div>
        </div>
      </div>

      <?php require_once('partials/_footer.php'); ?>
    </div>
  </div>

  <?php require_once('partials/_scripts.php'); ?>
</body>
</html>
