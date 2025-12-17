<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Handle mark as sold/rented
if (isset($_GET['mark_sold'])) {
    $id = intval($_GET['mark_sold']);
    $conn->query("UPDATE properties SET status = 'sold' WHERE id = $id");
    header('Location: active.php?success=sold');
    exit;
}

// Handle mark as rented
if (isset($_GET['mark_rented'])) {
    $id = intval($_GET['mark_rented']);
    $conn->query("UPDATE properties SET status = 'rented' WHERE id = $id");
    header('Location: active.php?success=rented');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM properties WHERE id = $id");
    header('Location: active.php?success=deleted');
    exit;
}

// Handle feature toggle
if (isset($_GET['toggle_feature'])) {
    $id = intval($_GET['toggle_feature']);
    $conn->query("UPDATE properties SET featured = NOT featured WHERE id = $id");
    header('Location: active.php?success=featured');
    exit;
}

// Get all active properties
$sql = "SELECT p.*, 
        (SELECT COUNT(*) FROM property_images WHERE property_id = p.id) as image_count,
        (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM properties p 
        WHERE p.status = 'active' 
        ORDER BY p.featured DESC, p.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Properties - Admin</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-header h2 {
            color: #333;
            font-size: 28px;
        }
        
        .stats {
            display: flex;
            gap: 20px;
        }
        
        .stat-box {
            text-align: center;
            padding: 10px 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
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
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .property-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            position: relative;
        }
        
        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .featured-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ffc107;
            color: #000;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 10;
        }
        
        .property-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 60px;
        }
        
        .property-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .property-content {
            padding: 20px;
        }
        
        .property-title {
            font-size: 20px;
            color: #333;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .property-badges {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-type {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .badge-transaction {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .property-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .info-item {
            font-size: 14px;
            color: #666;
        }
        
        .info-item strong {
            color: #333;
        }
        
        .property-price {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
            margin: 15px 0;
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn {
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
            display: block;
        }
        
        .btn-view {
            background: #667eea;
            color: white;
        }
        
        .btn-view:hover {
            background: #5568d3;
        }
        
        .btn-feature {
            background: #ffc107;
            color: #000;
        }
        
        .btn-feature:hover {
            background: #ffb300;
        }
        
        .btn-sold {
            background: #28a745;
            color: white;
        }
        
        .btn-sold:hover {
            background: #218838;
        }
        
        .btn-rented {
            background: #17a2b8;
            color: white;
        }
        
        .btn-rented:hover {
            background: #138496;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .btn-edit {
            background: #6c757d;
            color: white;
        }
        
        .btn-edit:hover {
            background: #5a6268;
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
            
            .properties-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header {
                flex-direction: column;
                gap: 20px;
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
            <a href="logout.php" class="nav-link">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header">
            <h2>🏘️ Active Properties</h2>
            <div class="stats">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $result->num_rows; ?></div>
                    <div class="stat-label">Total Active</div>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="success-message">
                <?php if ($_GET['success'] == 'sold'): ?>
                    ✅ Property marked as sold!
                <?php elseif ($_GET['success'] == 'rented'): ?>
                    ✅ Property marked as rented!
                <?php elseif ($_GET['success'] == 'deleted'): ?>
                    ✅ Property deleted successfully!
                <?php elseif ($_GET['success'] == 'featured'): ?>
                    ✅ Featured status updated!
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($result->num_rows > 0): ?>
            <div class="properties-grid">
                <?php while ($property = $result->fetch_assoc()): ?>
                    <div class="property-card">
                        <?php if ($property['featured']): ?>
                            <div class="featured-badge">⭐ Featured</div>
                        <?php endif; ?>
                        
                        <div class="property-image">
                            <?php if ($property['primary_image']): ?>
                                <img src="<?php echo UPLOAD_URL . $property['primary_image']; ?>" alt="Property">
                            <?php else: ?>
                                🏠
                            <?php endif; ?>
                        </div>
                        
                        <div class="property-content">
                            <div class="property-title"><?php echo htmlspecialchars($property['title']); ?></div>
                            
                            <div class="property-badges">
                                <span class="badge badge-type"><?php echo $property['property_type']; ?></span>
                                <span class="badge badge-transaction"><?php echo $property['transaction_type']; ?></span>
                            </div>
                            
                            <div class="property-price">$<?php echo number_format($property['price'], 2); ?></div>
                            
                            <div class="property-info">
                                <div class="info-item">
                                    <strong>📍</strong> <?php echo htmlspecialchars($property['city']); ?>
                                </div>
                                <div class="info-item">
                                    <strong>📏</strong> <?php echo $property['size']; ?> sqm
                                </div>
                                <?php if ($property['bedrooms']): ?>
                                <div class="info-item">
                                    <strong>🛏️</strong> <?php echo $property['bedrooms']; ?> Beds
                                </div>
                                <?php endif; ?>
                                <?php if ($property['bathrooms']): ?>
                                <div class="info-item">
                                    <strong>🚿</strong> <?php echo $property['bathrooms']; ?> Baths
                                </div>
                                <?php endif; ?>
                                <div class="info-item">
                                    <strong>📷</strong> <?php echo $property['image_count']; ?> Photos
                                </div>
                                <div class="info-item">
                                    <strong>📅</strong> <?php echo date('M d, Y', strtotime($property['created_at'])); ?>
                                </div>
                            </div>
                            
                            <div class="action-buttons">
                                <a href="view-property.php?id=<?php echo $property['id']; ?>" class="btn btn-view">
                                    👁️ View
                                </a>
                                <a href="?toggle_feature=<?php echo $property['id']; ?>" class="btn btn-feature">
                                    <?php echo $property['featured'] ? '⭐ Unfeature' : '⭐ Feature'; ?>
                                </a>
                                <a href="edit-property.php?id=<?php echo $property['id']; ?>" class="btn btn-edit">
                                    ✏️ Edit
                                </a>
                                <a href="?mark_sold=<?php echo $property['id']; ?>" 
                                   class="btn btn-sold"
                                   onclick="return confirm('Mark this property as SOLD?')">
                                    ✅ Mark Sold
                                </a>
                                <a href="?mark_rented=<?php echo $property['id']; ?>" 
                                   class="btn btn-rented"
                                   onclick="return confirm('Mark this property as RENTED?')">
                                    ✅ Mark Rented
                                </a>
                                <a href="?delete=<?php echo $property['id']; ?>" 
                                   class="btn btn-delete"
                                   onclick="return confirm('Are you sure you want to DELETE this property? This cannot be undone!')">
                                    🗑️ Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🏘️</div>
                <div class="empty-text">No active properties yet. Approve some pending submissions!</div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>