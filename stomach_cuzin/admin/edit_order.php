<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();

if (!isset($_GET['order_code'])) {
    header('Location: payments.php');
    exit();
}

$order_code = $_GET['order_code'];

// Handle form submission to update order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['products'])) {
    // Delete existing items for this order first
    $del_stmt = $mysqli->prepare("DELETE FROM rpos_orders WHERE order_code = ?");
    $del_stmt->bind_param('s', $order_code);
    $del_stmt->execute();
    $del_stmt->close();

    $customer_id = $_POST['customer_id'];
    $order_id = $_POST['order_id'];
    $order_code_post = $_POST['order_code'];

    // Fetch customer name for storage
    $cust_stmt = $mysqli->prepare("SELECT customer_name FROM rpos_customers WHERE customer_id = ?");
    $cust_stmt->bind_param('s', $customer_id);
    $cust_stmt->execute();
    $cust_res = $cust_stmt->get_result();
    $customer = $cust_res->fetch_object();
    $customer_name = $customer->customer_name ?? '';
    $cust_stmt->close();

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
        $product_stmt->close();

        if ($product) {
            $prod_name = $product->prod_name;
            $prod_price = $product->prod_price;

            $insert_stmt->bind_param(
                'ssssssss',
                $quantity,
                $order_id,
                $order_code_post,
                $customer_id,
                $customer_name,
                $prod_id,
                $prod_name,
                $prod_price
            );
            $insert_stmt->execute();
        }
    }
    $insert_stmt->close();

    $_SESSION['success'] = "Order updated successfully.";
    header("Location: payments.php");
    exit();
}

// Fetch existing order items and customer info to populate form
$order_items_stmt = $mysqli->prepare("SELECT * FROM rpos_orders WHERE order_code = ?");
$order_items_stmt->bind_param('s', $order_code);
$order_items_stmt->execute();
$order_items_res = $order_items_stmt->get_result();

$order_items = [];
$order_id = null;
$customer_id = null;
$order_code_val = null;

while ($item = $order_items_res->fetch_object()) {
    $order_items[$item->prod_id] = [
        'prod_name' => $item->prod_name,
        'prod_price' => $item->prod_price,
        'prod_qty' => $item->prod_qty,
        'selected' => true
    ];
    $order_id = $item->order_id;
    $customer_id = $item->customer_id;
    $order_code_val = $item->order_code;
}

$order_items_stmt->close();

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
                        <h3>Edit Order: <?php echo htmlspecialchars($order_code_val); ?></h3>
                    </div>

                    <form method="post" action="">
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
                                            $selected = ($cust->customer_id == $customer_id) ? 'selected' : '';
                                            echo "<option value='{$cust->customer_id}' $selected>" . htmlspecialchars($cust->customer_name) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label>Order Code</label>
                                    <input type="text" name="order_code" class="form-control" value="<?php echo htmlspecialchars($order_code_val); ?>" readonly>
                                </div>

                                <div class="col-md-3">
                                    <label>Order ID</label>
                                    <input type="text" name="order_id" class="form-control" value="<?php echo htmlspecialchars($order_id); ?>" readonly>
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
                                        // Fetch all products for selection
                                        $ret = "SELECT * FROM rpos_products ORDER BY created_at DESC";
                                        $stmt = $mysqli->prepare($ret);
                                        $stmt->execute();
                                        $res = $stmt->get_result();
                                        while ($prod = $res->fetch_object()) {
                                            $isSelected = isset($order_items[$prod->prod_id]);
                                            $qty = $isSelected ? $order_items[$prod->prod_id]['prod_qty'] : 1;
                                            ?>
                                            <tr>
                                                <td>
                                                    <input type="checkbox" name="products[<?php echo $prod->prod_id; ?>][selected]" value="1" <?php echo $isSelected ? 'checked' : ''; ?>>
                                                </td>
                                                <td>
                                                    <img src="../admin/assets/img/products/<?php echo $prod->prod_img ?: 'default.jpg'; ?>" height="60" width="60" class="img-thumbnail">
                                                </td>
                                                <td><?php echo htmlspecialchars($prod->prod_code); ?></td>
                                                <td><?php echo htmlspecialchars($prod->prod_name); ?></td>
                                                <td>$<?php echo number_format($prod->prod_price, 2); ?></td>
                                                <td>
                                                    <input type="number" name="products[<?php echo $prod->prod_id; ?>][quantity]" value="<?php echo $qty; ?>" min="1" style="width: 60px;">
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="card-footer text-right">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Update Order
                            </button>
                            <a href="payments.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
        <?php require_once('partials/_footer.php'); ?>
    </div>
</div>

<?php require_once('partials/_scripts.php'); ?>
</body>
</html>
