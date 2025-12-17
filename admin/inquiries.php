<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Handle status update
if (isset($_GET['mark_contacted'])) {
    $id = intval($_GET['mark_contacted']);
    $conn->query("UPDATE inquiries SET status = 'contacted' WHERE id = $id");
    header('Location: inquiries.php?success=contacted');
    exit;
}

if (isset($_GET['mark_closed'])) {
    $id = intval($_GET['mark_closed']);
    $conn->query("UPDATE inquiries SET status = 'closed' WHERE id = $id");
    header('Location: inquiries.php?success=closed');
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM inquiries WHERE id = $id");
    header('Location: inquiries.php?success=deleted');
    exit;
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query
$sql = "SELECT i.*, p.title as property_title, p.price as property_price, p.city as property_city
        FROM inquiries i
        LEFT JOIN properties p ON i.property_id = p.id";

if ($filter == 'new') {
    $sql .= " WHERE i.status = 'new'";
} elseif ($filter == 'contacted') {
    $sql .= " WHERE i.status = 'contacted'";
} elseif ($filter == 'closed') {
    $sql .= " WHERE i.status = 'closed'";
}

$sql .= " ORDER BY i.created_at DESC";

$result = $conn->query($sql);

// Get counts
$new_count = $conn->query("SELECT COUNT(*) as count FROM inquiries WHERE status = 'new'")->fetch_assoc()['count'];
$contacted_count = $conn->query("SELECT COUNT(*) as count FROM inquiries WHERE status = 'contacted'")->fetch_assoc()['count'];
$closed_count = $conn->query("SELECT COUNT(*) as count FROM inquiries WHERE status = 'closed'")->fetch_assoc()['count'];
$total_count = $conn->query("SELECT COUNT(*) as count FROM inquiries")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buyer Inquiries - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar h1 {
            font-size: 24px;
        }
        
        .navbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .nav-link {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 6px;
            transition: background 0.3s;
        }
        
        .nav-link:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 40px;
        }
        
        .page-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .page-header h2 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: #666;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .filter-tab {
            padding: 12px 25px;
            background: #f8f9fa;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .filter-tab:hover {
            background: #e9ecef;
        }
        
        .filter-tab.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .filter-count {
            background: rgba(0,0,0,0.1);
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        /* Inquiries List */
        .inquiries-list {
            display: grid;
            gap: 20px;
        }
        
        .inquiry-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        
        .inquiry-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .inquiry-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .inquiry-info {
            flex: 1;
        }
        
        .property-title {
            font-size: 20px;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .property-details {
            color: #666;
            font-size: 14px;
        }
        
        .status-badge {
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .status-new {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-contacted {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-closed {
            background: #d4edda;
            color: #155724;
        }
        
        .inquiry-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 20px;
        }
        
        .buyer-info {
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .info-title {
            font-size: 16px;
            color: #333;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #555;
            font-size: 15px;
        }
        
        .info-icon {
            width: 20px;
        }
        
        .message-box {
            padding: 20px;
            background: #fff3cd;
            border-radius: 8px;
            border: 1px solid #ffeaa7;
        }
        
        .message-text {
            color: #856404;
            line-height: 1.6;
            font-size: 15px;
        }
        
        .inquiry-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }
        
        .inquiry-date {
            color: #666;
            font-size: 14px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
        }
        
        .btn-view {
            background: #667eea;
            color: white;
        }
        
        .btn-view:hover {
            background: #5568d3;
        }
        
        .btn-contacted {
            background: #17a2b8;
            color: white;
        }
        
        .btn-contacted:hover {
            background: #138496;
        }
        
        .btn-close {
            background: #28a745;
            color: white;
        }
        
        .btn-close:hover {
            background: #218838;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
        }
        
        .empty-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .empty-text {
            color: #666;
            font-size: 18px;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 20px;
            }
            
            .inquiry-content {
                grid-template-columns: 1fr;
            }
            
            .inquiry-footer {
                flex-direction: column;
                gap: 15px;
            }
            
            .action-buttons {
                flex-direction: column;
                width: 100%;
            }
            
            .btn {
                width: 100%;
            }
            
            .filter-tabs {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🏠 Real Estate Admin</h1>
        <div class="navbar-right">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="pending.php" class="nav-link">Pending</a>
            <a href="active.php" class="nav-link">Active</a>
            <a href="inquiries.php" class="nav-link">Inquiries</a>
            <a href="logout.php" class="nav-link">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header">
            <h2>💬 Buyer Inquiries</h2>
            <p>Manage all property inquiries from potential buyers</p>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="success-message">
                <?php if ($_GET['success'] == 'contacted'): ?>
                    ✅ Inquiry marked as contacted!
                <?php elseif ($_GET['success'] == 'closed'): ?>
                    ✅ Inquiry closed successfully!
                <?php elseif ($_GET['success'] == 'deleted'): ?>
                    ✅ Inquiry deleted successfully!
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="inquiries.php?filter=all" class="filter-tab <?php echo $filter == 'all' ? 'active' : ''; ?>">
                📊 All Inquiries
                <span class="filter-count"><?php echo $total_count; ?></span>
            </a>
            <a href="inquiries.php?filter=new" class="filter-tab <?php echo $filter == 'new' ? 'active' : ''; ?>">
                🆕 New
                <span class="filter-count"><?php echo $new_count; ?></span>
            </a>
            <a href="inquiries.php?filter=contacted" class="filter-tab <?php echo $filter == 'contacted' ? 'active' : ''; ?>">
                📞 Contacted
                <span class="filter-count"><?php echo $contacted_count; ?></span>
            </a>
            <a href="inquiries.php?filter=closed" class="filter-tab <?php echo $filter == 'closed' ? 'active' : ''; ?>">
                ✅ Closed
                <span class="filter-count"><?php echo $closed_count; ?></span>
            </a>
        </div>
        
        <?php if ($result->num_rows > 0): ?>
            <div class="inquiries-list">
                <?php while ($inquiry = $result->fetch_assoc()): ?>
                    <div class="inquiry-card">
                        <div class="inquiry-header">
                            <div class="inquiry-info">
                                <div class="property-title">
                                    <?php echo htmlspecialchars($inquiry['property_title']); ?>
                                </div>
                                <div class="property-details">
                                    💰 $<?php echo number_format($inquiry['property_price'], 2); ?> • 
                                    📍 <?php echo htmlspecialchars($inquiry['property_city']); ?>
                                </div>
                            </div>
                            <span class="status-badge status-<?php echo $inquiry['status']; ?>">
                                <?php 
                                if ($inquiry['status'] == 'new') echo '🆕 New';
                                elseif ($inquiry['status'] == 'contacted') echo '📞 Contacted';
                                else echo '✅ Closed';
                                ?>
                            </span>
                        </div>
                        
                        <div class="inquiry-content">
                            <div class="buyer-info">
                                <div class="info-title">👤 Buyer Information</div>
                                <div class="info-item">
                                    <span class="info-icon">📛</span>
                                    <strong>Name:</strong> <?php echo htmlspecialchars($inquiry['buyer_name']); ?>
                                </div>
                                <div class="info-item">
                                    <span class="info-icon">📱</span>
                                    <strong>Phone:</strong> 
                                    <a href="tel:<?php echo $inquiry['buyer_phone']; ?>" style="color: #667eea;">
                                        <?php echo htmlspecialchars($inquiry['buyer_phone']); ?>
                                    </a>
                                </div>
                                <div class="info-item">
                                    <span class="info-icon">📧</span>
                                    <strong>Email:</strong> 
                                    <a href="mailto:<?php echo $inquiry['buyer_email']; ?>" style="color: #667eea;">
                                        <?php echo htmlspecialchars($inquiry['buyer_email']); ?>
                                    </a>
                                </div>
                            </div>
                            
                            <?php if ($inquiry['message']): ?>
                            <div class="message-box">
                                <div class="info-title">💬 Message</div>
                                <div class="message-text">
                                    "<?php echo nl2br(htmlspecialchars($inquiry['message'])); ?>"
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="message-box">
                                <div class="info-title">💬 Message</div>
                                <div class="message-text">
                                    <em>No message provided</em>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="inquiry-footer">
                            <div class="inquiry-date">
                                📅 Received: <?php echo date('M d, Y • h:i A', strtotime($inquiry['created_at'])); ?>
                            </div>
                            
                            <div class="action-buttons">
                                <a href="../property-detail.php?id=<?php echo $inquiry['property_id']; ?>" 
                                   class="btn btn-view" target="_blank">
                                    👁️ View Property
                                </a>
                                
                                <?php if ($inquiry['status'] == 'new'): ?>
                                <a href="?mark_contacted=<?php echo $inquiry['id']; ?>&filter=<?php echo $filter; ?>" 
                                   class="btn btn-contacted"
                                   onclick="return confirm('Mark this inquiry as contacted?')">
                                    📞 Mark Contacted
                                </a>
                                <?php endif; ?>
                                
                                <?php if ($inquiry['status'] != 'closed'): ?>
                                <a href="?mark_closed=<?php echo $inquiry['id']; ?>&filter=<?php echo $filter; ?>" 
                                   class="btn btn-close"
                                   onclick="return confirm('Close this inquiry?')">
                                    ✅ Close
                                </a>
                                <?php endif; ?>
                                
                                <a href="?delete=<?php echo $inquiry['id']; ?>&filter=<?php echo $filter; ?>" 
                                   class="btn btn-delete"
                                   onclick="return confirm('Are you sure you want to delete this inquiry?')">
                                    🗑️ Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">💬</div>
                <div class="empty-text">No inquiries found</div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>