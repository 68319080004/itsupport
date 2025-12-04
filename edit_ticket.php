<?php
session_start();
require_once 'connect.php';

// เช็ค Login
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$id = $_GET['id'];
$sql = "SELECT * FROM tickets WHERE id = $id";
$result = $conn->query($sql);
$row = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $reporter_name = $_POST['reporter_name'];
    $device_name = $_POST['device_name'];
    $description = $_POST['description'];
    $status = $_POST['status']; 

    $sql = "UPDATE tickets SET reporter_name='$reporter_name', device_name='$device_name', description='$description', status='$status' WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        // ⭐ จุดแก้: เช็คสิทธิ์ก่อนเด้งกลับ
        if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: index.php");
        }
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
    <title>แก้ไขรายการ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <style> body { font-family: 'Prompt', sans-serif; background: #f3f4f6; display: flex; align-items: center; height: 100vh; } </style>
</head>
<body>
    <div class="container" style="max-width: 500px;">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3 border-0">
                <h5 class="mb-0 fw-bold text-primary">แก้ไขข้อมูล / อัปเดตสถานะ</h5>
            </div>
            <div class="card-body p-4">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label text-muted small">ชื่อผู้แจ้ง</label>
                        <input type="text" name="reporter_name" class="form-control" value="<?php echo htmlspecialchars($row['reporter_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">อุปกรณ์</label>
                        <input type="text" name="device_name" class="form-control" value="<?php echo htmlspecialchars($row['device_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">รายละเอียด</label>
                        <textarea name="description" class="form-control" rows="3" required><?php echo htmlspecialchars($row['description']); ?></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">สถานะงานซ่อม</label>
                        <select name="status" class="form-select border-primary">
                            <option value="Pending" <?php if($row['status']=='Pending') echo 'selected'; ?>>🟡 Pending (รอตรวจสอบ)</option>
                            <option value="In Progress" <?php if($row['status']=='In Progress') echo 'selected'; ?>>🔵 In Progress (กำลังซ่อม)</option>
                            <option value="Resolved" <?php if($row['status']=='Resolved') echo 'selected'; ?>>🟢 Resolved (เสร็จสิ้น)</option>
                        </select>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary fw-bold">บันทึกการแก้ไข</button>
                        
                        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                            <a href="admin_dashboard.php" class="btn btn-light text-muted">ย้อนกลับ</a>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-light text-muted">ย้อนกลับ</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>