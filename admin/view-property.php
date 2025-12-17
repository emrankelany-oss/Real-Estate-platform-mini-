<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Get property ID
$property_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get property details
$sql = "SELECT * FROM properties WHERE id = $property_id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header('Location: dashboard.php');
    exit;
}

$property = $result->fetch_assoc();

// Get property images
$images_sql = "SELECT * FROM property_images WHERE property_id = $property_id ORDER BY is_primary DESC";
$images_result = $conn->query($images_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - Admin View</title>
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
        
        .back-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 40px;
        }
        
        .property-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .property-title {
            font-size: 32px;
            color: #333;
            margin-bottom: 15px;
        }
        
        .status-badges {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .badge {
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-active {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-sold {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .badge-featured {
            background: #ffc107;
            color: #000;
        }
        
        .price-tag {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
        }
        
        .images-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .section-title {
            font-size: 22px;
            color: #333;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .image-item {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .image-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
        }
        
        .primary-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .no-images {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 18px;
        }
        
        .details-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .detail-item {
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .detail-label {
            font-size: 13px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .detail-value {
            font-size: 18px;
            color: #333;
            font-weight: 600;
        }
        
        .description-box {
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            line-height: 1.8;
            color: #333;
        }
        
        .contact-section {
            background: #fff3cd;
            padding: 25px;
            border-radius: 10px;
            border: 2px solid #ffeaa7;
        }
        
        .contact-title {
            font-size: 20px;
            color: #856404;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .contact-item {
            color: #856404;
        }
        
        .contact-label {
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .contact-value {
            font-size: 16px;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-approve {
            background: #28a745;
            color: white;
        }
        
        .btn-reject {
            background: #dc3545;
            color: white;
        }
        
        .btn-edit {
            background: #667eea;
            color: white;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 20px;
            }
            
            .images-grid {
                grid-template-columns: 1fr;
            }
            
            .details-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🏠 Property Details</h1>
        <a href="<?php echo $property['status'] == 'pending' ? 'pending.php' : 'active.php'; ?>" class="back-btn">
            ← Back
        </a>
    </div>
    
    <div class="container">
        <div class="property-header">
            <div class="property-title"><?php echo htmlspecialchars($property['title']); ?></div>
            
            <div class="status-badges">
                <span class="badge badge-<?php echo $property['status']; ?>">
                    <?php echo ucfirst($property['status']); ?>
                </span>
                <span class="badge" style="background: #e3f2fd; color: #1976d2;">
                    <?php echo $property['property_type']; ?>
                </span>
                <span class="badge" style="background: #f3e5f5; color: #7b1fa2;">
                    <?php echo $property['transaction_type']; ?>
                </span>
                <?php if ($property['featured']): ?>
                <span class="badge badge-featured">⭐ Featured</span>
                <?php endif; ?>
            </div>
            
            <div class="price-tag">$<?php echo number_format($property['price'], 2); ?></div>
        </div>
        
        <div class="images-section">
            <h2 class="section-title">📷 Property Images</h2>
            <?php if ($images_result->num_rows > 0): ?>
                <div class="images-grid">
                    <?php while ($image = $images_result->fetch_assoc()): ?>
                        <div class="image-item">
                            <?php if ($image['is_primary']): ?>
                                <div class="primary-badge">Primary</div>
                            <?php endif; ?>
                            <img src="<?php echo UPLOAD_URL . $image['image_path']; ?>" alt="Property Image">
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-images">📷 No images uploaded for this property</div>
            <?php endif; ?>
        </div>
        
        <div class="details-section">
            <h2 class="section-title">📋 Property Details</h2>
            
            <div class="details-grid">
                <div class="detail-item">
                    <div class="detail-label">📍 Location</div>
                    <div class="detail-value"><?php echo htmlspecialchars($property['city']); ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">🏘️ Neighborhood</div>
                    <div class="detail-value"><?php echo htmlspecialchars($property['neighborhood'] ?: 'N/A'); ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">📏 Size</div>
                    <div class="detail-value"><?php echo $property['size']; ?> sqm</div>
                </div>
                
                <?php if ($property['bedrooms']): ?>
                <div class="detail-item">
                    <div class="detail-label">🛏️ Bedrooms</div>
                    <div class="detail-value"><?php echo $property['bedrooms']; ?></div>
                </div>
                <?php endif; ?>
                
                <?php if ($property['bathrooms']): ?>
                <div class="detail-item">
                    <div class="detail-label">🚿 Bathrooms</div>
                    <div class="detail-value"><?php echo $property['bathrooms']; ?></div>
                </div>
                <?php endif; ?>
                
                <?php if ($property['year_built']): ?>
                <div class="detail-item">
                    <div class="detail-label">📅 Year Built</div>
                    <div class="detail-value"><?php echo $property['year_built']; ?></div>
                </div>
                <?php endif; ?>
                
                <div class="detail-item">
                    <div class="detail-label">🏗️ Condition</div>
                    <div class="detail-value"><?php echo $property['property_condition']; ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">📅 Submitted</div>
                    <div class="detail-value"><?php echo date('M d, Y', strtotime($property['created_at'])); ?></div>
                </div>
            </div>
            
            <h3 style="margin: 30px 0 15px 0; color: #333;">Description</h3>
            <div class="description-box">
                <?php echo nl2br(htmlspecialchars($property['description'])); ?>
            </div>
            
            <?php if ($property['amenities']): ?>
            <h3 style="margin: 30px 0 15px 0; color: #333;">Amenities</h3>
            <div class="description-box">
                <?php echo htmlspecialchars($property['amenities']); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($property['additional_notes']): ?>
            <h3 style="margin: 30px 0 15px 0; color: #333;">Additional Notes</h3>
            <div class="description-box">
                <?php echo nl2br(htmlspecialchars($property['additional_notes'])); ?>
            </div>
            <?php endif; ?>
            
            <h3 style="margin: 30px 0 15px 0; color: #333;">📍 Full Address</h3>
            <div class="description-box">
                <?php echo htmlspecialchars($property['location']); ?>, 
                <?php echo htmlspecialchars($property['city']); ?>
            </div>
        </div>
        
        <div class="details-section">
            <div class="contact-section">
                <div class="contact-title">👤 Owner Contact Information</div>
                <div class="contact-grid">
                    <div class="contact-item">
                        <div class="contact-label">Full Name</div>
                        <div class="contact-value"><?php echo htmlspecialchars($property['owner_name']); ?></div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-label">Phone Number</div>
                        <div class="contact-value"><?php echo htmlspecialchars($property['owner_phone']); ?></div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-label">Email Address</div>
                        <div class="contact-value"><?php echo htmlspecialchars($property['owner_email']); ?></div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-label">Preferred Contact</div>
                        <div class="contact-value"><?php echo $property['preferred_contact']; ?></div>
                    </div>
                </div>
            </div>
            
            <?php if ($property['status'] == 'pending'): ?>
            <div class="action-buttons">
                <a href="pending.php?approve=<?php echo $property['id']; ?>" 
                   class="btn btn-approve"
                   onclick="return confirm('Approve this property?')">
                    ✅ Approve Property
                </a>
                <a href="pending.php?reject=<?php echo $property['id']; ?>" 
                   class="btn btn-reject"
                   onclick="return confirm('Reject this property? This cannot be undone.')">
                    ❌ Reject Property
                </a>
            </div>
            <?php else: ?>
            <div class="action-buttons">
                <a href="edit-property.php?id=<?php echo $property['id']; ?>" class="btn btn-edit">
                    ✏️ Edit Property
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>