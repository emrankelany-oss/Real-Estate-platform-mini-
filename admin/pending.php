<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Handle approve action
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $conn->query("UPDATE properties SET status = 'active' WHERE id = $id");
    header('Location: pending.php?success=approved');
    exit;
}

// Handle reject action
if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $conn->query("DELETE FROM properties WHERE id = $id");
    header('Location: pending.php?success=rejected');
    exit;
}

// Get all pending properties
$sql = "SELECT p.*, 
        (SELECT COUNT(*) FROM property_images WHERE property_id = p.id) as image_count
        FROM properties p 
        WHERE p.status = 'pending' 
        ORDER BY p.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Submissions - Admin</title>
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
        
        .properties-grid {
            display: grid;
            gap: 25px;
        }
        
        .property-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        
        .property-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .property-content {
            padding: 25px;
        }
        
        .property-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .property-title {
            font-size: 22px;
            color: #333;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .property-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #667eea;
            color: white;
        }
        
        .property-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-label {
            color: #666;
            font-size: 14px;
        }
        
        .info-value {
            color: #333;
            font-weight: 600;
            font-size: 15px;
        }
        
        .property-description {
            color: #666;
            line-height: 1.6;
            margin: 15px 0;
        }
        
        .contact-section {
            background: #fff3cd;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border: 1px solid #ffeaa7;
        }
        
        .contact-title {
            font-weight: 600;
            color: #856404;
            margin-bottom: 10px;
        }
        
        .contact-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .contact-item {
            color: #856404;
            font-size: 14px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }
        
        .btn {
            flex: 1;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
            display: block;
        }
        
        .btn-approve {
            background: #28a745;
            color: white;
        }
        
        .btn-approve:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        .btn-reject {
            background: #dc3545;
            color: white;
        }
        
        .btn-reject:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .btn-view {
            background: #667eea;
            color: white;
        }
        
        .btn-view:hover {
            background: #5568d3;
            transform: translateY(-2px);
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
            
            .property-info {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
</head>
<body>
    <div class="navbar">
        <h1>🏠 Real Estate Admin</h1>
        <div class="navbar-right">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="pending.php" class="nav-link">Pending</a>
            <a href="active.php" class="nav-link">Active</a>
            <a href="logout.php" class="nav-link">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header">
            <h2>📋 Pending Submissions</h2>
            <p>Review and approve or reject property submissions</p>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="success-message">
                <?php if ($_GET['success'] == 'approved'): ?>
                    ✅ Property approved successfully!
                <?php elseif ($_GET['success'] == 'rejected'): ?>
                    ✅ Property rejected successfully!
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($result->num_rows > 0): ?>
            <div class="properties-grid">
                <?php while ($property = $result->fetch_assoc()): ?>
                    <div class="property-card">
                        <div class="property-content">
                            <div class="property-header">
                                <div>
                                    <div class="property-title"><?php echo htmlspecialchars($property['title']); ?></div>
                                    <span class="property-badge"><?php echo $property['transaction_type']; ?></span>
                                </div>
                            </div>
                            
                            <div class="property-info">
                                <div class="info-item">
                                    <span class="info-label">💰 Price:</span>
                                    <span class="info-value">$<?php echo number_format($property['price'], 2); ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">🏢 Type:</span>
                                    <span class="info-value"><?php echo $property['property_type']; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">📏 Size:</span>
                                    <span class="info-value"><?php echo $property['size']; ?> sqm</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">📍 Location:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($property['city']); ?></span>
                                </div>
                                <?php if ($property['bedrooms']): ?>
                                <div class="info-item">
                                    <span class="info-label">🛏️ Bedrooms:</span>
                                    <span class="info-value"><?php echo $property['bedrooms']; ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($property['bathrooms']): ?>
                                <div class="info-item">
                                    <span class="info-label">🚿 Bathrooms:</span>
                                    <span class="info-value"><?php echo $property['bathrooms']; ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="info-item">
                                    <span class="info-label">📷 Images:</span>
                                    <span class="info-value"><?php echo $property['image_count']; ?> photos</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">📅 Submitted:</span>
                                    <span class="info-value"><?php echo date('M d, Y', strtotime($property['created_at'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="property-description">
                                <strong>Description:</strong><br>
                                <?php echo nl2br(htmlspecialchars(substr($property['description'], 0, 200))); ?>
                                <?php if (strlen($property['description']) > 200) echo '...'; ?>
                            </div>
                            
                            <?php if ($property['amenities']): ?>
                            <div style="margin: 15px 0;">
                                <strong>Amenities:</strong> <?php echo htmlspecialchars($property['amenities']); ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="contact-section">
                                <div class="contact-title">👤 Owner Contact Information</div>
                                <div class="contact-info">
                                    <div class="contact-item">
                                        <strong>Name:</strong> <?php echo htmlspecialchars($property['owner_name']); ?>
                                    </div>
                                    <div class="contact-item">
                                        <strong>Phone:</strong> <?php echo htmlspecialchars($property['owner_phone']); ?>
                                    </div>
                                    <div class="contact-item">
                                        <strong>Email:</strong> <?php echo htmlspecialchars($property['owner_email']); ?>
                                    </div>
                                    <div class="contact-item">
                                        <strong>Preferred Contact:</strong> <?php echo $property['preferred_contact']; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="action-buttons">
                                <a href="view-property.php?id=<?php echo $property['id']; ?>" class="btn btn-view">
                                    👁️ View Details
                                </a>
                                <a href="?approve=<?php echo $property['id']; ?>" 
                                   class="btn btn-approve"
                                   onclick="return confirm('Are you sure you want to approve this property?')">
                                    ✅ Approve
                                </a>
                                <a href="edit-property.php?id=<?php echo $property['id']; ?>" class="btn btn-view">
                                    ✏️ Edit Before Approval
                                </a>
                                <a href="?reject=<?php echo $property['id']; ?>" 
                                   class="btn btn-reject"
                                   onclick="return confirm('Are you sure you want to reject this property? This action cannot be undone.')">
                                    ❌ Reject
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <div class="empty-text">No pending submissions at the moment</div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>