<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

// Get statistics
try {
    $db = getDB();
    $categories = $db->query('SELECT id, name FROM blog_categories')->fetchAll();
    $categoryNames = [];
    foreach ($categories as $category) {
        $categoryNames[$category['id']] = $category['name'];
    }

    $leadStats = $db->query(
        "SELECT COUNT(*) AS total, SUM(status = 'new') AS new_count,
                SUM(status = 'converted') AS converted_count
         FROM leads"
    )->fetch();
    $blogStats = $db->query(
        "SELECT COUNT(*) AS total, SUM(status = 'published') AS published_count
         FROM blogs"
    )->fetch();
    $totalLeads = ['count' => (int) $leadStats['total']];
    $newLeads = ['count' => (int) $leadStats['new_count']];
    $convertedLeads = ['count' => (int) $leadStats['converted_count']];
    $totalBlogs = ['count' => (int) $blogStats['total']];
    $publishedBlogs = ['count' => (int) $blogStats['published_count']];
    $recentLeads = $db->query('SELECT * FROM leads ORDER BY created_at DESC LIMIT 5')->fetchAll();
    $recentBlogs = $db->query('SELECT * FROM blogs ORDER BY created_at DESC LIMIT 5')->fetchAll();

} catch (RuntimeException $e) {
    error_log('Admin MySQL dashboard data could not be loaded: ' . $e->getMessage());
    $errorMessage = 'Dashboard data could not be loaded. Check the MySQL configuration and tables.';
    $totalLeads = $newLeads = $convertedLeads = $totalBlogs = $publishedBlogs = ['count' => 0];
    $recentLeads = $recentBlogs = [];
    $categoryNames = [];
}

ob_start();
?>
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card position-relative">
            <h3><?php echo $totalLeads['count'] ?? 0; ?></h3>
            <p>Total Leads</p>
            <div class="icon"><i class="fas fa-envelope"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card position-relative" style="border-left-color: #3498db;">
            <h3><?php echo $newLeads['count'] ?? 0; ?></h3>
            <p>New Leads</p>
            <div class="icon"><i class="fas fa-inbox"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card position-relative" style="border-left-color: #27ae60;">
            <h3><?php echo $convertedLeads['count'] ?? 0; ?></h3>
            <p>Converted</p>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card position-relative" style="border-left-color: #9b59b6;">
            <h3><?php echo $publishedBlogs['count'] ?? 0; ?></h3>
            <p>Published Blogs</p>
            <div class="icon"><i class="fas fa-blog"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Leads -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Leads</span>
                <a href="<?php echo htmlspecialchars(adminUrl('leads.php')); ?>" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentLeads)): ?>
                                <?php foreach ($recentLeads as $lead): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($lead['name']); ?></td>
                                    <td><?php echo htmlspecialchars($lead['email']); ?></td>
                                    <td>
                                        <?php 
                                        $statusClass = [
                                            'new' => 'badge-new',
                                            'contacted' => 'badge-contacted',
                                            'converted' => 'badge-converted',
                                            'lost' => 'badge-lost'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $statusClass[$lead['status']] ?? 'bg-secondary'; ?>">
                                            <?php echo ucfirst($lead['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(adminFormatDate($lead['created_at'] ?? null, 'M d')); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No leads yet</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Blogs -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Blogs</span>
                <a href="<?php echo htmlspecialchars(adminUrl('blogs.php')); ?>" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentBlogs)): ?>
                                <?php foreach ($recentBlogs as $blog): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($blog['title']); ?></td>
                                    <td><?php echo htmlspecialchars($categoryNames[$blog['category_id'] ?? ''] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $blog['status'] === 'published' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($blog['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(adminFormatDate($blog['created_at'] ?? null, 'M d')); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No blogs yet</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-info-circle"></i> Quick Actions
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <a href="<?php echo htmlspecialchars(adminUrl('leads.php?action=export')); ?>" class="btn btn-outline-primary w-100 mb-2">
                            <i class="fas fa-download"></i> Export Leads
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?php echo htmlspecialchars(adminUrl('blogs.php?action=create')); ?>" class="btn btn-outline-success w-100 mb-2">
                            <i class="fas fa-plus"></i> New Blog Post
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?php echo htmlspecialchars(adminUrl('blog-categories.php?action=create')); ?>" class="btn btn-outline-info w-100 mb-2">
                            <i class="fas fa-folder-plus"></i> New Category
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?php echo htmlspecialchars(adminUrl('../index.php')); ?>" t arget="_blank" rel="noopener noreferrer" class="btn btn-outline-dark w-100 mb-2">
                            <i class="fas fa-external-link-alt"></i> View Website
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();

require __DIR__ . '/layout.php';