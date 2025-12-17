<?php
require_once 'includes/config.php';

$success = false;
$error = '';

// Get property ID
$property_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle inquiry submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $buyer_name = $conn->real_escape_string($_POST['buyer_name']);
    $buyer_phone = $conn->real_escape_string($_POST['buyer_phone']);
    $buyer_email = $conn->real_escape_string($_POST['buyer_email']);
    $message = $conn->real_escape_string($_POST['message']);
    
    $sql = "INSERT INTO inquiries (property_id, buyer_name, buyer_phone, buyer_email, message) 
            VALUES ('$property_id', '$buyer_name', '$buyer_phone', '$buyer_email', '$message')";
    
    if ($conn->query($sql)) {
        $success = true;
    } else {
        $error = "Error submitting inquiry. Please try again.";
    }
}

// Get property details
$sql = "SELECT * FROM properties WHERE id = $property_id AND status = 'active'";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header('Location: properties.php');
    exit;
}

$property = $result->fetch_assoc();

// Get property images
$images_sql = "SELECT * FROM property_images WHERE property_id = $property_id ORDER BY is_primary DESC";
$images_result = $conn->query($images_sql);

// Get similar properties
$similar_sql = "SELECT p.*, 
                (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                FROM properties p 
                WHERE p.status = 'active' 
                AND p.id != $property_id 
                AND (p.property_type = '{$property['property_type']}' OR p.city = '{$property['city']}')
                ORDER BY RAND() 
                LIMIT 3";
$similar_result = $conn->query($similar_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - Real Estate Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            line-height: 1.6;
        }
        
        /* Navigation */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 28px;
            font-weight: bold;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
        }
        
        .back-btn {
            background: #f0f0f0;
            color: #333;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.3s;
        }
        
        .back-btn:hover {
            background: #e0e0e0;
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 40px;
        }
        
        /* Main Grid */
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 40px;
        }
        
        /* Property Header */
        .property-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .badges {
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
        
        .badge-featured {
            background: #ffc107;
            color: #000;
        }
        
        .badge-type {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .badge-transaction {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .property-title {
            font-size: 36px;
            color: #333;
            margin-bottom: 15px;
            line-height: 1.3;
        }
        
        .property-location {
            font-size: 18px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 25px;
        }
        
        .property-price {
            font-size: 42px;
            font-weight: bold;
            color: #667eea;
        }
        
        /* Images Gallery */
        .images-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .main-image {
            width: 100%;
            height: 500px;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .main-image-placeholder {
            font-size: 120px;
            color: white;
        }
        
        .thumbnails {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .thumbnail {
            height: 120px;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            border: 3px solid transparent;
            transition: border-color 0.3s;
        }
        
        .thumbnail:hover {
            border-color: #667eea;
        }
        
        .thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        /* Details Section */
        .details-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .section-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .feature-item {
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            text-align: center;
        }
        
        .feature-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .feature-label {
            font-size: 13px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .feature-value {
            font-size: 18px;
            color: #333;
            font-weight: 600;
        }
        
        .description {
            color: #555;
            line-height: 1.8;
            font-size: 16px;
        }
        
        .amenities-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }
        
        .amenity-tag {
            padding: 8px 16px;
            background: #e8f5e9;
            color: #2e7d32;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* Sidebar */
        .sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        
        .contact-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .contact-title {
            font-size: 22px;
            color: #333;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            text-align: center;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            font-size: 14px;
            color: #333;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-input,
        .form-textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s;
            font-family: inherit;
        }
        
        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
        }
        
        /* Similar Properties */
        .similar-section {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .similar-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        
        .similar-card {
            background: #f8f9fa;
            border-radius: 12px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            transition: transform 0.3s;
        }
        
        .similar-card:hover {
            transform: translateY(-5px);
        }
        
        .similar-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 50px;
        }
        
        .similar-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .similar-content {
            padding: 20px;
        }
        
        .similar-price {
            font-size: 22px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 8px;
        }
        
        .similar-title {
            font-size: 16px;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .similar-location {
            font-size: 14px;
            color: #666;
        }
        
        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            padding: 40px;
            text-align: center;
            margin-top: 60px;
        }
        
        @media (max-width: 1024px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: static;
            }
        }
        
        @media (max-width: 768px) {
            .property-title {
                font-size: 28px;
            }
            
            .property-price {
                font-size: 32px;
            }
            
            .main-image {
                height: 300px;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">🏠 Real Estate</a>
            <a href="properties.php" class="back-btn">← Back to Properties</a>
        </div>
    </nav>
    
    <div class="container">
        <!-- Property Header -->
        <div class="property-header">
            <div class="badges">
                <?php if ($property['featured']): ?>
                <span class="badge badge-featured">⭐ Featured</span>
                <?php endif; ?>
                <span class="badge badge-type"><?php echo $property['property_type']; ?></span>
                <span class="badge badge-transaction"><?php echo $property['transaction_type']; ?></span>
            </div>
            
            <h1 class="property-title"><?php echo htmlspecialchars($property['title']); ?></h1>
            
            <div class="property-location">
                📍 <?php echo htmlspecialchars($property['location']); ?>, 
                <?php echo htmlspecialchars($property['city']); ?>
                <?php if ($property['neighborhood']): ?>
                    , <?php echo htmlspecialchars($property['neighborhood']); ?>
                <?php endif; ?>
            </div>
            
            <div class="property-price">$<?php echo number_format($property['price'], 2); ?></div>
        </div>
        
        <div class="main-grid">
            <!-- Left Column -->
            <div>
                <!-- Images Gallery -->
                <div class="images-section">
                    <?php 
                    $images = [];
                    while ($img = $images_result->fetch_assoc()) {
                        $images[] = $img;
                    }
                    ?>
                    
                    <?php if (count($images) > 0): ?>
                        <div class="main-image" id="mainImage">
                            <img src="<?php echo UPLOAD_URL . $images[0]['image_path']; ?>" alt="Property" id="mainImg">
                        </div>
                        
                        <?php if (count($images) > 1): ?>
                        <div class="thumbnails">
                            <?php foreach ($images as $image): ?>
                                <div class="thumbnail" onclick="changeImage('<?php echo UPLOAD_URL . $image['image_path']; ?>')">
                                    <img src="<?php echo UPLOAD_URL . $image['image_path']; ?>" alt="Thumbnail">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="main-image">
                            <div class="main-image-placeholder">🏠</div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Property Details -->
                <div class="details-section">
                    <h2 class="section-title">Property Details</h2>
                    
                    <div class="features-grid">
                        <div class="feature-item">
                            <div class="feature-icon">📏</div>
                            <div class="feature-label">Size</div>
                            <div class="feature-value"><?php echo $property['size']; ?> sqm</div>
                        </div>
                        
                        <?php if ($property['bedrooms']): ?>
                        <div class="feature-item">
                            <div class="feature-icon">🛏️</div>
                            <div class="feature-label">Bedrooms</div>
                            <div class="feature-value"><?php echo $property['bedrooms']; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($property['bathrooms']): ?>
                        <div class="feature-item">
                            <div class="feature-icon">🚿</div>
                            <div class="feature-label">Bathrooms</div>
                            <div class="feature-value"><?php echo $property['bathrooms']; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($property['year_built']): ?>
                        <div class="feature-item">
                            <div class="feature-icon">📅</div>
                            <div class="feature-label">Year Built</div>
                            <div class="feature-value"><?php echo $property['year_built']; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="feature-item">
                            <div class="feature-icon">🏗️</div>
                            <div class="feature-label">Condition</div>
                            <div class="feature-value"><?php echo $property['property_condition']; ?></div>
                        </div>
                    </div>
                    
                    <h3 style="margin: 30px 0 15px 0; font-size: 20px; color: #333;">Description</h3>
                    <div class="description">
                        <?php echo nl2br(htmlspecialchars($property['description'])); ?>
                    </div>
                    
                    <?php if ($property['amenities']): ?>
                    <h3 style="margin: 30px 0 15px 0; font-size: 20px; color: #333;">Amenities</h3>
                    <div class="amenities-list">
                        <?php 
                        $amenities = explode(', ', $property['amenities']);
                        foreach ($amenities as $amenity): 
                        ?>
                            <span class="amenity-tag">✓ <?php echo htmlspecialchars($amenity); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($property['additional_notes']): ?>
                    <h3 style="margin: 30px 0 15px 0; font-size: 20px; color: #333;">Additional Information</h3>
                    <div class="description">
                        <?php echo nl2br(htmlspecialchars($property['additional_notes'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right Sidebar -->
            <aside class="sidebar">
                <div class="contact-card">
                    <h3 class="contact-title">Contact Admin About This Property</h3>
                    
                    <?php if ($success): ?>
                        <div class="success-message">
                            ✅ Your inquiry has been submitted successfully! The admin will contact you soon.
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="error-message">
                            ❌ <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!$success): ?>
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Your Name *</label>
                            <input type="text" name="buyer_name" class="form-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Phone Number *</label>
                            <input type="text" name="buyer_phone" class="form-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="buyer_email" class="form-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Message (Optional)</label>
                            <textarea name="message" class="form-textarea" placeholder="I'm interested in this property..."></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn">📧 Send Inquiry</button>
                    </form>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
        
        <!-- Similar Properties -->
        <?php if ($similar_result->num_rows > 0): ?>
        <div class="similar-section">
            <h2 class="section-title">Similar Properties</h2>
            <div class="similar-grid">
                <?php while ($similar = $similar_result->fetch_assoc()): ?>
                    <a href="property-detail.php?id=<?php echo $similar['id']; ?>" class="similar-card">
                        <div class="similar-image">
                            <?php if ($similar['primary_image']): ?>
                                <img src="<?php echo UPLOAD_URL . $similar['primary_image']; ?>" alt="Property">
                            <?php else: ?>
                                🏠
                            <?php endif; ?>
                        </div>
                        <div class="similar-content">
                            <div class="similar-price">$<?php echo number_format($similar['price'], 0); ?></div>
                            <div class="similar-title"><?php echo htmlspecialchars($similar['title']); ?></div>
                            <div class="similar-location">📍 <?php echo htmlspecialchars($similar['city']); ?></div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Real Estate Platform. All rights reserved.</p>
    </footer>
    
    <script>
        function changeImage(imageSrc) {
            document.getElementById('mainImg').src = imageSrc;
        }
    </script>
</body>
</html>