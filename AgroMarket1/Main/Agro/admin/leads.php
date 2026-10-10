<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Leads Management';
$activePage = 'leads';

$db = getDB();

if (isset($_GET['action']) && $_GET['action'] === 'export') {
    $leads = $db->query(
        'SELECT id, name, email, phone, subject, message, status, created_at
         FROM leads ORDER BY created_at DESC'
    )->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leads.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Subject', 'Message', 'Status', 'Created']);
    foreach ($leads as $lead) {
        fputcsv($output, [
            $lead['id'] ?? '',
            $lead['name'] ?? '',
            $lead['email'] ?? '',
            $lead['phone'] ?? '',
            $lead['subject'] ?? '',
            $lead['message'] ?? '',
            $lead['status'] ?? '',
            adminFormatDate($lead['created_at'] ?? null, 'Y-m-d H:i:s'),
        ]);
    }
    fclose($output);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
}

// Handle status update
if (isset($_POST['id']) && isset($_POST['status'])) {
    $id = is_string($_POST['id']) ? trim($_POST['id']) : '';
    $status = $_POST['status'];
    $allowedStatuses = ['new', 'contacted', 'converted', 'lost'];
    
    if (!isAdminId($id) || !is_string($status) || !in_array($status, $allowedStatuses, true)) {
        http_response_code(400);
        exit('Invalid lead status update.');
    }
    $statement = $db->prepare('UPDATE leads SET status = :status, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $statement->execute(['status' => $status, 'id' => $id]);
    $successMessage = $statement->rowCount() > 0
        ? 'Lead status updated successfully.'
        : 'The selected lead was not found.';
}

// Handle delete
if (isset($_POST['delete'])) {
    $id = is_string($_POST['delete']) ? trim($_POST['delete']) : '';
    if (!isAdminId($id)) {
        http_response_code(400);
        exit('Invalid lead identifier.');
    }
    $statement = $db->prepare('DELETE FROM leads WHERE id = :id');
    $statement->execute(['id' => $id]);
    $successMessage = $statement->rowCount() > 0 ? 'Lead deleted successfully.' : 'The selected lead was not found.';
}

// Fetch Leads
try {
    $leads = $db->query('SELECT * FROM leads ORDER BY created_at DESC')->fetchAll();
} catch (RuntimeException $e) {
    error_log('Admin MySQL leads could not be loaded: ' . $e->getMessage());
    $errorMessage = 'Leads could not be loaded. Check the MySQL configuration and tables.';
    $leads = [];
}

ob_start();
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-envelope me-2"></i> All Contact Leads</span>
        <button class="btn btn-sm btn-outline-primary" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact Info</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($leads)): ?>
                        <?php foreach ($leads as $lead): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($lead['id']); ?></td>
                            <td>
                                <div class="fw-bold"><?php echo htmlspecialchars($lead['name']); ?></div>
                            </td>
                            <td>
                                <div><i class="fas fa-envelope fa-xs text-muted me-1"></i> <?php echo htmlspecialchars($lead['email']); ?></div>
                                <?php if ($lead['phone']): ?>
                                <div><i class="fas fa-phone fa-xs text-muted me-1"></i> <?php echo htmlspecialchars($lead['phone']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="text-truncate d-inline-block" style="max-width: 150px;"><?php echo htmlspecialchars($lead['subject']); ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-link p-0" data-bs-toggle="modal" data-bs-target="#msgModal<?php echo $lead['id']; ?>">
                                    View Message
                                </button>
                                
                                <!-- Message Modal -->
                                <div class="modal fade" id="msgModal<?php echo $lead['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Message from <?php echo htmlspecialchars($lead['name']); ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p><strong>Subject:</strong> <?php echo htmlspecialchars($lead['subject']); ?></p>
                                                <hr>
                                                <p style="white-space: pre-line;"><?php echo htmlspecialchars($lead['message']); ?></p>
                                            </div>
                                            <div class="modal-footer">
                                                <a href="mailto:<?php echo htmlspecialchars($lead['email']); ?>" class="btn btn-primary btn-sm">Reply via Email</a>
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <?php 
                                    $statusClass = [
                                        'new' => 'badge-new',
                                        'contacted' => 'badge-contacted',
                                        'converted' => 'badge-converted',
                                        'lost' => 'badge-lost'
                                    ];
                                    ?>
                                    <button class="badge <?php echo $statusClass[$lead['status']] ?? 'bg-secondary'; ?> border-0 dropdown-toggle" 
                                            type="button" data-bs-toggle="dropdown">
                                        <?php echo ucfirst($lead['status']); ?>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <?php foreach (['new', 'contacted', 'converted', 'lost'] as $leadStatus): ?>
                                            <li>
                                                <form method="post" action="<?php echo htmlspecialchars(adminUrl('leads.php')); ?>" class="m-0">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($lead['id']); ?>">
                                                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($leadStatus); ?>">
                                                    <button class="dropdown-item" type="submit"><?php echo ucfirst($leadStatus); ?></button>
                                                </form>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </td>
                            <td><small><?php echo htmlspecialchars(adminFormatDate($lead['created_at'] ?? null, 'M d, Y h:i A')); ?></small></td>
                            <td>
                                <form method="post" action="<?php echo htmlspecialchars(adminUrl('leads.php')); ?>" onsubmit="return confirm('Delete this lead?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                                    <input type="hidden" name="delete" value="<?php echo htmlspecialchars($lead['id']); ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete lead">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty-state text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                No leads found in the database.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
?>
