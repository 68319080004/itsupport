<?php
session_start(); // 1. เริ่มต้น Session เพื่อเข้าถึงข้อมูลเดิม

// 2. ล้างค่าตัวแปร Session ทั้งหมด (เช่น user_id, fullname)
session_unset(); 

// 3. ทำลาย Session ทิ้ง (เป็นการ Logout โดยสมบูรณ์)
session_destroy();

// 4. ส่งผู้ใช้กลับไปที่หน้า Login
header("Location: login.php");
exit();
?>