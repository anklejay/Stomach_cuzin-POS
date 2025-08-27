<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();

if (!isset($_GET['order_code'])) {
    die("Order code not provided.");
}

$order_code = $_GET['order_code'];

$ret = "SELECT * FROM rpos_orders WHERE order_code = ?";
$stmt = $mysqli->prepare($ret);
$stmt->bind_param('s', $order_code);
$stmt->execute();
$res = $stmt->get_result();

$orders = [];
$total_amount = 0;
$created_at = '';
$customer_name = '';

while ($order = $res->fetch_object()) {
    $orders[] = $order;
    $line_total = $order->prod_price * $order->prod_qty;
    $total_amount += $line_total;
    $created_at = $order->created_at;
    $customer_name = $order->customer_name;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - <?php echo htmlspecialchars($order_code); ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            background: #f7f7f7;
        }

        .receipt-box {
            width: 280px;
            margin: 30px auto;
            background: white;
            padding: 15px;
            box-shadow: 0 0 5px rgba(0,0,0,0.15);
            border: 1px solid #eee;
        }

        .receipt-box h2, .receipt-box p {
            text-align: center;
            margin: 0;
            font-size: 12px;
        }

        .receipt-box img {
            display: block;
            margin: 0 auto 5px;
            width: 80px;
            height: auto;
        }

        .line {
            border-bottom: 1px dashed #000;
            margin: 10px 0;
        }

        .details {
            width: 100%;
            border-collapse: collapse;
        }

        .details th, .details td {
            font-size: 11px;
            padding: 3px 0;
        }

        .details th:nth-child(1),
        .details td:nth-child(1) {
            text-align: left;
            width: 45%;
        }

        .details th:nth-child(2),
        .details td:nth-child(2) {
            text-align: center;
            width: 15%;
        }

        .details th:nth-child(3),
        .details td:nth-child(3),
        .details th:nth-child(4),
        .details td:nth-child(4) {
            text-align: right;
            width: 20%;
        }

        .total td {
            padding-top: 10px;
            font-weight: bold;
            text-align: right;
        }

        @media print {
            #print-btn {
                display: none;
            }

            body {
                background: white;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-box" id="receipt">
        <!-- Uncomment the line below to add logo -->
        <!-- <img src="assets/img/brand/reposs.png" alt="Stomach Cuzin Logo"> -->

        <h2><strong>STOMACH CUZIN</strong></h2>
        <p>AKUSE-OKWENYA ROAD, SOMANYA</p>
        <p>TEL: +233 241 800 099</p>

        <div class="line"></div>

        <p><strong>Receipt #: </strong><?php echo htmlspecialchars($order_code); ?></p>
        <p><strong>Staff: </strong><?php echo htmlspecialchars($customer_name); ?></p>
        <p><strong>Date: </strong><?php echo date('d M Y, g:i A', strtotime($created_at)); ?></p>

        <div class="line"></div>

        <table class="details">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Unit</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): 
                    $line_total = $order->prod_price * $order->prod_qty;
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order->prod_name); ?></td>
                        <td><?php echo $order->prod_qty; ?></td>
                        <td>₵<?php echo number_format($order->prod_price, 2); ?></td>
                        <td>₵<?php echo number_format($line_total, 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total">
                    <td colspan="3">Total</td>
                    <td>₵<?php echo number_format($total_amount, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="line"></div>

        <p>THANK YOU FOR YOUR PURCHASE!</p>
        <p><em>Visit again soon 😊</em></p>
    </div>

    <div style="text-align: center;">
        <button id="print-btn" onclick="window.print();" style="margin-top:10px;padding:6px 12px;">🖨️ Print</button>
    </div>
</body>
</html>
