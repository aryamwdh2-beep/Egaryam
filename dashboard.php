<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../index.php');
    exit();
}

include '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// جلب عدد الطلاب في مواد المعلم
$students_count_query = "SELECT COUNT(DISTINCT e.student_id) as count 
                         FROM enrollments e 
                         JOIN courses c ON e.course_id = c.id 
                         WHERE c.teacher_id = ?";
$students_stmt = $db->prepare($students_count_query);
$students_stmt->execute([$_SESSION['user_id']]);
$students_count_result = $students_stmt->fetch(PDO::FETCH_ASSOC);
$students_count = $students_count_result ? $students_count_result['count'] : 0;

// جلب عدد المواد التي يدرسها المعلم
$courses_count_query = "SELECT COUNT(*) as count FROM courses WHERE teacher_id = ?";
$courses_stmt = $db->prepare($courses_count_query);
$courses_stmt->execute([$_SESSION['user_id']]);
$courses_count_result = $courses_stmt->fetch(PDO::FETCH_ASSOC);
$courses_count = $courses_count_result ? $courses_count_result['count'] : 0;

// جلب عدد الدرجات التي أضافها المعلم
$grades_count_query = "SELECT COUNT(*) as count 
                       FROM grades g
                       JOIN enrollments e ON g.enrollment_id = e.id
                       JOIN courses c ON e.course_id = c.id
                       WHERE c.teacher_id = ?";
$grades_stmt = $db->prepare($grades_count_query);
$grades_stmt->execute([$_SESSION['user_id']]);
$grades_count_result = $grades_stmt->fetch(PDO::FETCH_ASSOC);
$grades_count = $grades_count_result ? $grades_count_result['count'] : 0;

// جلب مواد المعلم
$teacher_courses_query = "SELECT * FROM courses WHERE teacher_id = ?";
$teacher_courses_stmt = $db->prepare($teacher_courses_query);
$teacher_courses_stmt->execute([$_SESSION['user_id']]);
$teacher_courses = $teacher_courses_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المعلم</title>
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
        .stat-card {
            border-radius: 10px;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .course-card {
            transition: all 0.3s;
            border-left: 4px solid #27ae60;
        }
        .course-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
            <a href="dashboard.php" class="active">
                <i class="fas fa-tachometer-alt"></i> الرئيسية
            </a>
            <a href="students.php">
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
                <i class="fas fa-tachometer-alt"></i> لوحة تحكم المعلم
            </h1>
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle"></i> مرحباً <?php echo $_SESSION['full_name']; ?>
            </div>
        </div>

        <!-- البطاقات الإحصائية -->
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card stat-card text-white bg-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title">المواد التي أدرسها</h5>
                                <h2 class="card-text"><?php echo $courses_count; ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-book fa-3x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card stat-card text-white bg-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title">عدد طلابي</h5>
                                <h2 class="card-text"><?php echo $students_count; ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-user-graduate fa-3x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card stat-card text-white bg-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title">الدرجات المضافة</h5>
                                <h2 class="card-text"><?php echo $grades_count; ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-graduation-cap fa-3x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- المواد التي يدرسها المعلم -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-book"></i> المواد التي أدرسها
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($teacher_courses) > 0): ?>
                        <div class="row">
                            <?php foreach($teacher_courses as $course): 
                                // جلب عدد الطلاب في كل مادة
                                $course_students_query = "SELECT COUNT(DISTINCT student_id) as student_count 
                                                         FROM enrollments 
                                                         WHERE course_id = ?";
                                $course_students_stmt = $db->prepare($course_students_query);
                                $course_students_stmt->execute([$course['id']]);
                                $student_count = $course_students_stmt->fetch(PDO::FETCH_ASSOC)['student_count'];
                            ?>
                            <div class="col-md-4 mb-4">
                                <div class="card course-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="card-title text-primary"><?php echo $course['course_code']; ?></h5>
                                                <h6 class="card-subtitle mb-2"><?php echo $course['course_name']; ?></h6>
                                            </div>
                                            <span class="badge bg-info"><?php echo $course['credits']; ?> ساعات</span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <i class="fas fa-user-graduate"></i>
                                            <strong>عدد الطلاب:</strong> 
                                            <span class="badge bg-secondary"><?php echo $student_count; ?></span>
                                        </div>
                                        
                                        <div class="mt-3">
                                            <a href="students.php?course_id=<?php echo $course['id']; ?>" 
                                               class="btn btn-outline-primary btn-sm me-2">
                                                <i class="fas fa-users"></i> عرض الطلاب
                                            </a>
                                            <a href="grades.php?course_id=<?php echo $course['id']; ?>" 
                                               class="btn btn-outline-success btn-sm">
                                                <i class="fas fa-graduation-cap"></i> إدارة الدرجات
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning text-center">
                            <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                            <h5>لا توجد مواد مخصصة لك حالياً</h5>
                            <p class="mb-0">اتصل بمدير النظام لإضافة المواد التي تدرسها</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- إرشادات سريعة -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-lightbulb"></i> إرشادات سريعة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-users text-primary fa-2x me-3"></i>
                                    <div>
                                        <h6>إدارة الطلاب</h6>
                                        <small class="text-muted">عرض الطلاب المسجلين في موادك</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-graduation-cap text-success fa-2x me-3"></i>
                                    <div>
                                        <h6>إضافة الدرجات</h6>
                                        <small class="text-muted">إدارة درجات الطلاب في المواد</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-chart-line text-warning fa-2x me-3"></i>
                                    <div>
                                        <h6>متابعة الأداء</h6>
                                        <small class="text-muted">تتبع تقدم الطلاب الأكاديمي</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>