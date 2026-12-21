
<?php
require_once "db.php";

// =====================================
// กำหนดหมวดหมู่สินค้า
// =====================================

$categories = [
    "DRINK" => "DR",
    "FOOD" => "FD",
    "EQUIPMENT" => "EQ"
];

$categoryNames = [
    "DRINK" => "เครื่องดื่ม",
    "FOOD" => "อาหาร",
    "EQUIPMENT" => "อุปกรณ์"
];

// =====================================
// ฟังก์ชันสร้างรหัสสินค้าอัตโนมัติ
// =====================================

function generateProductID($conn, $category, $categories)
{
    $prefix = $categories[$category];

    $sql = "SELECT product_id
            FROM product_tbl
            WHERE product_id LIKE :prefix
            ORDER BY product_id DESC
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':prefix' => $prefix . '%'
    ]);

    $lastProduct = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lastProduct) {

        $number = (int) substr(
            $lastProduct['product_id'],
            strlen($prefix)
        );

        $number++;

    } else {

        $number = 1;

    }

    return $prefix . str_pad($number, 3, "0", STR_PAD_LEFT);
}

// =====================================
// เพิ่มข้อมูลสินค้า
// =====================================

if (isset($_POST['save'])) {

    $category = $_POST['product_category'];

    // ตรวจสอบหมวดหมู่
    if (!isset($categories[$category])) {
        die("หมวดหมู่สินค้าไม่ถูกต้อง");
    }

    // สร้างรหัสสินค้า
    $newProductID = generateProductID(
        $conn,
        $category,
        $categories
    );

    $sql = "INSERT INTO product_tbl
            (
                product_id,
                product_name,
                product_price,
                product_pice,
                product_category
            )
            VALUES
            (
                :id,
                :name,
                :price,
                :pice,
                :category
            )";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':id' => $newProductID,
        ':name' => $_POST['product_name'],
        ':price' => $_POST['product_price'],
        ':pice' => $_POST['product_pice'],
        ':category' => $category
    ]);

    header("Location: index_product.php");
    exit;
}

// =====================================
// แก้ไขข้อมูลสินค้า
// =====================================

if (isset($_POST['update'])) {

    $sql = "UPDATE product_tbl
            SET product_name = :name,
                product_price = :price,
                product_pice = :pice
            WHERE product_id = :id";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':name' => $_POST['product_name'],
        ':price' => $_POST['product_price'],
        ':pice' => $_POST['product_pice'],
        ':id' => $_POST['product_id']
    ]);

    header("Location: index_product.php");
    exit;
}

// =====================================
// ลบข้อมูลสินค้า
// =====================================

if (isset($_POST['delete'])) {

    $sql = "DELETE FROM product_tbl
            WHERE product_id = :id";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':id' => $_POST['product_id']
    ]);

    header("Location: index_product.php");
    exit;
}

// =====================================
// ดึงข้อมูลสินค้าที่ต้องการแก้ไข
// =====================================

$editProduct = null;

if (isset($_GET['edit'])) {

    $sql = "SELECT *
            FROM product_tbl
            WHERE product_id = :id";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':id' => $_GET['edit']
    ]);

    $editProduct = $stmt->fetch(PDO::FETCH_ASSOC);
}

// =====================================
// ดึงข้อมูลสินค้าทั้งหมด
// =====================================

$sql = "SELECT *
        FROM product_tbl
        ORDER BY product_id ASC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="th">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>ระบบจัดการสินค้า</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<?php include "menu.php"; ?>

<h1>ระบบจัดการข้อมูลสินค้า</h1>

<h2>
    <?php
    echo $editProduct
        ? "แก้ไขข้อมูลสินค้า"
        : "เพิ่มข้อมูลสินค้า";
    ?>
</h2>

<!-- =================================
     ฟอร์มเพิ่มและแก้ไขสินค้า
================================= -->

<form method="POST">

    <?php if ($editProduct) { ?>

        <!-- โหมดแก้ไขสินค้า -->

        <label>รหัสสินค้า</label><br>

        <input type="text"
            name="product_id"
            value="<?php echo htmlspecialchars($editProduct['product_id']); ?>"
            readonly>

        <br><br>

        <label>หมวดหมู่สินค้า</label><br>

        <input type="text"
            value="<?php
                echo htmlspecialchars(
                    $categoryNames[$editProduct['product_category']]
                    ?? $editProduct['product_category']
                );
            ?>"
            readonly>

        <br><br>

    <?php } else { ?>

        <!-- โหมดเพิ่มสินค้า -->

        <label>หมวดหมู่สินค้า</label><br>

        <select name="product_category" required>

            <option value="">-- เลือกหมวดหมู่สินค้า --</option>

            <option value="DRINK">เครื่องดื่ม</option>

            <option value="FOOD">อาหาร</option>

            <option value="EQUIPMENT">อุปกรณ์</option>

        </select>

        <br><br>

        <label>รหัสสินค้า</label><br>

        <input type="text"
            value="ระบบสร้างรหัสให้อัตโนมัติ"
            readonly>

        <br><br>

    <?php } ?>

    <!-- ชื่อสินค้า -->

    <label>ชื่อสินค้า</label><br>

    <input type="text"
        name="product_name"
        maxlength="30"
        value="<?php echo htmlspecialchars($editProduct['product_name'] ?? ''); ?>"
        required>

    <br><br>

    <!-- ราคาสินค้า -->

    <label>ราคาสินค้า</label><br>

    <input type="number"
        name="product_price"
        min="0"
        value="<?php echo htmlspecialchars($editProduct['product_price'] ?? ''); ?>"
        required>

    <br><br>

    <!-- จำนวนสินค้า -->

    <label>จำนวนสินค้าในสต็อก</label><br>

    <input type="number"
        name="product_pice"
        min="0"
        value="<?php echo htmlspecialchars($editProduct['product_pice'] ?? ''); ?>"
        required>

    <br><br>

    <!-- ปุ่มบันทึก -->

    <?php if ($editProduct) { ?>

        <button type="submit" name="update">
            บันทึกการแก้ไข
        </button>

        <a href="index_product.php">
            ยกเลิก
        </a>

    <?php } else { ?>

        <button type="submit" name="save">
            เพิ่มสินค้า
        </button>

    <?php } ?>

</form>

<hr>

<!-- =================================
     ตารางแสดงรายการสินค้า
================================= -->

<h2>รายการสินค้าทั้งหมด</h2>

<table>

    <tr>

        <th>รหัสสินค้า</th>

        <th>หมวดหมู่</th>

        <th>ชื่อสินค้า</th>

        <th>ราคา</th>

        <th>จำนวนสินค้าในสต็อก</th>

        <th>จัดการ</th>

    </tr>

    <?php foreach ($products as $product) { ?>

    <tr>

        <!-- รหัสสินค้า -->

        <td>
            <?php echo htmlspecialchars($product['product_id']); ?>
        </td>

        <!-- หมวดหมู่ -->

        <td>
            <?php
            echo htmlspecialchars(
                $categoryNames[$product['product_category']]
                ?? $product['product_category']
            );
            ?>
        </td>

        <!-- ชื่อสินค้า -->

        <td>
            <?php echo htmlspecialchars($product['product_name']); ?>
        </td>

        <!-- ราคา -->

        <td>
            <?php echo number_format($product['product_price']); ?> บาท
        </td>

        <!-- จำนวนสินค้า -->

        <td>
            <?php echo htmlspecialchars($product['product_pice']); ?>
        </td>

        <!-- ปุ่มจัดการ -->

        <td>

            <a href="index_product.php?edit=<?php echo urlencode($product['product_id']); ?>">
                แก้ไข
            </a>

            |

            <form method="POST"
                style="display:inline;"
                onsubmit="return confirm('ยืนยันการลบสินค้านี้หรือไม่?');">

                <input type="hidden"
                    name="product_id"
                    value="<?php echo htmlspecialchars($product['product_id']); ?>">

                <button type="submit" name="delete">
                    ลบ
                </button>

            </form>

        </td>

    </tr>

    <?php } ?>

</table>

</body>
</html>
