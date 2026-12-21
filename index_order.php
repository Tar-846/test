
<?php
require_once "db.php";

// =====================================
// กำหนดชื่อหมวดหมู่สินค้า
// =====================================

$categoryNames = [
    "DRINK" => "เครื่องดื่ม",
    "FOOD" => "อาหาร",
    "EQUIPMENT" => "อุปกรณ์",
    "OTHER" => "อื่น ๆ"
];

// =====================================
// บันทึกคำสั่งซื้อ
// =====================================

if (isset($_POST['save'])) {

    $customer_id = $_POST['customer_id'];
    $product_id = $_POST['product_id'];
    $order_pice = (int) $_POST['order_pice'];

    try {

        $conn->beginTransaction();

        // ตรวจสอบและล็อกข้อมูลสินค้า
        $sql = "SELECT product_price, product_pice
                FROM product_tbl
                WHERE product_id = :id
                FOR UPDATE";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':id' => $product_id
        ]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("ไม่พบสินค้าที่เลือก");
        }

        // ตรวจสอบจำนวนสินค้า
        if ($order_pice <= 0) {
            throw new Exception("จำนวนสินค้าต้องมากกว่า 0");
        }

        if ($order_pice > $product['product_pice']) {
            throw new Exception("สินค้าในสต็อกไม่เพียงพอ");
        }

        // ตรวจสอบลูกค้า
        $sql = "SELECT customer_id
                FROM customer_tbl
                WHERE customer_id = :id";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':id' => $customer_id
        ]);

        if (!$stmt->fetch()) {
            throw new Exception("ไม่พบข้อมูลลูกค้า");
        }

        // บันทึกคำสั่งซื้อ
        $sql = "INSERT INTO order_tbl
                (customer_id, product_id, order_date, order_pice)
                VALUES (:customer, :product, NOW(), :pice)";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':customer' => $customer_id,
            ':product' => $product_id,
            ':pice' => $order_pice
        ]);

        // หักสินค้าออกจากสต็อก
        $sql = "UPDATE product_tbl
                SET product_pice = product_pice - :pice
                WHERE product_id = :id";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':pice' => $order_pice,
            ':id' => $product_id
        ]);

        // ยืนยันการทำรายการ
        $conn->commit();

        header("Location: index_order.php");
        exit;

    } catch (Exception $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $error = $e->getMessage();
    }
}

// =====================================
// ดึงข้อมูลลูกค้า
// =====================================

$sql = "SELECT * FROM customer_tbl
        ORDER BY customer_id ASC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// ดึงข้อมูลสินค้า
// =====================================

$sql = "SELECT * FROM product_tbl
        ORDER BY product_id ASC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// ดึงรายการคำสั่งซื้อ
// =====================================

$sql = "SELECT
            order_tbl.*,
            customer_tbl.customer_name,
            product_tbl.product_id,
            product_tbl.product_name,
            product_tbl.product_category,
            product_tbl.product_price

        FROM order_tbl

        LEFT JOIN customer_tbl
            ON order_tbl.customer_id = customer_tbl.customer_id

        LEFT JOIN product_tbl
            ON order_tbl.product_id = product_tbl.product_id

        ORDER BY order_tbl.order_date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="th">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>ระบบจัดการคำสั่งซื้อ</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<?php include "menu.php"; ?>

<h1>ระบบจัดการคำสั่งซื้อ</h1>

<h2>สร้างคำสั่งซื้อใหม่</h2>

<!-- แสดงข้อความแจ้งเตือน -->

<?php if (isset($error)) { ?>

    <p style="color:red; font-weight:bold;">
        <?php echo htmlspecialchars($error); ?>
    </p>

<?php } ?>

<!-- =====================================
     ฟอร์มสร้างคำสั่งซื้อ
===================================== -->

<form method="POST">

    <label>เลือกลูกค้า</label><br>

    <select name="customer_id" required>

        <option value="">-- เลือกลูกค้า --</option>

        <?php foreach ($customers as $customer) { ?>

            <option value="<?php echo htmlspecialchars($customer['customer_id']); ?>">

                <?php echo htmlspecialchars($customer['customer_id']); ?>
                -
                <?php echo htmlspecialchars($customer['customer_name']); ?>

            </option>

        <?php } ?>

    </select>

    <br><br>

    <label>เลือกสินค้า</label><br>

    <select name="product_id" required>

        <option value="">-- เลือกสินค้า --</option>

        <?php foreach ($products as $product) { ?>

            <option
                value="<?php echo htmlspecialchars($product['product_id']); ?>"
                <?php echo ($product['product_pice'] <= 0) ? 'disabled' : ''; ?>>

                <?php echo htmlspecialchars($product['product_id']); ?>

                -
                <?php echo htmlspecialchars($product['product_name']); ?>

                (<?php
                    echo htmlspecialchars(
                        $categoryNames[$product['product_category']]
                        ?? $product['product_category']
                    );
                ?>)

                ราคา <?php echo number_format($product['product_price']); ?> บาท

                / คงเหลือ <?php echo number_format($product['product_pice']); ?> ชิ้น

                <?php
                if ($product['product_pice'] <= 0) {
                    echo "- สินค้าหมด";
                }
                ?>

            </option>

        <?php } ?>

    </select>

    <br><br>

    <label>จำนวนสินค้าที่สั่งซื้อ</label><br>

    <input type="number"
           name="order_pice"
           min="1"
           required>

    <br><br>

    <button type="submit" name="save">
        ยืนยันคำสั่งซื้อ
    </button>

</form>

<hr>

<!-- =====================================
     ตารางรายการคำสั่งซื้อ
===================================== -->

<h2>รายการคำสั่งซื้อ</h2>

<table>

    <tr>

        <th>ลูกค้า</th>

        <th>รหัสสินค้า</th>

        <th>ชื่อสินค้า</th>

        <th>หมวดหมู่</th>

        <th>ราคาต่อชิ้น</th>

        <th>จำนวน</th>

        <th>ยอดรวม</th>

        <th>วันที่สั่งซื้อ</th>

    </tr>

    <?php foreach ($orders as $order) { ?>

    <tr>

        <!-- ลูกค้า -->

        <td>
            <?php
            echo htmlspecialchars(
                $order['customer_name'] ?? 'ไม่พบลูกค้า'
            );
            ?>
        </td>

        <!-- รหัสสินค้า -->

        <td>
            <?php
            echo htmlspecialchars(
                $order['product_id'] ?? '-'
            );
            ?>
        </td>

        <!-- ชื่อสินค้า -->

        <td>
            <?php
            echo htmlspecialchars(
                $order['product_name'] ?? 'ไม่พบสินค้า'
            );
            ?>
        </td>

        <!-- หมวดหมู่ -->

        <td>
            <?php
            $category = $order['product_category'] ?? '';

            echo htmlspecialchars(
                $categoryNames[$category] ?? $category
            );
            ?>
        </td>

        <!-- ราคาต่อชิ้น -->

        <td>
            <?php
            echo number_format(
                $order['product_price'] ?? 0
            );
            ?> บาท
        </td>

        <!-- จำนวน -->

        <td>
            <?php
            echo number_format($order['order_pice']);
            ?> ชิ้น
        </td>

        <!-- ยอดรวม -->

        <td>
            <?php
            echo number_format(
                ($order['product_price'] ?? 0)
                * $order['order_pice']
            );
            ?> บาท
        </td>

        <!-- วันที่ -->

        <td>
            <?php
            echo htmlspecialchars($order['order_date']);
            ?>
        </td>

    </tr>

    <?php } ?>

</table>

</body>
</html>
