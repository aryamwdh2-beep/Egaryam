<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header('Location: ../index.php');
    exit();
}

include '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// إضافة درجة جديدة
if($_POST && isset($_POST['add_grade'])){
    $enrollment_id = $_POST['enrollment_id'];
    $assignment_name = $_POST['assignment_name'];
    $grade_value = $_POST['grade_value'];
    $max_grade = $_POST['max_grade'];
    $grade_type = $_POST['grade_type'];
    
    $query = "INSERT INTO grades (enrollment_id, assignment_name, grade_value, max_grade, grade_type) 
              VALUES (?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([$enrollment_id, $assignment_name, $grade_value, $max_grade, $grade_type])){
        $_SESSION['success'] = "تم إضافة الدرجة بنجاح";
    } else {
        $_SESSION['error'] = "خطأ في إضافة الدرجة";
    }
    header('Location: grades.php');
    exit();
}

// جلب طلاب المعلم لإضافة الدرجات
$students_query = "SELECT e.id as enrollment_id, u.full_name, c.course_name, c.course_code
                   FROM enrollments e
                   JOIN users u ON e.student_id = u.id
                   JOIN courses c ON e.course_id = c.id
                   WHERE c.teacher_id = ?
                   ORDER BY u.full_name";
$students_stmt = $db->prepare($students_query);
$students_stmt->execute([$_SESSION['user_id']]);
$teacher_students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الدرجات الحالية
$grades_query = "SELECT g.*, u.full_name, c.course_name, c.course_code
                 FROM grades g
                 JOIN enrollments e ON g.enrollment_id = e.id
                 JOIN users u ON e.student_id = u.id
                 JOIN courses c ON e.course_id = c.id
                 WHERE c.teacher_id = ?
                 ORDER BY g.created_at DESC";
$grades_stmt = $db->prepare($grades_query);
$grades_stmt->execute([$_SESSION['user_id']]);
$grades = $grades_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الدرجات</title>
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
        .grade-percentage {
            font-weight: bold;
        }
        .excellent { color: #28a745; }
        .good { color: #ffc107; }
        .average { color: #fd7e14; }
        .poor { color: #dc3545; }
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
            <a href="students.php">
                <i class="fas fa-users"></i> طلابي
            </a>
            <a href="grades.php" class="active">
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
                <i class="fas fa-graduation-cap"></i> إدارة الدرجات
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

        <!-- نموذج إضافة درجة -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-plus-circle"></i> إضافة درجة جديدة
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="enrollment_id" class="form-label">الطالب والمادة</label>
                            <select class="form-select" id="enrollment_id" name="enrollment_id" required>
                                <option value="">اختر الطالب والمادة</option>
                                <?php foreach($teacher_students as $student): ?>
                                <option value="<?php echo $student['enrollment_id']; ?>">
                                    <?php echo htmlspecialchars($student['full_name'] . ' - ' . $student['course_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="assignment_name" class="form-label">اسم التقييم</label>
                            <input type="text" class="form-control" id="assignment_name" name="assignment_name" required placeholder="مثال: الاختبار النصفي">
                        </div>
                        <div class="col-md-2">
                            <label for="grade_value" class="form-label">الدرجة</label>
                            <input type="number" step="0.01" class="form-control" id="grade_value" name="grade_value" required min="0">
                        </div>
                        <div class="col-md-2">
                            <label for="max_grade" class="form-label">الدرجة الكاملة</label>
                            <input type="number" step="0.01" class="form-control" id="max_grade" name="max_grade" required min="1" value="100">
                        </div>
                        <div class="col-md-2">
                            <label for="grade_type" class="form-label">نوع التقييم</label>
                            <select class="form-select" id="grade_type" name="grade_type" required>
                                <option value="assignment">واجب</option>
                                <option value="exam">اختبار</option>
                                <option value="quiz">اختبار قصير</option>
                                <option value="project">مشروع</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <button type="submit" name="add_grade" class="btn btn-primary">
                                <i class="fas fa-save"></i> حفظ الدرجة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول الدرجات -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list"></i> سجل الدرجات
                </h5>
            </div>
            <div class="card-body">
                <?php if(count($grades) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>الطالب</th>
                                <th>المادة</th>
                                <th>التقييم</th>
                                <th>الدرجة</th>
                                <th>النسبة</th>
                                <th>النوع</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($grades as $grade): 
                                $percentage = ($grade['grade_value'] / $grade['max_grade']) * 100;
                                $percentage_class = '';
                                if($percentage >= 90) $percentage_class = 'excellent';
                                elseif($percentage >= 80) $percentage_class = 'good';
                                elseif($percentage >= 70) $percentage_class = 'average';
                                else $percentage_class = 'poor';
                            ?>
                            <tr>
                                <td><?php echo $grade['id']; ?></td>
                                <td><?php echo htmlspecialchars($grade['full_name']); ?></td>
                                <td>
                                    <strong><?php echo $grade['course_code']; ?></strong>
                                    <br><small><?php echo $grade['course_name']; ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($grade['assignment_name']); ?></td>
                                <td>
                                    <strong><?php echo $grade['grade_value']; ?></strong> / <?php echo $grade['max_grade']; ?>
                                </td>
                                <td>
                                    <span class="grade-percentage <?php echo $percentage_class; ?>">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </span>
                                </td>
                                <td>
                                    <span class="badge 
                                        <?php echo $grade['grade_type'] == 'exam' ? 'bg-danger' : 
                                              ($grade['grade_type'] == 'assignment' ? 'bg-primary' : 
                                              ($grade['grade_type'] == 'quiz' ? 'bg-warning' : 'bg-success')); ?>">
                                        <?php 
                                        $type_names = [
                                            'assignment' => 'واجب',
                                            'exam' => 'اختبار',
                                            'quiz' => 'اختبار قصير',
                                            'project' => 'مشروع'
                                        ];
                                        echo $type_names[$grade['grade_type']];
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($grade['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-3"></i>
                    <h5>لا توجد درجات مسجلة بعد</h5>
                    <p class="mb-0">استخدم النموذج أعلاه لإضافة الدرجات الأولى</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>