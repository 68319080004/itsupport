<?php
session_start();
require_once 'connect.php';

// ถ้ายังไม่ล็อกอิน ดีดออก
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

// ⭐ จุดแก้: ระบบเช็คชื่ออัตโนมัติ
// 1. ลองเอาชื่อจริงมาก่อน
// 2. ถ้าไม่มี ให้เอา Username มาใช้แทน
$current_name = "";
if (!empty($_SESSION['fullname'])) {
    $current_name = $_SESSION['fullname'];
} else {
    $current_name = $_SESSION['username']; // ใช้ Username แทนถ้าไม่มีชื่อจริง
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // บันทึกโดยใช้ชื่อที่เตรียมไว้ (ห้ามรับจากฟอร์ม)
    $reporter_name = $current_name; 
    
    $device_name = $conn->real_escape_string($_POST['device_name']);
    $description = $conn->real_escape_string($_POST['description']);
    
    $sql = "INSERT INTO tickets (reporter_name, device_name, description, status) 
            VALUES ('$reporter_name', '$device_name', '$description', 'Pending')";

    if ($conn->query($sql) === TRUE) {
        header("Location: index.php");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แจ้งซ่อมอุปกรณ์</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; font-family: 'Prompt', sans-serif; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card-form { width: 100%; max-width: 500px; border-radius: 16px; border: none; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .card-header { background: white; border-bottom: 1px solid #f1f5f9; padding: 20px; border-radius: 16px 16px 0 0; }
    </style>
</head>
<body>

    <div class="card card-form">
        <div class="card-header text-center">
            <h4 class="mb-0 fw-bold text-primary">แบบฟอร์มแจ้งซ่อม</h4>
        </div>
        <div class="card-body p-4">
            <form method="post">
                <div class="mb-3">
                    <label class="form-label text-muted small">ผู้แจ้ง (Reporter)</label>
                    <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($current_name); ?>" disabled>
                    <div class="form-text text-muted small">*ระบบดึงชื่อจากบัญชีที่ล็อกอิน</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">ชื่ออุปกรณ์ / หมายเลขเครื่อง</label>
                    <input type="text" name="device_name" class="form-control" placeholder="เช่น PC-01, Printer ชั้น 2" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">รายละเอียดปัญหา</label>
                    <textarea name="description" class="form-control" rows="4" placeholder="อธิบายอาการเสีย..." required></textarea>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary py-2 fw-bold">ยืนยันการแจ้งซ่อม</button>
                    <a href="index.php" class="btn btn-light text-muted">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>