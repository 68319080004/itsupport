<?php
session_start();
require_once 'connect.php';

// 1. เช็คสิทธิ์ Admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// 2. Export Excel Logic
if (isset($_GET['export']) && $_GET['export'] == 'true') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=tickets_report.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, array('ID', 'ผู้แจ้ง', 'อุปกรณ์', 'รายละเอียด', 'สถานะ', 'วันที่แจ้ง'));
    $rows = $conn->query("SELECT * FROM tickets ORDER BY id DESC");
    while($row = $rows->fetch_assoc()) {
        fputcsv($output, array($row['id'], $row['reporter_name'], $row['device_name'], $row['description'], $row['status'], $row['created_at']));
    }
    fclose($output);
    exit;
}

// 3. Delete Logic
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM tickets WHERE id = $id");
    // ลบเสร็จ ให้ส่งพารามิเตอร์ tab=management กลับมาด้วย เพื่อให้เปิดแท็บเดิม
    echo "<script>alert('ลบข้อมูลเรียบร้อย'); window.location.href='admin_dashboard.php?tab=management';</script>";
    exit;
}

// 4. SQL for Table (Search & Filter)
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';

$sql = "SELECT * FROM tickets WHERE 1=1 ";
if (!empty($search)) {
    $sql .= " AND (reporter_name LIKE '%$search%' OR device_name LIKE '%$search%' OR description LIKE '%$search%') ";
}
if (!empty($status_filter)) {
    $sql .= " AND status = '$status_filter' ";
}
$sql .= " ORDER BY FIELD(status, 'Pending', 'In Progress', 'Resolved'), created_at DESC";
$result = $conn->query($sql);

// 5. SQL for Stats (Overview Tab)
$total = $conn->query("SELECT COUNT(*) as c FROM tickets")->fetch_assoc()['c'];
$pending = $conn->query("SELECT COUNT(*) as c FROM tickets WHERE status = 'Pending'")->fetch_assoc()['c'];
$progress = $conn->query("SELECT COUNT(*) as c FROM tickets WHERE status = 'In Progress'")->fetch_assoc()['c'];
$resolved = $conn->query("SELECT COUNT(*) as c FROM tickets WHERE status = 'Resolved'")->fetch_assoc()['c'];

// 5.1 SQL for Recent 5 Tickets (Mini Table in Dashboard)
$sql_recent = "SELECT * FROM tickets ORDER BY created_at DESC LIMIT 5";
$result_recent = $conn->query($sql_recent);

// เช็คว่าจะให้เปิดแท็บไหนเป็นค่าเริ่มต้น (ถ้ามีการค้นหา ให้เปิดแท็บจัดการ)
$active_tab = (isset($_GET['search']) || isset($_GET['status']) || (isset($_GET['tab']) && $_GET['tab']=='management')) ? 'management' : 'overview';
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root { --sidebar-width: 260px; --bg-color: #f3f4f6; --primary-color: #4f46e5; }
        body { font-family: 'Prompt', sans-serif; background-color: var(--bg-color); overflow-x: hidden; }
        
        /* Sidebar */
        .sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; top: 0; left: 0; background: #111827; color: #9ca3af; padding-top: 20px; z-index: 1000; }
        .sidebar-brand { padding: 10px 25px 25px; font-size: 1.4rem; font-weight: 700; color: white; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid #1f2937; margin-bottom: 20px; }
        .nav-link { color: #9ca3af; padding: 12px 25px; display: flex; align-items: center; gap: 12px; transition: 0.2s; border-left: 3px solid transparent; text-decoration: none; }
        .nav-link:hover, .nav-link.active { background: #1f2937; color: white; border-left-color: #6366f1; }
        .user-panel { position: absolute; bottom: 0; width: 100%; padding: 20px 25px; border-top: 1px solid #1f2937; background: #0f172a; }
        
        /* Main Content */
        .main-content { margin-left: var(--sidebar-width); padding: 30px; }
        
        /* Stats Cards */
        .card-stat { background: white; border-radius: 12px; padding: 25px; border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between; transition: .3s; }
        .card-stat:hover { transform: translateY(-5px); box-shadow: 0 10px 15px rgba(0,0,0,0.05); }
        .stat-icon { width: 55px; height: 55px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; }
        
        .bg-light-blue { background: #e0e7ff; color: #4338ca; }
        .bg-light-warning { background: #fef3c7; color: #d97706; }
        .bg-light-success { background: #dcfce7; color: #15803d; }
        .bg-light-purple { background: #f3e8ff; color: #7e22ce; }

        /* Custom Tabs */
        .nav-pills .nav-link { 
            border-radius: 10px; padding: 10px 20px; font-weight: 500; color: #64748b; margin-right: 10px; border: 1px solid transparent;
        }
        .nav-pills .nav-link.active { 
            background-color: var(--primary-color); color: white; box-shadow: 0 4px 6px rgba(79, 70, 229, 0.3);
        }
        .nav-pills .nav-link:hover:not(.active) { background-color: #e2e8f0; }

        /* Tables & Cards */
        .content-card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); overflow: hidden; margin-bottom: 30px; border: 1px solid rgba(0,0,0,0.02); }
        .card-head { padding: 20px 30px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        
        .table-custom thead th { background: #f8fafc; color: #64748b; font-weight: 600; font-size: 0.8rem; padding: 15px 20px; border-bottom: 1px solid #e5e7eb; text-transform: uppercase; }
        .table-custom tbody td { padding: 18px 20px; vertical-align: middle; border-bottom: 1px solid #f3f4f6; color: #334155; }
        
        .badge-status { padding: 5px 12px; border-radius: 20px; font-weight: 600; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 5px; }
        .st-pending { background: #fff7ed; color: #c2410c; }
        .st-progress { background: #eff6ff; color: #1d4ed8; }
        .st-resolved { background: #f0fdf4; color: #15803d; }

        .btn-action { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; border: none; transition: 0.2s; text-decoration: none; }
        .btn-edit { background: #f1f5f9; color: #475569; }
        .btn-edit:hover { background: #e2e8f0; color: #0f172a; }
        .btn-del { background: #fef2f2; color: #ef4444; }
        .btn-del:hover { background: #fee2e2; color: #dc2626; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand"><i class="fas fa-shield-alt text-primary"></i> <span>Admin Panel</span></div>
        <nav class="nav flex-column">
            <a href="#" class="nav-link active"><i class="fas fa-columns"></i> Control Center</a>
        </nav>
        <div class="user-panel">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width:35px; height:35px;">
                    <?php echo strtoupper(substr($_SESSION['fullname'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="text-white small">
                    <div class="fw-bold"><?php echo $_SESSION['fullname'] ?? 'Admin'; ?></div>
                    <div class="text-secondary" style="font-size: 0.75rem;">Administrator</div>
                </div>
            </div>
            <a href="logout.php" class="btn btn-outline-danger btn-sm w-100 mt-2"><i class="fas fa-sign-out-alt me-1"></i> Log Out</a>
        </div>
    </div>

    <div class="main-content">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold m-0">ศูนย์ควบคุม (Dashboard)</h3>
            <span class="text-muted small"><i class="far fa-calendar-alt me-1"></i> <?php echo date('d F Y'); ?></span>
        </div>

        <ul class="nav nav-pills mb-4" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo ($active_tab=='overview')?'active':''; ?>" id="pills-overview-tab" data-bs-toggle="pill" data-bs-target="#pills-overview" type="button" role="tab">
                    <i class="fas fa-chart-pie me-2"></i> ภาพรวมระบบ
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo ($active_tab=='management')?'active':''; ?>" id="pills-management-tab" data-bs-toggle="pill" data-bs-target="#pills-management" type="button" role="tab">
                    <i class="fas fa-tasks me-2"></i> จัดการงานซ่อม
                </button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContent">
            
            <div class="tab-pane fade <?php echo ($active_tab=='overview')?'show active':''; ?>" id="pills-overview" role="tabpanel">
                
                <div class="row g-4 mb-4">
                    <div class="col-md-3"><div class="card-stat"><div><div class="text-muted small fw-bold">งานทั้งหมด</div><h2 class="mb-0 fw-bold"><?php echo $total; ?></h2></div><div class="stat-icon bg-light-purple"><i class="fas fa-folder"></i></div></div></div>
                    <div class="col-md-3"><div class="card-stat"><div><div class="text-muted small fw-bold">รอตรวจสอบ</div><h2 class="mb-0 fw-bold text-warning"><?php echo $pending; ?></h2></div><div class="stat-icon bg-light-warning"><i class="fas fa-clock"></i></div></div></div>
                    <div class="col-md-3"><div class="card-stat"><div><div class="text-muted small fw-bold">กำลังซ่อม</div><h2 class="mb-0 fw-bold text-primary"><?php echo $progress; ?></h2></div><div class="stat-icon bg-light-blue"><i class="fas fa-tools"></i></div></div></div>
                    <div class="col-md-3"><div class="card-stat"><div><div class="text-muted small fw-bold">เสร็จสิ้น</div><h2 class="mb-0 fw-bold text-success"><?php echo $resolved; ?></h2></div><div class="stat-icon bg-light-success"><i class="fas fa-check-circle"></i></div></div></div>
                </div>

                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="content-card h-100">
                            <div class="card-head"><h5 class="m-0 fw-bold">สถิติสถานะงาน</h5></div>
                            <div class="p-4 d-flex justify-content-center align-items-center">
                                <div style="width: 250px;"><canvas id="statusChart"></canvas></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="content-card h-100">
                            <div class="card-head"><h5 class="m-0 fw-bold">5 รายการล่าสุด</h5></div>
                            <div class="table-responsive">
                                <table class="table table-custom mb-0">
                                    <thead><tr><th>ผู้แจ้ง</th><th>อุปกรณ์</th><th>สถานะ</th><th>วันที่</th></tr></thead>
                                    <tbody>
                                        <?php while($rec = $result_recent->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($rec['reporter_name']); ?></td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($rec['device_name']); ?></span></td>
                                            <td>
                                                <?php 
                                                    $s=$rec['status']; 
                                                    $cls = ($s=='Pending')?'st-pending':(($s=='In Progress')?'st-progress':'st-resolved');
                                                ?>
                                                <span class="badge-status <?php echo $cls; ?>"><?php echo $s; ?></span>
                                            </td>
                                            <td class="text-muted small"><?php echo date('d/m/Y', strtotime($rec['created_at'])); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade <?php echo ($active_tab=='management')?'show active':''; ?>" id="pills-management" role="tabpanel">
                
                <div class="content-card">
                    <div class="card-head flex-wrap gap-3">
                        <h5 class="m-0 fw-bold">รายการแจ้งซ่อมทั้งหมด</h5>
                        
                        <form method="GET" class="d-flex gap-2 ms-auto flex-wrap">
                            <input type="hidden" name="tab" value="management">
                            
                            <a href="?export=true" class="btn btn-success btn-sm d-flex align-items-center"><i class="fas fa-file-excel me-2"></i> Export CSV</a>
                            
                            <select name="status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                                <option value="">- ทุกสถานะ -</option>
                                <option value="Pending" <?php if($status_filter=='Pending') echo 'selected'; ?>>Pending</option>
                                <option value="In Progress" <?php if($status_filter=='In Progress') echo 'selected'; ?>>In Progress</option>
                                <option value="Resolved" <?php if($status_filter=='Resolved') echo 'selected'; ?>>Resolved</option>
                            </select>
                            
                            <div class="input-group input-group-sm" style="width: 220px;">
                                <input type="text" name="search" class="form-control" placeholder="ค้นหา..." value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                            </div>
                            
                            <?php if(!empty($search) || !empty($status_filter)): ?>
                                <a href="admin_dashboard.php?tab=management" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i></a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>ผู้แจ้ง</th>
                                    <th>อุปกรณ์</th>
                                    <th width="25%">ปัญหา</th>
                                    <th>สถานะ</th>
                                    <th>วันที่</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-bold">#<?php echo $row['id']; ?></td>
                                            <td><?php echo htmlspecialchars($row['reporter_name']); ?></td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['device_name']); ?></span></td>
                                            <td class="text-muted text-truncate" style="max-width: 200px;"><?php echo htmlspecialchars($row['description']); ?></td>
                                            <td>
                                                <?php 
                                                    $s = $row['status'];
                                                    $cls = 'st-pending'; $icon = 'fa-clock';
                                                    if($s == 'In Progress') { $cls = 'st-progress'; $icon = 'fa-spinner fa-spin'; }
                                                    elseif($s == 'Resolved') { $cls = 'st-resolved'; $icon = 'fa-check-circle'; }
                                                ?>
                                                <span class="badge-status <?php echo $cls; ?>"><i class="fas <?php echo $icon; ?>"></i> <?php echo $s; ?></span>
                                            </td>
                                            <td class="text-muted small"><?php echo date('d/m/y', strtotime($row['created_at'])); ?></td>
                                            <td class="text-center">
                                                <a href="edit_ticket.php?id=<?php echo $row['id']; ?>" class="btn-action btn-edit" title="แก้ไข/อัปเดต"><i class="fas fa-pen"></i></a>
                                                <a href="admin_dashboard.php?delete_id=<?php echo $row['id']; ?>" class="btn-action btn-del" onclick="return confirm('ยืนยันลบ?');" title="ลบ"><i class="fas fa-trash"></i></a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center py-5 text-muted">ไม่พบข้อมูล</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart.js Configuration
        const ctx = document.getElementById('statusChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'In Progress', 'Resolved'],
                datasets: [{
                    data: [<?php echo $pending; ?>, <?php echo $progress; ?>, <?php echo $resolved; ?>],
                    backgroundColor: ['#fbbf24', '#3b82f6', '#22c55e'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true } } },
                cutout: '70%'
            }
        });
    </script>
</body>
</html>