<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header('Location: ../index.php');
    exit();
}

include '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// إضافة مادة جديدة
if($_POST && isset($_POST['add_course'])){
    $course_code = $_POST['course_code'];
    $course_name = $_POST['course_name'];
    $teacher_id = $_POST['teacher_id'];
    $credits = $_POST['credits'];
    
    $query = "INSERT INTO courses (course_code, course_name, teacher_id, credits) 
              VALUES (?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([$course_code, $course_name, $teacher_id, $credits])){
        $_SESSION['success'] = "تم إضافة المادة بنجاح";
    } else {
        $_SESSION['error'] = "خطأ في إضافة المادة";
    }
    header('Location: courses.php');
    exit();
}

// تحديث مادة
if($_POST && isset($_POST['update_course'])){
    $course_id = $_POST['course_id'];
    $course_code = $_POST['course_code'];
    $course_name = $_POST['course_name'];
    $teacher_id = $_POST['teacher_id'];
    $credits = $_POST['credits'];
    
    $query = "UPDATE courses SET course_code = ?, course_name = ?, teacher_id = ?, credits = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([$course_code, $course_name, $teacher_id, $credits, $course_id])){
        $_SESSION['success'] = "تم تحديث المادة بنجاح";
    } else {
        $_SESSION['error'] = "خطأ في تحديث المادة";
    }
    header('Location: courses.php');
    exit();
}

// حذف مادة
if(isset($_GET['delete_id'])){
    $course_id = $_GET['delete_id'];
    
    $query = "DELETE FROM courses WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([$course_id])){
        $_SESSION['success'] = "تم حذف المادة بنجاح";
    } else {
        $_SESSION['error'] = "خطأ في حذف المادة";
    }
    header('Location: courses.php');
    exit();
}

// جلب جميع المواد مع أسماء المعلمين
$query = "SELECT c.*, u.full_name as teacher_name 
          FROM courses c 
          LEFT JOIN users u ON c.teacher_id = u.id 
          ORDER BY c.id DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب المعلمين
$teachers_query = "SELECT id, full_name FROM users WHERE role = 'teacher'";
$teachers_stmt = $db->prepare($teachers_query);
$teachers_stmt->execute();
$teachers = $teachers_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المواد</title>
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
            <a href="courses.php" class="active">
                <i class="fas fa-book"></i> إدارة المواد
            </a>
            <a href="enrollments.php">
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
                <i class="fas fa-book"></i> إدارة المواد الدراسية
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

        <!-- نموذج إضافة مادة -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-plus-circle"></i> إضافة مادة جديدة
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="course_code" class="form-label">رمز المادة</label>
                            <input type="text" class="form-control" id="course_code" name="course_code" required>
                        </div>
                        <div class="col-md-3">
                            <label for="course_name" class="form-label">اسم المادة</label>
                            <input type="text" class="form-control" id="course_name" name="course_name" required>
                        </div>
                        <div class="col-md-3">
                            <label for="teacher_id" class="form-label">المعلم</label>
                            <select class="form-select" id="teacher_id" name="teacher_id" required>
                                <option value="">اختر المعلم</option>
                                <?php foreach($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>">
                                    <?php echo htmlspecialchars($teacher['full_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="credits" class="form-label">عدد الساعات</label>
                            <input type="number" class="form-control" id="credits" name="credits" value="3" min="1" max="5" required>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <button type="submit" name="add_course" class="btn btn-primary">
                                <i class="fas fa-save"></i> حفظ المادة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول المواد -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list"></i> قائمة المواد الدراسية
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>رمز المادة</th>
                                <th>اسم المادة</th>
                                <th>المعلم</th>
                                <th>الساعات</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($courses as $course): ?>
                            <tr>
                                <td><?php echo $course['id']; ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($course['course_code']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td>
                                    <?php if($course['teacher_name']): ?>
                                        <?php echo htmlspecialchars($course['teacher_name']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">غير محدد</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $course['credits']; ?> ساعات</span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-warning" 
                                                onclick="editCourse(<?php echo $course['id']; ?>, '<?php echo $course['course_code']; ?>', '<?php echo $course['course_name']; ?>', '<?php echo $course['teacher_id']; ?>', '<?php echo $course['credits']; ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="courses.php?delete_id=<?php echo $course['id']; ?>" 
                                           class="btn btn-danger"
                                           onclick="return confirm('هل أنت متأكد من حذف هذه المادة؟')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- نموذج التعديل -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل المادة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="course_id" id="edit_course_id">
                        <div class="mb-3">
                            <label for="edit_course_code" class="form-label">رمز المادة</label>
                            <input type="text" class="form-control" id="edit_course_code" name="course_code" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_course_name" class="form-label">اسم المادة</label>
                            <input type="text" class="form-control" id="edit_course_name" name="course_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_teacher_id" class="form-label">المعلم</label>
                            <select class="form-select" id="edit_teacher_id" name="teacher_id" required>
                                <option value="">اختر المعلم</option>
                                <?php foreach($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>">
                                    <?php echo htmlspecialchars($teacher['full_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_credits" class="form-label">عدد الساعات</label>
                            <input type="number" class="form-control" id="edit_credits" name="credits" min="1" max="5" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" name="update_course" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function editCourse(id, courseCode, courseName, teacherId, credits) {
        document.getElementById('edit_course_id').value = id;
        document.getElementById('edit_course_code').value = courseCode;
        document.getElementById('edit_course_name').value = courseName;
        document.getElementById('edit_teacher_id').value = teacherId;
        document.getElementById('edit_credits').value = credits;
        
        var modal = new bootstrap.Modal(document.getElementById('editModal'));
        modal.show();
    }
    </script>
</body>
</html>