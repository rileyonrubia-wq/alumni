<?php
require_once __DIR__ . '/../config.php';

$errors = [];

// Initialize variables
$search = $_GET['search'] ?? '';
$job_type = $_GET['job_type'] ?? '';
$location = $_GET['location'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = ["j.is_active = TRUE AND (j.is_approved = TRUE OR (j.alumni_id = ? AND j.is_approved = FALSE))"];
$params = [$_SESSION['user_id'] ?? 0];

if (!empty($search)) {
    $where_conditions[] = "(j.title LIKE ? OR j.company_name LIKE ? OR j.description LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if (!empty($job_type)) {
    $where_conditions[] = "j.job_type = ?";
    $params[] = $job_type;
}

if (!empty($location)) {
    $where_conditions[] = "j.location LIKE ?";
    $params[] = "%$location%";
}

$where_sql = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM jobs j WHERE $where_sql";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_jobs = $stmt->fetchColumn();
$total_pages = ceil($total_jobs / $limit);

// Get jobs data with alumni information
$sql = "SELECT j.*, a.name as posted_by, a.photo as alumni_photo 
        FROM jobs j 
        LEFT JOIN alumni a ON j.alumni_id = a.id 
        WHERE $where_sql 
        ORDER BY j.created_at DESC 
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent jobs for the right-side small box (show a short list)
try {
    $recent_jobs = $pdo->query("SELECT id, title, company_name, location FROM jobs WHERE is_active = TRUE AND is_approved = TRUE ORDER BY created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $recent_jobs = [];
}

// Get unique values for filters
$locations = $pdo->query("SELECT DISTINCT location FROM jobs WHERE is_active = TRUE ORDER BY location")->fetchAll(PDO::FETCH_COLUMN);
$job_types = ['Full-time', 'Part-time', 'Contract', 'Internship', 'Remote'];

// Job posting moved to separate page: alumni/post-job.php
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/navigation.php'; ?>

<style>
.job-card {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    background: #fff;
    transition: transform 0.2s;
}

.job-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.job-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.job-title {
    color: var(--primary-green);
    font-size: 1.25rem;
    margin-bottom: 0.5rem;
}

.company-name {
    font-weight: 500;
    color: var(--text-dark);
}

.job-meta {
    display: flex;
    gap: 1.5rem;
    margin: 1rem 0;
    color: #666;
    font-size: 0.9rem;
}

.job-description {
    margin: 1rem 0;
    color: var(--text-dark);
}

.job-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #eee;
}

.posted-by {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    color: #666;
}

.posted-by img {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    object-fit: cover;
}

.job-type-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 500;
}

.job-type-fulltime { background: #e3f2fd; color: #1976d2; }
.job-type-parttime { background: #f3e5f5; color: #7b1fa2; }
.job-type-contract { background: #e8f5e9; color: #2e7d32; }
.job-type-internship { background: #fff3e0; color: #ef6c00; }
.job-type-remote { background: #e0f2f1; color: #00695c; }

/* Layout for main + sidebar */
.jobs-layout { display: grid; grid-template-columns: 1fr 320px; gap: 1.5rem; align-items: start; }
.jobs-side { position: relative; }
.jobs-side .side-box { border: 1px solid #e6e6e6; border-radius: 8px; padding: 1rem; background: #fff; }
.side-job-item { display: block; padding: 0.5rem 0; border-bottom: 1px dashed #f0f0f0; text-decoration: none; color: inherit; }
.side-job-item:last-child { border-bottom: none; }
.side-job-title { font-weight: 600; color: var(--primary-green); font-size: 0.95rem; }
.side-job-meta { font-size: 0.85rem; color: #666; }

.notif-empty { padding: 0.5rem 0; }

/* Keep the side box visible without scrolling (desktop) */
@media (min-width: 992px) {
    .jobs-side .side-box {
        position: sticky;
        top: 80px; /* adjust if header height changes */
        max-height: calc(100vh - 100px);
        overflow-y: auto;
    }
}
</style>

<div class="main-content">
    <div class="container">
        <div class="page-header">
            <h2>Job Board</h2>
            <p>Discover career opportunities shared by fellow alumni</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php displayAlert(); ?>

        <!-- Post a Job button moved to the sidebar under Recent Job Opportunities -->

        <!-- Search and Filters -->
        <div class="card search-filters" style="margin-top: 2rem;">
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="form-group">
                        <label for="search">Search Jobs</label>
                        <input type="text" id="search" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by title, company, or description">
                    </div>
                    
                    <div class="form-group">
                        <label for="job_type">Filter by Job Type</label>
                        <select id="job_type" name="job_type" class="form-control">
                            <option value="">All Types</option>
                            <?php foreach ($job_types as $type): ?>
                                <option value="<?php echo $type; ?>" <?php echo $job_type === $type ? 'selected' : ''; ?>>
                                    <?php echo $type; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="location">Filter by Location</label>
                        <select id="location" name="location" class="form-control">
                            <option value="">All Locations</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?php echo $loc; ?>" <?php echo $location === $loc ? 'selected' : ''; ?>>
                                    <?php echo $loc; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem;">
                    <button type="submit" class="btn">Search</button>
                    <a href="jobs.php" class="btn btn-outline">Clear Filters</a>
                </div>
            </form>
        </div>

        <!-- Results Count -->
        <div style="margin: 1.5rem 0; color: var(--text-dark);">
            <p>
                <strong><?php echo $total_jobs; ?></strong> job opportunities found
                <?php if ($search || $job_type || $location): ?>
                    matching your criteria
                <?php endif; ?>
            </p>
        </div>

        <!-- Job Listings and Sidebar -->
        <div class="jobs-layout">
            <div class="jobs-main">
        <?php if ($jobs): ?>
            <?php foreach ($jobs as $job): ?>
            <div class="job-card">
                <div class="job-header">
                <div>
                    <h3 class="job-title"><?php echo htmlspecialchars($job['title']); ?></h3>
                    <div class="company-name"><?php echo htmlspecialchars($job['company_name']); ?></div>
                </div>
                <span class="job-type-badge job-type-<?php echo strtolower($job['job_type']); ?>">
                    <?php echo htmlspecialchars($job['job_type']); ?>
                </span>
                </div>

                <div class="job-meta">
                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($job['location']); ?></span>
                <?php if ($job['salary_range']): ?>
                    <span><i class="fas fa-money-bill-wave"></i> <?php echo htmlspecialchars($job['salary_range']); ?></span>
                <?php endif; ?>
                <?php if ($job['deadline']): ?>
                    <span><i class="fas fa-calendar-alt"></i> Apply before: <?php echo date('M j, Y', strtotime($job['deadline'])); ?></span>
                <?php endif; ?>
                </div>

                <div class="job-description">
                <?php echo nl2br(htmlspecialchars(substr($job['description'], 0, 300))); ?>
                <?php if (strlen($job['description']) > 300): ?>...<?php endif; ?>
                </div>

                <div class="job-footer">
                <div class="posted-by">
                    <?php if ($job['alumni_photo']): ?>
                    <img src="<?php echo BASE_URL . '/assets/img/profiles/' . $job['alumni_photo']; ?>" alt="Posted by">
                    <?php else: ?>
                    <div style="width: 30px; height: 30px; background: var(--light-green); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary-green);">
                        <?php echo substr($job['posted_by'], 0, 1); ?>
                    </div>
                    <?php endif; ?>
                    <span>Posted by <?php echo htmlspecialchars($job['posted_by']); ?> • <?php echo timeAgo($job['created_at']); ?></span>
                </div>
                <a href="view-job.php?id=<?php echo $job['id']; ?>" class="btn btn-sm">View Details</a>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div style="display: flex; justify-content: center; margin-top: 2rem; gap: 0.5rem;">
                <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="btn btn-outline">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="btn <?php echo $i === $page ? '' : 'btn-outline'; ?>" style="min-width: 40px;"><?php echo $i; ?></a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="btn btn-outline">Next</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            </div><!-- .jobs-main -->

            <aside class="jobs-side">
                <div class="side-box">
                    <h4 style="margin:0 0 0.75rem;">Recent Job Opportunities</h4>
                    <?php if ($recent_jobs): ?>
                        <?php foreach ($recent_jobs as $rj): ?>
                            <a href="view-job.php?id=<?php echo $rj['id']; ?>" class="side-job-item">
                                <div class="side-job-title"><?php echo htmlspecialchars($rj['title']); ?></div>
                                <div class="side-job-meta"><?php echo htmlspecialchars($rj['company_name']); ?> · <?php echo htmlspecialchars($rj['location']); ?></div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="notif-empty">No recent jobs</div>
                    <?php endif; ?>
                </div>

                <!-- Post a Job CTA placed outside the side-box but inside the sidebar -->
                <?php if (isLoggedIn() && !isAdmin()): ?>
                    <div style="margin-top: 1rem; text-align: center;">
                        <a href="post-job.php" class="btn">Post a Job</a>
                    </div>
                <?php endif; ?>
            </aside>

        </div><!-- .jobs-layout -->

        <?php else: ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <h3 style="color: var(--primary-green); margin-bottom: 1rem;">No Jobs Found</h3>
                <p>There are currently no job postings matching your criteria.</p>
                <?php if ($search || $job_type || $location): ?>
                    <a href="jobs.php" class="btn" style="margin-top: 1rem;">View All Jobs</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>