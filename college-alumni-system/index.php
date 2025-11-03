<?php
require_once 'config.php';
requireLogin(); // Require login to access this page

// Get recent announcements
$stmt = $pdo->query("SELECT * FROM announcements WHERE is_active = TRUE ORDER BY post_date DESC LIMIT 3");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming events
$stmt = $pdo->query("SELECT * FROM events WHERE is_active = TRUE AND event_date >= CURDATE() ORDER BY event_date ASC LIMIT 3");
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get alumni statistics
$total_alumni = getAlumniCount($pdo);
$recent_alumni = getRecentAlumni($pdo, 6);
$job_posts_count = getJobPostsCount($pdo);
$events_count = getEventsCount($pdo);
$alumni_by_course = getAlumniByCourse($pdo);
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/navigation.php'; ?>

<div class="main-content">
    <div class="container">
        <?php displayAlert(); ?>
        
        <div class="page-header">
            <h2>Welcome to College of Computing Studies</h2>
            <p>Connecting alumni, fostering relationships, and building opportunities</p>
        </div>

<!-- Statistics Section - Simple Grid -->
<div class="stats-grid-simple">
    <div class="stat-item">
        <div class="stat-number"><?php echo $total_alumni; ?></div>
        <div class="stat-label">Total Alumni</div>
    </div>
    <div class="stat-item">
        <div class="stat-number"><?php echo $job_posts_count; ?></div>
        <div class="stat-label">Job Opportunities</div>
    </div>
    <div class="stat-item">
        <div class="stat-number"><?php echo $events_count; ?></div>
        <div class="stat-label">Upcoming Events</div>
    </div>
    <div class="stat-item">
        <div class="stat-number">3</div>
        <div class="stat-label">Courses</div>
    </div>
</div>
        <!-- Rest of your index.php content remains the same -->
        <!-- ... (copy the rest from the previous index.php) ... -->
        
    </div>
</div>

<?php include 'includes/footer.php'; ?>