<?php
session_start();
require_once 'connect.php';

// 1. เช็ค Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_user = $_SESSION['fullname']; // ดึงชื่อคนล็อกอินมาใช้

// 2. ฟังก์ชันลบ (User ลบของตัวเองได้ / Admin ลบได้หมด)
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    if ($_SESSION['role'] == 'admin') {
        // Admin ลบได้เลย
        $stmt = $conn->prepare("DELETE FROM tickets WHERE id = ?");
        $stmt->bind_param("i", $id);
    } else {
        // User ลบได้เฉพาะของตัวเอง (เช็คชื่อด้วย)
        $stmt = $conn->prepare("DELETE FROM tickets WHERE id = ? AND reporter_name = ?");
        $stmt->bind_param("is", $id, $current_user);
    }

    if ($stmt->execute()) {
        echo "<script>alert('ยกเลิกรายการแจ้งซ่อมเรียบร้อย'); window.location.href='index.php';</script>";
    } else {
        echo "<script>alert('ไม่สามารถลบรายการนี้ได้');</script>";
    }
}

// 3. ดึงข้อมูล (User เห็นแค่ของตัวเอง / Admin เห็นหมด)
if ($_SESSION['role'] == 'admin') {
    $sql = "SELECT * FROM tickets ORDER BY FIELD(status, 'Pending', 'In Progress', 'Resolved'), created_at DESC";
    $result = $conn->query($sql);
} else {
    // ดึงเฉพาะที่ reporter_name ตรงกับชื่อคนล็อกอิน
    $sql = "SELECT * FROM tickets WHERE reporter_name = '$current_user' ORDER BY created_at DESC";
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการแจ้งซ่อมของฉัน</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; color: #1e293b; }
        
        /* Navbar */
        .navbar-custom { background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.05); padding: 1rem 0; }
        
        /* Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.2);
        }

        /* Table Card */
        .table-card { background: white; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #f1f5f9; overflow: hidden; }
        
        .table-custom th { background: #f8fafc; color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 0.8rem; padding: 16px 20px; }
        .table-custom td { padding: 16px 20px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        
        /* Status Badges */
        .status-pill { padding: 6px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
        .sp-pending { background: #fff7ed; color: #c2410c; }
        .sp-progress { background: #eff6ff; color: #1d4ed8; }
        .sp-resolved { background: #f0fdf4; color: #15803d; }

        .btn-create-white {
            background: white; color: #4f46e5; border: none; padding: 10px 24px; border-radius: 8px; font-weight: 600; text-decoration: none; transition: .2s;
        }
        .btn-create-white:hover { background: #f1f5f9; transform: translateY(-2px); }
    </style>
</head>
<body>

    <nav class="navbar-custom">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2 fw-bold text-primary fs-5">
                <i class="fas fa-cube"></i> IT Support
            </div>
            <div class="d-flex align-items-center gap-3">
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                    <a href="admin_dashboard.php" class="btn btn-dark btn-sm rounded-pill px-3">Admin Panel</a>
                <?php endif; ?>
                <span class="text-secondary small"><?php echo $_SESSION['fullname']; ?></span>
                <a href="logout.php" class="text-danger"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        
        <div class="welcome-banner">
            <div>
                <h3 class="mb-1 fw-bold">รายการแจ้งซ่อมของคุณ</h3>
                <p class="mb-0 opacity-75 small">ติดตามสถานะ หรือแจ้งปัญหาใหม่ได้ที่นี่</p>
            </div>
            <a href="create_ticket.php" class="btn-create-white">
                <i class="fas fa-plus-circle me-1"></i> แจ้งซ่อมใหม่
            </a>
        </div>
<div class="d-flex align-items-center gap-3">
    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
        <a href="admin_dashboard.php" class="btn btn-dark btn-sm rounded-pill px-3">Admin Panel</a>
    <?php endif; ?>

    <?php 
        // เตรียมชื่อที่จะแสดง
        $show_name = !empty($_SESSION['fullname']) ? $_SESSION['fullname'] : $_SESSION['username'];
    ?>
    
    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center fw-bold text-secondary" style="width:35px; height:35px;">
        <?php echo strtoupper(mb_substr($show_name, 0, 1, 'UTF-8')); ?>
    </div>
    <span class="text-secondary small fw-bold">
        <?php echo htmlspecialchars($show_name); ?>
    </span>
    
    <a href="logout.php" class="text-danger" title="ออกจากระบบ"><i class="fas fa-sign-out-alt"></i></a>
</div>
        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>อุปกรณ์</th>
                            <th width="40%">รายละเอียด</th>
                            <th>วันที่แจ้ง</th>
                            <th>สถานะ</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold text-primary">#<?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['device_name']); ?></td>
                                <td class="text-secondary"><?php echo htmlspecialchars($row['description']); ?></td>
                                <td class="small text-muted"><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <?php 
                                        $s = $row['status'];
                                        $cls = 'sp-pending'; $icon = 'fa-clock';
                                        if($s=='In Progress'){ $cls='sp-progress'; $icon='fa-spinner fa-spin'; }
                                        if($s=='Resolved'){ $cls='sp-resolved'; $icon='fa-check-circle'; }
                                    ?>
                                    <span class="status-pill <?php echo $cls; ?>">
                                        <i class="fas <?php echo $icon; ?>"></i> <?php echo $s; ?>
                                    </span>
                                </td>
                                
                                <td class="text-center">
                                    <a href="index.php?delete_id=<?php echo $row['id']; ?>" 
                                       class="btn btn-outline-danger btn-sm border-0" 
                                       onclick="return confirm('ต้องการยกเลิกการแจ้งซ่อมนี้ใช่หรือไม่?');" 
                                       title="ยกเลิก/ลบ">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <p class="mb-0">ยังไม่มีประวัติการแจ้งซ่อม</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>