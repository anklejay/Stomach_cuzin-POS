<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['products']) && isset($_POST['customer_id'])) {
    $order_id = $orderid;
    $order_code = $alpha . '-' . $beta;
    $customer_id = $_POST['customer_id'];

    // Fetch customer name
    $cust_stmt = $mysqli->prepare("SELECT customer_name FROM rpos_customers WHERE customer_id = ?");
    $cust_stmt->bind_param('s', $customer_id);
    $cust_stmt->execute();
    $cust_res = $cust_stmt->get_result();
    $customer = $cust_res->fetch_object();
    $customer_name = $customer->customer_name ?? '';

    if (!$customer_name) {
        $err = "Invalid customer selected.";
    } else {
        $total_price = 0;
        $order_items = [];
        $insert_stmt = $mysqli->prepare("INSERT INTO rpos_orders (prod_qty, order_id, order_code, customer_id, customer_name, prod_id, prod_name, prod_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($_POST['products'] as $prod_id => $details) {
            if (!isset($details['selected']) || $details['selected'] != 1) continue;

            $quantity = intval($details['quantity']);

            // Fetch product info
            $product_stmt = $mysqli->prepare("SELECT prod_name, prod_price FROM rpos_products WHERE prod_id = ?");
            $product_stmt->bind_param('s', $prod_id);
            $product_stmt->execute();
            $product_res = $product_stmt->get_result();
            $product = $product_res->fetch_object();

            if ($product) {
                $prod_name = $product->prod_name;
                $prod_price = $product->prod_price;
                $line_total = $prod_price * $quantity;
                $total_price += $line_total;

                // Insert each product into the orders table
                $insert_stmt->bind_param(
                    'ssssssss',
                    $quantity,
                    $order_id,
                    $order_code,
                    $customer_id,
                    $customer_name,
                    $prod_id,
                    $prod_name,
                    $prod_price
                );
                $insert_stmt->execute();

                // Store for summary
                $order_items[] = [
                    'prod_id'    => $prod_id,
                    'prod_name'  => $prod_name,
                    'unit_price' => $prod_price,
                    'quantity'   => $quantity,
                    'line_total' => $line_total
                ];
            }
        }

        if (count($order_items) > 0) {
            // Save order details in session
            $_SESSION['order_id'] = $order_id;
            $_SESSION['order_code'] = $order_code;
            $_SESSION['customer_name'] = $customer_name;
            $_SESSION['total_price'] = $total_price;
            $_SESSION['order_items'] = $order_items;

            header("Location: payments.php");
            exit();
        } else {
            $err = "No products selected or invalid product details.";
        }
    }
}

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

                    <!-- Error Message -->
                    <?php if (isset($err)) : ?>
                        <div class="alert alert-danger m-3"><?php echo $err; ?></div>
                    <?php endif; ?>

                    <!-- Begin form -->
                    <form method="post">
                        <div class="card-body">
                            <div class="form-row mb-3">
                                <div class="col-md-6">
                                    <label for="customer_id">Select Customer</label>
                                    <select name="customer_id" id="customer_id" class="form-control" required>
                                        <option value="">-- Select Customer --</option>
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
                                    <label>Order Code</label>
                                    <input type="text" name="order_code" class="form-control" value="<?php echo $alpha . '-' . $beta; ?>" readonly>
                                </div>

                                <div class="col-md-3">
                                    <label>Order ID</label>
                                    <input type="text" name="order_id" class="form-control" value="<?php echo $orderid; ?>" readonly>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table align-items-center table-flush">
                                    <thead class="thead-light">
                                    <tr>
                                        <th>Select</th>
                                        <th>Image</th>
                                        <th>Code</th>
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
                                            <td><input type="checkbox" name="products[<?php echo $prod->prod_id; ?>][selected]" value="1"></td>
                                            <td><img src="../admin/assets/img/products/<?php echo $prod->prod_img ?: 'default.jpg'; ?>" height="60" width="60" class="img-thumbnail"></td>
                                            <td><?php echo htmlspecialchars($prod->prod_code); ?></td>
                                            <td><?php echo htmlspecialchars($prod->prod_name); ?></td>
                                            <td>$<?php echo number_format($prod->prod_price, 2); ?></td>
                                            <td><input type="number" name="products[<?php echo $prod->prod_id; ?>][quantity]" value="1" min="1" style="width: 60px;"></td>
                                        </tr>
                                    <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="card-footer text-right">
                            <button type="submit" class="btn btn-primary">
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
