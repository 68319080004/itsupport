<?php
session_start();
require_once 'connect.php';

$error_msg = '';
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $fullname = trim($_POST['fullname']);

    // 1. ตรวจสอบข้อมูลเบื้องต้น
    if (empty($username) || empty($password) || empty($fullname)) {
        $error_msg = "กรุณากรอกข้อมูลให้ครบถ้วน";
    } elseif ($password !== $confirm_password) {
        $error_msg = "รหัสผ่านยืนยันไม่ตรงกัน";
    } else {
        // 2. เช็คว่า Username ซ้ำไหม?
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error_msg = "ชื่อผู้ใช้งานนี้ (Username) มีคนใช้แล้ว กรุณาเปลี่ยนใหม่";
        } else {
            // 3. ผ่านทุกอย่าง -> บันทึกข้อมูล
            // เข้ารหัสรหัสผ่าน
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user'; // สมัครเองให้เป็น User เสมอ (Admin ต้องแก้ใน DB หรือ Dashboard เอา)

            $insert_stmt = $conn->prepare("INSERT INTO users (username, password, fullname, role) VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("ssss", $username, $password_hash, $fullname, $role);

            if ($insert_stmt->execute()) {
                // สมัครเสร็จแล้ว
                echo "<script>
                        alert('สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ');
                        window.location.href='login.php';
                      </script>";
                exit;
            } else {
                $error_msg = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ลงทะเบียนสมาชิกใหม่</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Prompt', sans-serif;
        }
        .register-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .card-header-custom {
            background-color: #4a90e2;
            color: white;
            padding: 25px 20px;
            text-align: center;
        }
        .btn-custom {
            background-color: #4a90e2;
            border: none;
            padding: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        .btn-custom:hover {
            background-color: #357abd;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 144, 226, 0.3);
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card register-card">
                    <div class="card-header-custom">
                        <i class="fas fa-user-plus fa-3x mb-2"></i>
                        <h4 class="mb-0 fw-bold">สมัครสมาชิกใหม่</h4>
                        <small>เข้าร่วมใช้งานระบบแจ้งซ่อม IT Support</small>
                    </div>
                    <div class="card-body p-4 p-md-5 bg-white">
                        
                        <?php if(!empty($error_msg)): ?>
                            <div class="alert alert-danger d-flex align-items-center" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <div><?php echo $error_msg; ?></div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" name="fullname" placeholder="ชื่อ-นามสกุล" required>
                                <label><i class="fas fa-id-card me-1"></i> ชื่อ-นามสกุล (Fullname)</label>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" name="username" placeholder="Username" required>
                                <label><i class="fas fa-user me-1"></i> ชื่อผู้ใช้งาน (Username)</label>
                            </div>
                            
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" name="password" placeholder="Password" required>
                                <label><i class="fas fa-lock me-1"></i> รหัสผ่าน</label>
                            </div>

                            <div class="form-floating mb-4">
                                <input type="password" class="form-control" name="confirm_password" placeholder="Confirm Password" required>
                                <label><i class="fas fa-key me-1"></i> ยืนยันรหัสผ่าน</label>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-custom text-white fw-bold rounded-pill">
                                    ลงทะเบียน (Register)
                                </button>
                                <a href="login.php" class="btn btn-light text-muted rounded-pill">
                                    กลับไปหน้าเข้าสู่ระบบ
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>