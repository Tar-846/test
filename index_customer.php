
<?php
require_once "db.php";

// สร้างรหัสลูกค้าครับ
$sql = "SELECT customer_id
        FROM customer_tbl
        WHERE customer_id LIKE 'CUS%'
        ORDER BY customer_id DESC
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->execute();

$lastCustomer = $stmt->fetch(PDO::FETCH_ASSOC);

if ($lastCustomer) {
    $number = (int) substr($lastCustomer['customer_id'], 3);
    $number++;
} else {
    $number = 1;
}

$newCustomerID = "CUS" . str_pad($number, 3, "0", STR_PAD_LEFT);


// เพิ่มข้อมูลลูกค้าที่น่ารัก
if (isset($_POST['save'])) {
    $sql = "INSERT INTO customer_tbl
            (customer_id, customer_name, customer_addrass, customer_phone)
            VALUES (:id, :name, :address, :phone)";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':id' => $newCustomerID,
        ':name' => $_POST['customer_name'],
        ':address' => $_POST['customer_addrass'],
        ':phone' => $_POST['customer_phone']
    ]);

    header("Location: index_customer.php");
    exit;
}

// แก้ไขข้อมูลลูกค้า
if (isset($_POST['update'])) {
    $sql = "UPDATE customer_tbl
            SET customer_name = :name,
                customer_addrass = :address,
                customer_phone = :phone
            WHERE customer_id = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':name' => $_POST['customer_name'],
        ':address' => $_POST['customer_addrass'],
        ':phone' => $_POST['customer_phone'],
        ':id' => $_POST['customer_id']
    ]);

    header("Location: index_customer.php");
    exit;
}

// ลบข้อมูลลูกค้า
if (isset($_POST['delete'])) {
    $sql = "DELETE FROM customer_tbl WHERE customer_id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $_POST['customer_id']]);

    header("Location: index_customer.php");
    exit;
}

// ดึงข้อมูลสำหรับแก้ไข
$editCustomer = null;

if (isset($_GET['edit'])) {
    $sql = "SELECT * FROM customer_tbl WHERE customer_id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $_GET['edit']]);
    $editCustomer = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ดึงรายการลูกค้าทั้งหมด
$sql = "SELECT * FROM customer_tbl";
$stmt = $conn->prepare($sql);
$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ระบบจัดการลูกค้า</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "menu.php"; ?>

<h1>ระบบจัดการข้อมูลลูกค้า</h1>

<h2>
    <?php echo $editCustomer ? "แก้ไขข้อมูลลูกค้า" : "เพิ่มข้อมูลลูกค้า"; ?>
</h2>

<form method="POST">

    <label>รหัสลูกค้า</label><br>
    <input type="text"
        value="<?php
            echo htmlspecialchars(
                $editCustomer['customer_id'] ?? $newCustomerID
            );
        ?>"
        readonly>

    <br><br>

    <label>ชื่อลูกค้า</label><br>
    <input type="text" name="customer_name"
        value="<?php echo htmlspecialchars($editCustomer['customer_name'] ?? ''); ?>"
        maxlength="30" required>
    <br><br>

    <label>ที่อยู่</label><br>
    <input type="text" name="customer_addrass"
        value="<?php echo htmlspecialchars($editCustomer['customer_addrass'] ?? ''); ?>"
        maxlength="50" required>
    <br><br>

    <label>เบอร์โทรศัพท์</label><br>
    <input type="text" name="customer_phone"
        value="<?php echo htmlspecialchars($editCustomer['customer_phone'] ?? ''); ?>"
        maxlength="10" required>
    <br><br>

    <?php if ($editCustomer) { ?>

        <button type="submit" name="update">บันทึกการแก้ไข</button>
        <a href="index_customer.php">ยกเลิก</a>

    <?php } else { ?>

        <button type="submit" name="save">เพิ่มข้อมูล</button>

    <?php } ?>

</form>

<hr>

<h2>รายการข้อมูลลูกค้า</h2>

<table border="1" cellpadding="10">

    <tr>
        <th>รหัสลูกค้า</th>
        <th>ชื่อลูกค้า</th>
        <th>ที่อยู่</th>
        <th>เบอร์โทรศัพท์</th>
        <th>จัดการ</th>
    </tr>

    <?php foreach ($customers as $customer) { ?>

    <tr>
        <td><?php echo htmlspecialchars($customer['customer_id']); ?></td>
        <td><?php echo htmlspecialchars($customer['customer_name']); ?></td>
        <td><?php echo htmlspecialchars($customer['customer_addrass']); ?></td>
        <td><?php echo htmlspecialchars($customer['customer_phone']); ?></td>

        <td>
            <a href="index_customer.php?edit=<?php echo urlencode($customer['customer_id']); ?>">
                แก้ไข
            </a>

            |

            <form method="POST" style="display:inline;"
                onsubmit="return confirm('ยืนยันการลบข้อมูลลูกค้ารายนี้หรือไม่?');">

                <input type="hidden" name="customer_id"
                    value="<?php echo htmlspecialchars($customer['customer_id']); ?>">

                <button type="submit" name="delete">ลบ</button>

            </form>
        </td>
    </tr>

    <?php } ?>

</table>

</body>
</html>
