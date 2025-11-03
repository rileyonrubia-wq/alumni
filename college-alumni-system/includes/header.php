<?php
// Start session and include config
require_once __DIR__ . '/../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>College of Computing Studies - Alumni Directory</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/notifications.css">
    <?php if (isset($is_admin) && $is_admin): ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/admin.css">
    <?php endif; ?>
</head>
<body>
    <div class="layout-wrapper">
        <!-- Top Header -->
        <header class="header">
            <!-- Bokeh background -->
            <div class="bokeh-wrap header-bokeh" aria-hidden="true"></div>
            <style>
            .header { overflow: hidden; position: relative; }
            .header-bokeh {
                position: absolute;
                inset: -50px;
                z-index: 0;
                pointer-events: none;
            }
            .header-content {
                position: relative;
                z-index: 1;
            }
            </style>
            <script>
            (function(){
                const wrap = document.querySelector('.header-bokeh');
                if (!wrap) return;

                const palette = [
                    'rgba(255,255,255,0.08)',
                    'rgba(200,240,220,0.06)',
                    'rgba(220,255,240,0.07)',
                    'rgba(240,255,250,0.05)'
                ];

                const shapes = ['circle', 'hex', 'diamond'];
                const rand = (a, b) => Math.random() * (b - a) + a;
                const NUM = 45;

                for (let i = 0; i < NUM; i++) {
                    const el = document.createElement('div');
                    el.className = 'bokeh';
                    
                    const shape = shapes[Math.floor(rand(0, shapes.length))];
                    if (shape !== 'circle') {
                        el.dataset.shape = shape;
                    }

                    const size = Math.round(rand(10, 40));
                    el.style.width = size + 'px';
                    el.style.height = size + 'px';

                    el.style.left = rand(-20, 120) + '%';
                    el.style.top = rand(-100, 200) + '%';

                    const blur = Math.round(size * rand(0.2, 0.35));
                    el.style.setProperty('--blur', blur + 'px');
                    
                    const baseOpacity = rand(0.3, 0.6);
                    el.style.setProperty('--opacity', baseOpacity.toFixed(2));

                    const color = palette[Math.floor(rand(0, palette.length))];
                    const gradientCenter = `${rand(30, 60)}% ${rand(30, 60)}%`;
                    el.style.background = `radial-gradient(circle at ${gradientCenter}, rgba(255,255,255,0.12), ${color} 30%, transparent 70%)`;

                    const dur = rand(10, 25).toFixed(1) + 's';
                    const tx = (rand(-15, 15)).toFixed(2) + 'vw';
                    const ty = (rand(-10, 10)).toFixed(2) + 'vh';
                    const scale = rand(1.1, 1.25);

                    el.style.setProperty('--d', dur);
                    el.style.setProperty('--tx', tx);
                    el.style.setProperty('--ty', ty);
                    el.style.setProperty('--s', scale);

                    if (Math.random() < 0.3) {
                        const spinDur = rand(20, 35) + 's';
                        el.style.setProperty('--spin-duration', spinDur);
                        el.style.setProperty('--rotate', Math.round(rand(0, 360)) + 'deg');
                    }

                    wrap.appendChild(el);
                }
            })();
            </script>
            <div class="header-content">
                <div class="header-right">
                    <div class="college-info">
                        <h1 class="college-title">
                            <span>College of</span>
                            <span>Computing Studies</span>
                        </h1>
                        <p class="college-subtitle">Alumni</p>
                    </div>
                    <img src="<?php echo BASE_URL; ?>/assets/img/college-logo.png" alt="College of Computing Studies Logo" class="college-logo" onerror="this.style.display='none'">
                </div>
                <!-- Notification bell (placed here so it's under the sidebar toggle visually) -->
                <div class="header-left-controls">
                    <?php
                    // Fetch public announcements and events (no admin permission required)
                    $announcements_recent = [];
                    $events_upcoming = [];
                    $notif_count = 0;
                    try {
                        if (isset($pdo)) {
                            // Determine which date column announcements table has (post_date or created_at)
                            $ann_date_col = null;
                            $col = $pdo->query("SHOW COLUMNS FROM announcements LIKE 'post_date'")->fetchAll(PDO::FETCH_ASSOC);
                            if (count($col)) {
                                $ann_date_col = 'post_date';
                            } else {
                                $col = $pdo->query("SHOW COLUMNS FROM announcements LIKE 'created_at'")->fetchAll(PDO::FETCH_ASSOC);
                                if (count($col)) {
                                    $ann_date_col = 'created_at';
                                }
                            }

                            if ($ann_date_col) {
                                $ann_sql = "SELECT id, title, content, {$ann_date_col} AS post_date FROM announcements WHERE is_active = 1 ORDER BY {$ann_date_col} DESC LIMIT 5";
                            } else {
                                // no date column found, still select rows but set post_date null
                                $ann_sql = "SELECT id, title, content, NULL AS post_date FROM announcements WHERE is_active = 1 LIMIT 5";
                            }
                            $announcements_recent = $pdo->query($ann_sql)->fetchAll(PDO::FETCH_ASSOC);

                            // Determine which date column events table has (event_date or start_date)
                            $evt_date_col = null;
                            $col = $pdo->query("SHOW COLUMNS FROM events LIKE 'event_date'")->fetchAll(PDO::FETCH_ASSOC);
                            if (count($col)) {
                                $evt_date_col = 'event_date';
                            } else {
                                $col = $pdo->query("SHOW COLUMNS FROM events LIKE 'start_date'")->fetchAll(PDO::FETCH_ASSOC);
                                if (count($col)) {
                                    $evt_date_col = 'start_date';
                                }
                            }

                            if ($evt_date_col) {
                                $evt_sql = "SELECT id, title, description, {$evt_date_col} AS event_date FROM events WHERE is_active = 1 AND ({$evt_date_col} IS NULL OR {$evt_date_col} >= CURDATE()) ORDER BY {$evt_date_col} ASC LIMIT 5";
                            } else {
                                $evt_sql = "SELECT id, title, description, NULL AS event_date FROM events WHERE is_active = 1 LIMIT 5";
                            }
                            $events_upcoming = $pdo->query($evt_sql)->fetchAll(PDO::FETCH_ASSOC);

                            $notif_count = count($announcements_recent) + count($events_upcoming);
                            // Debug comment: prints counts into page source so you can verify server-side results
                            echo "<!-- announcements_count: " . count(
                                $announcements_recent
                            ) . ", events_count: " . count($events_upcoming) . " -->\n";
                        }
                    } catch (Exception $e) {
                        // ignore DB errors for header
                    }
                    ?>

                    <div class="nav-notification-wrap header-notif">
                        <button class="notif-btn" id="notifToggle" aria-label="Notifications" aria-expanded="false">
                            <span class="notif-icon"><i class="fas fa-bell"></i></span>
                            <?php if ($notif_count > 0): ?>
                                <span class="notif-badge"><?php echo $notif_count; ?></span>
                            <?php endif; ?>
                        </button>

                        <div class="notif-dropdown" id="notifDropdown" aria-hidden="true">
                            <div class="notif-section">
                                <div class="notif-section-title">Announcements</div>
                                <?php if ($announcements_recent): ?>
                                    <?php foreach ($announcements_recent as $a): ?>
                                        <a href="#" class="notif-item"
                                           data-type="announcement"
                                           data-id="<?php echo (int)$a['id']; ?>"
                                           data-title="<?php echo htmlspecialchars($a['title'], ENT_QUOTES); ?>"
                                           data-content="<?php echo base64_encode($a['content']); ?>">
                                            <div class="notif-item-title"><?php echo htmlspecialchars($a['title']); ?></div>
                                            <div class="notif-item-meta"><?php echo date('M j, Y', strtotime($a['post_date'])); ?></div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="notif-empty">No announcements</div>
                                <?php endif; ?>
                            </div>

                            <div class="notif-section">
                                <div class="notif-section-title">Upcoming Events</div>
                                <?php if ($events_upcoming): ?>
                                    <?php foreach ($events_upcoming as $e): ?>
                                        <a href="#" class="notif-item"
                                           data-type="event"
                                           data-id="<?php echo (int)$e['id']; ?>"
                                           data-title="<?php echo htmlspecialchars($e['title'], ENT_QUOTES); ?>"
                                           data-content="<?php echo base64_encode($e['description']); ?>">
                                            <div class="notif-item-title"><?php echo htmlspecialchars($e['title']); ?></div>
                                            <div class="notif-item-meta"><?php echo !empty($e['event_date']) ? date('M j, Y', strtotime($e['event_date'])) : 'Date TBA'; ?></div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="notif-empty">No upcoming events</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <!-- Notifications modal (filled/controlled by assets/js/notifications.js) -->
        <div id="notifModal" class="notif-modal" aria-hidden="true" style="display:none;">
            <div class="notif-modal-inner">
                <button id="notifModalClose" class="notif-modal-close" aria-label="Close">&times;</button>
                <h3 id="notifModalTitle"></h3>
                <div id="notifModalContent" class="notif-modal-content"></div>
            </div>
        </div>

        <script src="<?php echo BASE_URL; ?>/assets/js/notifications.js" defer></script>