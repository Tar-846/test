
<?php
require_once "db.php";

// จำนวนลูกค้าทั้งหมด
$sql = "SELECT COUNT(*) FROM customer_tbl";
$totalCustomer = $conn->query($sql)->fetchColumn();

// จำนวนสินค้าทั้งหมด
$sql = "SELECT COUNT(*) FROM product_tbl";
$totalProduct = $conn->query($sql)->fetchColumn();

// จำนวนสินค้าคงเหลือรวม
$sql = "SELECT COALESCE(SUM(product_pice), 0) FROM product_tbl";
$totalStock = $conn->query($sql)->fetchColumn();

// จำนวนคำสั่งซื้อทั้งหมด
$sql = "SELECT COUNT(*) FROM order_tbl";
$totalOrder = $conn->query($sql)->fetchColumn();

// ยอดขายรวมจากคำสั่งซื้อ
$sql = "SELECT COALESCE(SUM(
            order_tbl.order_pice * product_tbl.product_price
        ), 0)
        FROM order_tbl
        INNER JOIN product_tbl
        ON order_tbl.product_id = product_tbl.product_id";

$totalSales = $conn->query($sql)->fetchColumn();

// รายการคำสั่งซื้อล่าสุด
$sql = "SELECT
            order_tbl.*,
            customer_tbl.customer_name,
            product_tbl.product_name,
            product_tbl.product_price
        FROM order_tbl
        LEFT JOIN customer_tbl
        ON order_tbl.customer_id = customer_tbl.customer_id
        LEFT JOIN product_tbl
        ON order_tbl.product_id = product_tbl.product_id
        ORDER BY order_tbl.order_date DESC
        LIMIT 5";

$latestOrders = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php include "menu.php"; ?>

<h1>ยินดีต้อนรับสู่ร้านค้าของผมนะครับ.!</h1>
<p>✨ ระบบจัดการร้านค้าแสนสนุก.. ✨</p>

<div class="dashboard">

    <div class="card">
        <h3>👨‍👩‍👧 ลูกค้าทั้งหมด</h3>
        <h2><?php echo $totalCustomer; ?> คน</h2>
    </div>

    <div class="card">
        <h3>📦 สินค้าทั้งหมด</h3>
        <h2><?php echo $totalProduct; ?> รายการ</h2>
    </div>

    <div class="card">
        <h3>🧸 สินค้าคงเหลือ</h3>
        <h2><?php echo $totalStock; ?> ชิ้น</h2>
    </div>

    <div class="card">
        <h3>🛒 คำสั่งซื้อทั้งหมด</h3>
        <h2><?php echo $totalOrder; ?> รายการ</h2>
    </div>

    <div class="card">
        <h3>💰 ยอดขายรวม</h3>
        <h2><?php echo number_format($totalSales, 2); ?> บาท</h2>
    </div>

</div>

<h2>รายการคำสั่งซื้อล่าสุด</h2>

<table border="1" cellpadding="10">

    <tr>
        <th>ลูกค้า</th>
        <th>สินค้า</th>
        <th>จำนวน</th>
        <th>ยอดรวม</th>
        <th>วันที่สั่งซื้อ</th>
    </tr>

    <?php foreach ($latestOrders as $order) { ?>

    <tr>
        <td>
            <?php echo htmlspecialchars($order['customer_name'] ?? 'ไม่พบลูกค้า'); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($order['product_name'] ?? 'ไม่พบสินค้า'); ?>
        </td>

        <td>
            <?php echo number_format($order['order_pice']); ?> ชิ้น
        </td>

        <td>
            <?php
            echo number_format(
                ($order['product_price'] ?? 0) * $order['order_pice'], 2
            );
            ?> บาท
        </td>

        <td>
            <?php echo htmlspecialchars($order['order_date']); ?>
        </td>
    </tr>

    <?php } ?>

</table>

</body>
</html>
