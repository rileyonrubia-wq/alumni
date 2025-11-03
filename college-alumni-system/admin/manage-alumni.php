<?php
require_once __DIR__ . '/../config.php';

if (!isAdmin()) {
    setAlert('Access denied. Admin login required.', 'error');
    redirect('/auth/login.php');
}

// Handle actions
if (isset($_GET['approve'])) {
    $alumni_id = intval($_GET['approve']);
    $stmt = $pdo->prepare("UPDATE alumni SET is_approved = TRUE WHERE id = ?");
    if ($stmt->execute([$alumni_id])) {
        setAlert('Alumni approved successfully!', 'success');
    }
    redirect('manage-alumni.php');
}

if (isset($_GET['reject'])) {
    $alumni_id = intval($_GET['reject']);
    $stmt = $pdo->prepare("DELETE FROM alumni WHERE id = ? AND is_approved = FALSE");
    if ($stmt->execute([$alumni_id])) {
        setAlert('Alumni registration rejected and deleted.', 'success');
    }
    redirect('manage-alumni.php');
}

if (isset($_GET['deactivate'])) {
    $alumni_id = intval($_GET['deactivate']);
    $stmt = $pdo->prepare("UPDATE alumni SET is_active = FALSE WHERE id = ?");
    if ($stmt->execute([$alumni_id])) {
        setAlert('Alumni deactivated successfully!', 'success');
    }
    redirect('manage-alumni.php');
}

if (isset($_GET['activate'])) {
    $alumni_id = intval($_GET['activate']);
    $stmt = $pdo->prepare("UPDATE alumni SET is_active = TRUE WHERE id = ?");
    if ($stmt->execute([$alumni_id])) {
        setAlert('Alumni activated successfully!', 'success');
    }
    redirect('manage-alumni.php');
}

// Filter parameters
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$course = $_GET['course'] ?? '';

// Build query
$where_conditions = ["1=1"];
$params = [];

if ($filter === 'pending') {
    $where_conditions[] = "is_approved = FALSE";
} elseif ($filter === 'active') {
    $where_conditions[] = "is_approved = TRUE AND is_active = TRUE";
} elseif ($filter === 'inactive') {
    $where_conditions[] = "is_active = FALSE";
}

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ? OR student_id LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($course)) {
    $where_conditions[] = "course = ?";
    $params[] = $course;
}

$where_sql = implode(" AND ", $where_conditions);

// Get alumni data
$sql = "SELECT * FROM alumni WHERE $where_sql ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alumni_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get courses for filter
$courses = $pdo->query("SELECT DISTINCT course FROM alumni ORDER BY course")->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Manage Alumni';
include 'includes/admin_sidebar.php';
?>

        <div class="page-header">
            <div>
                <h2>Manage Alumni</h2>
                <p>Approve, manage, and view all alumni accounts</p>
            </div>
        </div>

        <?php if (isset($_SESSION['alert'])): ?>
            <div class="alert alert-<?php echo $_SESSION['alert']['type']; ?>">
                <?php echo $_SESSION['alert']['message']; unset($_SESSION['alert']); ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="card">
            <div class="card-header">
                <h3>Filters & Search</h3>
            </div>
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="form-group">
                        <label for="filter">Status Filter</label>
                        <select id="filter" name="filter" class="form-control">
                            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Alumni</option>
                            <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
                            <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, or ID">
                    </div>
                    
                    <div class="form-group">
                        <label for="course">Filter by Course</label>
                        <select id="course" name="course" class="form-control">
                            <option value="">All Courses</option>
                            <?php
                            $course_map_display = [
                                'BSIT' => 'Bachelor of Science in Information Technology',
                                'BSCS' => 'Bachelor of Science in Computer Science',
                                'ACT'  => 'Associate in Computer Technology',
                            ];
                            foreach ($courses as $course_option):
                                $label = $course_map_display[$course_option] ?? $course_option;
                            ?>
                                <option value="<?php echo htmlspecialchars($course_option); ?>" <?php echo $course === $course_option ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn">Apply Filters</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Alumni List -->
        <div class="card">
            <div class="card-header">
                <h3>Alumni List (<?php echo count($alumni_list); ?>)</h3>
            </div>
            
            <?php if ($alumni_list): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Student ID</th>
                                <th>Course</th>
                                <th>Year</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alumni_list as $alumni): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <?php if ($alumni['photo']): ?>
                                                <img src="<?php echo BASE_URL . '/assets/img/profiles/' . $alumni['photo']; ?>" alt="Profile" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;">
                                            <?php else: ?>
                                                <div style="width: 30px; height: 30px; border-radius: 50%; background: var(--light-green); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary-green);">
                                                    <?php echo substr($alumni['name'], 0, 1); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($alumni['name']); ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($alumni['email']); ?></td>
                                    <td><?php echo htmlspecialchars($alumni['student_id']); ?></td>
                                    <td>
                                        <?php
                                        $course_display_map = [
                                            'BSIT' => 'Bachelor of Science in Information Technology',
                                            'BSCS' => 'Bachelor of Science in Computer Science',
                                            'ACT'  => 'Associate in Computer Technology',
                                        ];
                                        $course_val = $alumni['course'] ?? '';
                                        if (isset($course_display_map[$course_val])) {
                                            echo htmlspecialchars($course_display_map[$course_val]);
                                        } else {
                                            echo htmlspecialchars($course_val);
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($alumni['graduation_year']); ?></td>
                                    <td>
                                        <?php if (!$alumni['is_approved']): ?>
                                            <span class="status-badge status-pending">Pending</span>
                                        <?php elseif (!$alumni['is_active']): ?>
                                            <span class="status-badge status-inactive">Inactive</span>
                                        <?php else: ?>
                                            <span class="status-badge status-approved">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($alumni['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if (!$alumni['is_approved']): ?>
                                                <a href="?approve=<?php echo $alumni['id']; ?>" class="btn btn-sm btn-approve">Approve</a>
                                                <a href="?reject=<?php echo $alumni['id']; ?>" class="btn btn-sm btn-reject" onclick="return confirm('Are you sure you want to reject this alumni?')">Reject</a>
                                            <?php else: ?>
                                                <?php if ($alumni['is_active']): ?>
                                                    <a href="?deactivate=<?php echo $alumni['id']; ?>" class="btn btn-sm btn-reject" onclick="return confirm('Are you sure you want to deactivate this alumni?')">Deactivate</a>
                                                <?php else: ?>
                                                    <a href="?activate=<?php echo $alumni['id']; ?>" class="btn btn-sm btn-approve">Activate</a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No alumni found</h3>
                    <p>Try adjusting your filters or search criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('adminSidebar').classList.toggle('active');
        }

        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 1024) {
                const sidebar = document.getElementById('adminSidebar');
                const toggle = document.querySelector('.mobile-toggle');
                
                if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });
    </script>
</body>
</html>