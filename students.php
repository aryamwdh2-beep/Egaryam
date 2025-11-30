<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../index.php');
    exit();
}

include '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// جلب طلاب المعلم (الطلاب المسجلين في مواده)
$query = "SELECT DISTINCT u.id, u.full_name, u.email, 
                 c.course_name, c.course_code
          FROM users u
          JOIN enrollments e ON u.id = e.student_id
          JOIN courses c ON e.course_id = c.id
          WHERE c.teacher_id = ?
          ORDER BY u.full_name";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلابي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            background-color: #27ae60;
            color: white;
            height: 100vh;
            position: fixed;
            right: 0;
            top: 0;
            width: 250px;
            padding-top: 20px;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            display: block;
            border-radius: 5px;
            margin: 5px 10px;
            transition: all 0.3s;
        }
        .sidebar a:hover {
            background-color: #219653;
            transform: translateX(-5px);
        }
        .sidebar a.active {
            background-color: #2ecc71;
        }
        .main-content {
            margin-right: 250px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <!-- الشريط الجانبي -->
    <div class="sidebar">
        <div class="text-center mb-4">
            <i class="fas fa-chalkboard-teacher fa-2x mb-2"></i>
            <h5>لوحة المعلم</h5>
            <small class="text-light"><?php echo $_SESSION['full_name']; ?></small>
        </div>
        
        <nav class="nav flex-column">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i> الرئيسية
            </a>
            <a href="students.php" class="active">
                <i class="fas fa-users"></i> طلابي
            </a>
            <a href="grades.php">
                <i class="fas fa-graduation-cap"></i> إدارة الدرجات
            </a>
            <a href="../logout.php">
                <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
            </a>
        </nav>
    </div>

    <!-- المحتوى الرئيسي -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">
                <i class="fas fa-users"></i> طلابي
            </h1>
        </div>

        <!-- جدول الطلاب -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list"></i> قائمة الطلاب في موادك
                </h5>
            </div>
            <div class="card-body">
                <?php if(count($students) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>اسم الطالب</th>
                                <th>البريد الإلكتروني</th>
                                <th>المادة</th>
                                <th>رمز المادة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($students as $student): ?>
                            <tr>
                                <td><?php echo $student['id']; ?></td>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['course_name']); ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $student['course_code']; ?></span>
                                </td>
                                <td>
                                    <a href="grades.php?student_id=<?php echo $student['id']; ?>&course_code=<?php echo $student['course_code']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-graduation-cap"></i> إدارة الدرجات
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-warning text-center">
                    <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                    <h5>لا يوجد طلاب مسجلين في موادك حالياً</h5>
                    <p class="mb-0">سيظهر الطلاب هنا عند تسجيلهم في المواد التي تدرسها</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>