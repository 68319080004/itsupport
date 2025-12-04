<?php
session_start();
require_once 'connect.php';

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error_msg = "กรุณากรอกข้อมูลให้ครบถ้วน";
    } else {
        $sql = "SELECT id, username, password, fullname, role FROM users WHERE username = ?";
        
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                
                if ($row = mysqli_fetch_assoc($result)) {
                    if (password_verify($password, $row['password'])) {
                        
                        $_SESSION['user_id'] = $row['id'];
                        $_SESSION['fullname'] = $row['fullname'];
                        $_SESSION['username'] = $row['username'];
                        $_SESSION['role'] = $row['role']; 
                        
                        if ($row['role'] == 'admin') {
                            header("Location: admin_dashboard.php");
                        } else {
                            header("Location: index.php");
                        }
                        exit;

                    } else {
                        $error_msg = "รหัสผ่านไม่ถูกต้อง";
                    }
                } else {
                    $error_msg = "ไม่พบชื่อผู้ใช้งานนี้";
                }
            } else {
                $error_msg = "เกิดข้อผิดพลาดในการดึงข้อมูล";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error_msg = "Database error";
        }
    }
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ IT Support</title>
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
        .login-card { border: none; border-radius: 15px; overflow: hidden; width: 100%; max-width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .card-header-custom { background-color: #4a90e2; color: white; padding: 30px 20px; text-align: center; }
        .btn-custom { background-color: #4a90e2; border: none; padding: 12px; font-size: 1.1rem; transition: all 0.3s; }
        .btn-custom:hover { background-color: #357abd; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(74, 144, 226, 0.3); }
        .form-floating > label { color: #6c757d; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card login-card">
                    <div class="card-header-custom">
                        <i class="fas fa-user-circle fa-4x mb-2"></i>
                        <h4 class="mb-0 fw-bold">ยินดีต้อนรับ</h4>
                        <p class="mb-0 small opacity-75">เข้าสู่ระบบ IT Support</p>
                    </div>
                    <div class="card-body p-4 bg-white">
                        
                        <?php if(!empty($error_msg)): ?>
                            <div class="alert alert-danger d-flex align-items-center" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <div><?php echo $error_msg; ?></div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" name="username" placeholder="Username" required>
                                <label><i class="fas fa-user me-1"></i> ชื่อผู้ใช้งาน</label>
                            </div>
                            
                            <div class="form-floating mb-4">
                                <input type="password" class="form-control" name="password" placeholder="Password" required>
                                <label><i class="fas fa-lock me-1"></i> รหัสผ่าน</label>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-custom text-white fw-bold rounded-pill">
                                    เข้าสู่ระบบ
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <div class="card-footer bg-light text-center py-3 border-0">
                        <span class="text-muted small">ยังไม่มีบัญชีใช่ไหม?</span>
                        <a href="register.php" class="text-decoration-none fw-bold ms-1" style="color: #4a90e2;">สมัครสมาชิก</a>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>