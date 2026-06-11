<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

ensure_academic_schema($pdo);
$currentSemester = current_semester($pdo);
$semesterOptions = semesters_for_user($pdo);

// 处理 AJAX 请求
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? null;
    $userId = current_user_id();

    if ($action === 'add') {
        $courseName = trim($_POST['course_name'] ?? '');
        if ($courseName === '') {
            echo json_encode(['success' => false, 'error' => 'Course name required']);
            exit;
        }
        $semesterId = (int) ($_POST['semester_id'] ?? ($currentSemester['semester_id'] ?? 0));
        $stmt = $pdo->prepare('INSERT INTO courses (user_id, semester_id, course_name, lecturer_name, semester) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $semesterId ?: null, $courseName, trim($_POST['lecturer_name'] ?? ''), '']);
        echo json_encode(['success' => true, 'message' => 'Course added']);
        exit;
    }
    
    if ($action === 'update') {
        $courseId = (int) $_POST['course_id'];
        $courseName = trim($_POST['course_name'] ?? '');
        $semesterId = (int) ($_POST['semester_id'] ?? ($currentSemester['semester_id'] ?? 0));
        $stmt = $pdo->prepare('UPDATE courses SET semester_id = ?, course_name = ?, lecturer_name = ?, semester = ? WHERE course_id = ? AND user_id = ?');
        $stmt->execute([$semesterId ?: null, $courseName, trim($_POST['lecturer_name'] ?? ''), '', $courseId, $userId]);
        echo json_encode(['success' => true, 'message' => 'Course updated']);
        exit;
    }
    
    if ($action === 'delete') {
        $courseId = (int) $_POST['course_id'];
        $stmt = $pdo->prepare('DELETE FROM courses WHERE course_id = ? AND user_id = ?');
        $stmt->execute([$courseId, $userId]);
        echo json_encode(['success' => true, 'message' => 'Course deleted']);
        exit;
    }
}

$courses = fetch_courses($pdo);
require_once __DIR__ . '/../app/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <h1 class="page-title mb-1">Course Management</h1>
        <p class="page-subtitle">Manage courses for <?= e($currentSemester['name'] ?? 'the selected semester') ?></p>
    </div>
    <button class="btn auth-btn auth-btn-primary" id="addCourseBtn">
        <i class="bi bi-plus-lg me-2"></i> Add Course
    </button>
</div>

<!-- 课程网格 -->
<?php if ($courses): ?>
    <div class="row g-3">
        <?php foreach ($courses as $course): ?>
            <div class="col-md-6 col-lg-4">
                <div class="stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div style="flex: 1;">
                                <h3 class="h5 mb-1"><?= e($course['course_name']) ?></h3>
                                <?php if ($course['lecturer_name']): ?>
                                    <p class="mb-1 small text-muted">
                                        <i class="bi bi-person"></i> <?= e($course['lecturer_name']) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($course['semester_name'])): ?>
                                    <p class="mb-2 small text-muted">
                                        <i class="bi bi-calendar-range"></i> <?= e($course['semester_name']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <span class="badge bg-primary">ID: <?= e((string) $course['course_id']) ?></span>
                        </div>
                        <div class="d-grid gap-2 grid-auto-fit">
                            <button class="btn btn-sm btn-outline-primary editCourseBtn" data-id="<?= e((string) $course['course_id']) ?>" data-name="<?= e($course['course_name']) ?>" data-lecturer="<?= e($course['lecturer_name']) ?>" data-semester-id="<?= e((string) ($course['semester_id'] ?? '')) ?>">
                                <i class="bi bi-pencil me-1"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-outline-danger deleteCourseBtn" data-id="<?= e((string) $course['course_id']) ?>" data-name="<?= e($course['course_name']) ?>">
                                <i class="bi bi-trash me-1"></i> Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="stat-card">
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-book"></i></div>
            <div class="empty-state-title">No Courses Yet</div>
            <p style="font-size: 0.875rem; margin-bottom: 1rem;">Get started by adding your first course</p>
            <button class="btn auth-btn auth-btn-primary" id="addCourseBtn2">
                <i class="bi bi-plus-lg me-2"></i> Add Your First Course
            </button>
        </div>
    </div>
<?php endif; ?>

<!-- Modal 表单 -->
<div class="modal" id="courseModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title" id="courseModalTitle">
                <i class="bi bi-plus-circle text-primary"></i> Add New Course
            </h2>
            <button type="button" class="modal-close-btn" data-bs-dismiss="modal">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form id="courseForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="course_id" value="">
                
                <div class="mb-3">
                    <label class="auth-form-label">Course Name <span class="text-danger">*</span></label>
                    <input 
                        class="form-control auth-form-control" 
                        name="course_name" 
                        placeholder="e.g., Data Structures"
                        required
                    >
                </div>
                <div class="mb-3">
                    <label class="auth-form-label">Lecturer Name</label>
                    <input 
                        class="form-control auth-form-control" 
                        name="lecturer_name" 
                        placeholder="e.g., Dr. John Smith"
                    >
                </div>
                <div class="mb-3">
                    <label class="auth-form-label">Semester</label>
                    <select class="form-select auth-form-control" name="semester_id" required>
                        <?php foreach ($semesterOptions as $semester): ?>
                            <option value="<?= e((string) $semester['semester_id']) ?>" <?= (int) ($currentSemester['semester_id'] ?? 0) === (int) $semester['semester_id'] ? 'selected' : '' ?>>
                                <?= e($semester['name']) ?> (<?= e($semester['start_date']) ?> to <?= e($semester['end_date']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-lg me-1"></i> Cancel
                </button>
                <button type="submit" class="btn auth-btn auth-btn-primary">
                    <i class="bi bi-check-lg me-1"></i> Save Course
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.grid-auto-fit {
    display: grid;
    grid-template-columns: 1fr 1fr;
}

@media (max-width: 576px) {
    .grid-auto-fit {
        grid-template-columns: 1fr;
    }
}
</style>

<script src="assets/js/modal-form.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new ModalForm('courseModal', 'courseForm');
    const form = document.getElementById('courseForm');
    const addCourseBtn = document.getElementById('addCourseBtn');
    const addCourseBtn2 = document.getElementById('addCourseBtn2');

    // 打开新增课程 Modal
    [addCourseBtn, addCourseBtn2].forEach(btn => {
        if (btn) btn.addEventListener('click', () => {
            document.querySelector('#courseModalTitle i').className = 'bi bi-plus-circle text-primary';
            document.querySelector('#courseModalTitle').innerHTML = '<i class="bi bi-plus-circle text-primary"></i> Add New Course';
            form.elements['action'].value = 'add';
            form.elements['course_id'].value = '';
            form.reset();
            form.elements['semester_id'].value = '<?= e((string) ($currentSemester['semester_id'] ?? '')) ?>';
            modal.open();
        });
    });

    // 编辑课程
    document.querySelectorAll('.editCourseBtn').forEach(btn => {
        btn.addEventListener('click', function() {
            const courseId = this.dataset.id;
            document.querySelector('#courseModalTitle i').className = 'bi bi-pencil text-primary';
            document.querySelector('#courseModalTitle').innerHTML = '<i class="bi bi-pencil text-primary"></i> Edit Course';
            form.elements['action'].value = 'update';
            form.elements['course_id'].value = courseId;
            form.elements['course_name'].value = this.dataset.name;
            form.elements['lecturer_name'].value = this.dataset.lecturer;
            form.elements['semester_id'].value = this.dataset.semesterId || '<?= e((string) ($currentSemester['semester_id'] ?? '')) ?>';
            modal.open();
        });
    });

    // 删除课程
    document.querySelectorAll('.deleteCourseBtn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (confirm(`Delete "${this.dataset.name}"?`)) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('course_id', this.dataset.id);
                
                fetch('courses.php', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: formData
                }).then(r => r.json()).then(data => {
                    if (data.success) {
                        showAlert('Course deleted successfully');
                        setTimeout(() => location.reload(), 1000);
                    }
                });
            }
        });
    });

    // 提交表单
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        const response = await fetch('courses.php', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: formData
        });
        
        const data = await response.json();
        if (data.success) {
            showAlert(data.message);
            modal.close();
            setTimeout(() => location.reload(), 1000);
        } else {
            showAlert(data.error, 'danger');
        }
    });
});
</script>

<?php require_once __DIR__ . '/../app/footer.php'; ?>
