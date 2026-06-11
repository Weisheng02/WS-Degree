<?php require_once __DIR__ . '/helpers.php'; ?>
<?php
$semesterOptions = [];
$activeSemester = null;
if (isset($pdo) && is_logged_in()) {
    $semesterOptions = semesters_for_user($pdo);
    $activeSemester = current_semester($pdo);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#003DA5">
    <meta name="description" content="Student Academic Portal - Modern learning management system">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Academic Portal">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 180 180'><rect fill='%23003DA5' width='180' height='180'/><text x='50%' y='50%' font-size='100' font-weight='bold' fill='white' text-anchor='middle' dominant-baseline='central'>AP</text></svg>">
    <title>Student Academic Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php if (is_logged_in()): ?>
<!-- 顶部导航栏 -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid px-3 px-lg-4">
        <!-- 菜单按钮 -->
        <button class="btn btn-link text-white me-2" id="sidebarToggle" style="border: none; padding: 0.5rem; font-size: 1.5rem;">
            <i class="bi bi-list"></i>
        </button>

        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-mortarboard-fill me-2"></i>
            <span>Academic Portal</span>
        </a>

        <div class="ms-auto d-flex gap-2 align-items-center">
            <?php if ($activeSemester): ?>
                <form class="d-none d-md-flex align-items-center gap-2 mb-0" method="post" action="semesters.php">
                    <input type="hidden" name="action" value="switch">
                    <input type="hidden" name="return_to" value="<?= e(basename($_SERVER['PHP_SELF'])) ?>">
                    <select class="form-select form-select-sm" name="semester_id" onchange="this.form.submit()" title="Current semester">
                        <?php foreach ($semesterOptions as $semester): ?>
                            <option value="<?= e((string) $semester['semester_id']) ?>" <?= (int) $activeSemester['semester_id'] === (int) $semester['semester_id'] ? 'selected' : '' ?>>
                                <?= e($semester['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#semesterModal" title="Add semester">
                        <i class="bi bi-calendar-plus"></i>
                    </button>
                </form>
            <?php endif; ?>
            <?php if (APP_PRIVATE_MODE): ?>
                <span class="badge text-bg-light">
                    <i class="bi bi-lock-fill me-1"></i> Private Mode
                </span>
            <?php else: ?>
                <a class="btn btn-outline-light btn-sm" href="profile.php" title="Profile">
                    <i class="bi bi-person-circle"></i>
                    <span class="d-lg-none ms-2">Profile</span>
                </a>
                <a class="btn btn-light btn-sm" href="logout.php">
                    <i class="bi bi-box-arrow-left"></i>
                    <span class="d-lg-none ms-2">Logout</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php if ($activeSemester): ?>
<div class="modal fade" id="semesterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="semesters.php">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="return_to" value="<?= e(basename($_SERVER['PHP_SELF'])) ?>">
                <div class="modal-header">
                    <h2 class="modal-title h5">Add Semester</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Semester Name</label>
                        <input class="form-control" name="name" placeholder="e.g., Semester 2 2026" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label">Start Date</label>
                            <input class="form-control" type="date" name="start_date" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">End Date</label>
                            <input class="form-control" type="date" name="end_date" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Save Semester</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 侧边栏 - Apple 风格 -->
<div class="sidebar" id="sidebar">
    <!-- 首页 -->
    <div class="sidebar-section">
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('dashboard.php') ? 'active' : '' ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- 学术内容 -->
    <div class="sidebar-section">
        <div class="sidebar-section-title">Academic</div>
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('courses.php') ? 'active' : '' ?>" href="courses.php">
                    <i class="bi bi-book"></i>
                    <span>Courses</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('assignments.php') ? 'active' : '' ?>" href="assignments.php">
                    <i class="bi bi-clipboard-check"></i>
                    <span>Assignments</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('learning_records.php') ? 'active' : '' ?>" href="learning_records.php">
                    <i class="bi bi-pencil-square"></i>
                    <span>Learning Records</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- 日程安排 -->
    <div class="sidebar-section">
        <div class="sidebar-section-title">Schedule</div>
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('timetable.php') ? 'active' : '' ?>" href="timetable.php">
                    <i class="bi bi-calendar-event"></i>
                    <span>Timetable</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('calendar.php') ? 'active' : '' ?>" href="calendar.php">
                    <i class="bi bi-calendar-range"></i>
                    <span>Calendar</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- 资源 -->
    <div class="sidebar-section">
        <div class="sidebar-section-title">Resources</div>
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('documents.php') ? 'active' : '' ?>" href="documents.php">
                    <i class="bi bi-file-earmark"></i>
                    <span>Documents</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('announcements.php') ? 'active' : '' ?>" href="announcements.php">
                    <i class="bi bi-megaphone"></i>
                    <span>Announcements</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a class="sidebar-menu-link <?= is_current_page('search.php') ? 'active' : '' ?>" href="search.php">
                    <i class="bi bi-search"></i>
                    <span>Search</span>
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- 侧边栏背景遮罩 -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- 主内容区 -->
<main class="with-sidebar px-3 px-lg-4 py-4" id="mainContent">
<?php show_flash(); ?>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const mainContent = document.getElementById('mainContent');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
            mainContent.classList.toggle('sidebar-open');
        });

        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            mainContent.classList.remove('sidebar-open');
        });
    }

    // 点击菜单项后关闭侧边栏（移动设备）
    const menuLinks = document.querySelectorAll('.sidebar-menu-link');
    menuLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 768) {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
                mainContent.classList.remove('sidebar-open');
            }
        });
    });
});
</script>

<!-- PWA Service Worker 注册 -->
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('assets/js/sw.js')
        .then(registration => {
            console.log('Service Worker 注册成功:', registration);
        })
        .catch(error => {
            console.log('Service Worker 注册失败:', error);
        });
}

// PWA 安装提示
let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    // 可选：显示"安装应用"按钮
});

window.addEventListener('appinstalled', () => {
    console.log('PWA 已安装到设备');
});
</script>
