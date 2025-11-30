<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header('Location: ../index.php');
    exit();
}

include '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// إضافة تسجيل جديد
if($_POST && isset($_POST['add_enrollment'])){
    $student_id = $_POST['student_id'];
    $course_id = $_POST['course_id'];
    $semester = $_POST['semester'];
    $enrollment_date = date('Y-m-d');
    
    $query = "INSERT INTO enrollments (student_id, course_id, semester, enrollment_date) 
              VALUES (?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([$student_id, $course_id, $semester, $enrollment_date])){
        $_SESSION['success'] = "تم تسجيل الطالب في المادة بنجاح";
    } else {
        $_SESSION['error'] = "خطأ في التسجيل - قد يكون الطالب مسجل مسبقاً في هذه المادة";
    }
    header('Location: enrollments.php');
    exit();
}

// حذف تسجيل
if(isset($_GET['delete_id'])){
    $enrollment_id = $_GET['delete_id'];
    
    $query = "DELETE FROM enrollments WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([$enrollment_id])){
        $_SESSION['success'] = "تم حذف التسجيل بنجاح";
    } else {
        $_SESSION['error'] = "خطأ في حذف التسجيل";
    }
    header('Location: enrollments.php');
    exit();
}

// جلب جميع التسجيلات مع التفاصيل
$query = "SELECT e.*, 
                 u.full_name as student_name,
                 c.course_name,
                 c.course_code,
                 t.full_name as teacher_name
          FROM enrollments e
          JOIN users u ON e.student_id = u.id
          JOIN courses c ON e.course_id = c.id
          LEFT JOIN users t ON c.teacher_id = t.id
          ORDER BY e.id DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الطلاب
$students_query = "SELECT id, full_name FROM users WHERE role = 'student'";
$students_stmt = $db->prepare($students_query);
$students_stmt->execute();
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب المواد
$courses_query = "SELECT id, course_code, course_name FROM courses";
$courses_stmt = $db->prepare($courses_query);
$courses_stmt->execute();
$courses = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة التسجيلات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            background-color: #2c3e50;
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
            background-color: #34495e;
            transform: translateX(-5px);
        }
        .sidebar a.active {
            background-color: #3498db;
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
            <i class="fas fa-user-shield fa-2x mb-2"></i>
            <h5>لوحة المدير</h5>
            <small class="text-muted"><?php echo $_SESSION['full_name']; ?></small>
        </div>
        
        <nav class="nav flex-column">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i> الرئيسية
            </a>
            <a href="users.php">
                <i class="fas fa-users"></i> إدارة المستخدمين
            </a>
            <a href="courses.php">
                <i class="fas fa-book"></i> إدارة المواد
            </a>
            <a href="enrollments.php" class="active">
                <i class="fas fa-clipboard-list"></i> التسجيلات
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
                <i class="fas fa-clipboard-list"></i> إدارة تسجيلات الطلاب
            </h1>
        </div>

        <?php
        if(isset($_SESSION['success'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> '.$_SESSION['success'].'
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
            unset($_SESSION['success']);
        }
        if(isset($_SESSION['error'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> '.$_SESSION['error'].'
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
            unset($_SESSION['error']);
        }
        ?>

        <!-- نموذج إضافة تسجيل -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-user-plus"></i> تسجيل طالب في مادة
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-4">
                            <label for="student_id" class="form-label">الطالب</label>
                            <select class="form-select" id="student_id" name="student_id" required>
                                <option value="">اختر الطالب</option>
                                <?php foreach($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['full_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="course_id" class="form-label">المادة</label>
                            <select class="form-select" id="course_id" name="course_id" required>
                                <option value="">اختر المادة</option>
                                <?php foreach($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="semester" class="form-label">الفصل الدراسي</label>
                            <select class="form-select" id="semester" name="semester" required>
                                <option value="ربيع 2024">ربيع 2024</option>
                                <option value="خريف 2024">خريف 2024</option>
                                <option value="ربيع 2025">ربيع 2025</option>
                                <option value="خريف 2025">خريف 2025</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <button type="submit" name="add_enrollment" class="btn btn-primary">
                                <i class="fas fa-save"></i> حفظ التسجيل
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول التسجيلات -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list"></i> قائمة تسجيلات الطلاب
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>الطالب</th>
                                <th>المادة</th>
                                <th>المعلم</th>
                                <th>الفصل الدراسي</th>
                                <th>تاريخ التسجيل</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($enrollments as $enrollment): ?>
                            <tr>
                                <td><?php echo $enrollment['id']; ?></td>
                                <td><?php echo htmlspecialchars($enrollment['student_name']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($enrollment['course_code']); ?></strong>
                                    <br><small><?php echo htmlspecialchars($enrollment['course_name']); ?></small>
                                </td>
                                <td>
                                    <?php echo $enrollment['teacher_name'] ? htmlspecialchars($enrollment['teacher_name']) : '<span class="text-muted">غير محدد</span>'; ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $enrollment['semester']; ?></span>
                                </td>
                                <td><?php echo $enrollment['enrollment_date']; ?></td>
                                <td>
                                    <a href="enrollments.php?delete_id=<?php echo $enrollment['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('هل أنت متأكد من حذف هذا التسجيل؟')">
                                        <i class="fas fa-trash"></i> حذف
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>