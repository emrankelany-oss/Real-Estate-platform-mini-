<?php
require_once 'includes/config.php';

// Get featured properties
$featured_sql = "SELECT p.*, 
                (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                FROM properties p 
                WHERE p.status = 'active' AND p.featured = 1 
                ORDER BY p.created_at DESC 
                LIMIT 6";
$featured_result = $conn->query($featured_sql);

// Get recent properties
$recent_sql = "SELECT p.*, 
               (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
               FROM properties p 
               WHERE p.status = 'active' 
               ORDER BY p.created_at DESC 
               LIMIT 8";
$recent_result = $conn->query($recent_sql);

// Get statistics
$total_properties = $conn->query("SELECT COUNT(*) as count FROM properties WHERE status = 'active'")->fetch_assoc()['count'];
$for_sale_count = $conn->query("SELECT COUNT(*) as count FROM properties WHERE status = 'active' AND transaction_type = 'For Sale'")->fetch_assoc()['count'];
$for_rent_count = $conn->query("SELECT COUNT(*) as count FROM properties WHERE status = 'active' AND transaction_type = 'For Rent'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real Estate Platform - Find Your Dream Property</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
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
        }
        
        .nav-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }
        
        .nav-links a {
            color: #333;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .nav-links a:hover {
            color: #667eea;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 100px 40px;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .hero p {
            font-size: 20px;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        
        .search-box {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 15px;
            border-radius: 50px;
            display: flex;
            gap: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        
        .search-box input,
        .search-box select {
            flex: 1;
            padding: 15px 20px;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            outline: none;
        }
        
        .search-box button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .search-box button:hover {
            transform: scale(1.05);
        }
        
        /* Stats Section */
        .stats {
            background: white;
            padding: 60px 40px;
        }
        
        .stats-container {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            text-align: center;
        }
        
        .stat-item {
            padding: 30px;
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 18px;
            color: #666;
        }
        
        /* Section Styles */
        .section {
            padding: 80px 40px;
            background: #f8f9fa;
        }
        
        .section-white {
            background: white;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title {
            font-size: 36px;
            color: #333;
            margin-bottom: 15px;
        }
        
        .section-subtitle {
            font-size: 18px;
            color: #666;
        }
        
        /* Property Cards */
        .properties-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
        }
        
        .property-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }
        
        .property-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .property-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 60px;
            position: relative;
        }
        
        .property-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .featured-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ffc107;
            color: #000;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .property-content {
            padding: 25px;
        }
        
        .property-price {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .property-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .property-location {
            color: #666;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .property-features {
            display: flex;
            gap: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .feature {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
            font-size: 14px;
        }
        
        /* Categories Section */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }
        
        .category-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .category-card:hover {
            transform: translateY(-5px);
        }
        
        .category-icon {
            font-size: 50px;
            margin-bottom: 20px;
        }
        
        .category-name {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .category-count {
            color: #666;
        }
        
        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 40px;
            text-align: center;
        }
        
        .cta-section h2 {
            font-size: 42px;
            margin-bottom: 20px;
        }
        
        .cta-section p {
            font-size: 20px;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        
        .cta-button {
            background: white;
            color: #667eea;
            padding: 18px 50px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 18px;
            font-weight: 600;
            display: inline-block;
            transition: transform 0.2s;
        }
        
        .cta-button:hover {
            transform: scale(1.05);
        }
        
        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-bottom: 20px;
        }
        
        .footer-links a {
            color: white;
            text-decoration: none;
            transition: opacity 0.3s;
        }
        
        .footer-links a:hover {
            opacity: 0.7;
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 32px;
            }
            
            .search-box {
                flex-direction: column;
                border-radius: 15px;
            }
            
            .search-box input,
            .search-box select,
            .search-box button {
                border-radius: 10px;
            }
            
            .properties-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-links {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🏠 Real Estate</div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="properties.php">Properties</a>
                <a href="submit-property.php" class="btn-submit">Submit Property</a>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero">
        <h1>Find Your Dream Property</h1>
        <p>Discover the best properties for sale, rent, and investment</p>
        
        <form action="properties.php" method="GET" class="search-box">
            <input type="text" name="search" placeholder="Search by location, city...">
            <select name="type">
                <option value="">Property Type</option>
                <option value="Apartment">Apartment</option>
                <option value="Villa">Villa</option>
                <option value="House">House</option>
                <option value="Land">Land</option>
                <option value="Commercial Space">Commercial</option>
                <option value="Townhouse">Townhouse</option>
            </select>
            <select name="transaction">
                <option value="">All Types</option>
                <option value="For Sale">For Sale</option>
                <option value="For Rent">For Rent</option>
                <option value="For Investment">For Investment</option>
            </select>
            <button type="submit">🔍 Search</button>
        </form>
    </section>
    
    <!-- Stats Section -->
    <section class="stats">
        <div class="stats-container">
            <div class="stat-item">
                <div class="stat-number"><?php echo $total_properties; ?></div>
                <div class="stat-label">Active Properties</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $for_sale_count; ?></div>
                <div class="stat-label">For Sale</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $for_rent_count; ?></div>
                <div class="stat-label">For Rent</div>
            </div>
        </div>
    </section>
    
    <!-- Featured Properties -->
    <?php if ($featured_result->num_rows > 0): ?>
    <section class="section section-white">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">⭐ Featured Properties</h2>
                <p class="section-subtitle">Handpicked properties just for you</p>
            </div>
            
            <div class="properties-grid">
                <?php while ($property = $featured_result->fetch_assoc()): ?>
                    <a href="property-detail.php?id=<?php echo $property['id']; ?>" style="text-decoration: none; color: inherit;">
                        <div class="property-card">
                            <div class="property-image">
                                <?php if ($property['primary_image']): ?>
                                    <img src="<?php echo UPLOAD_URL . $property['primary_image']; ?>" alt="Property">
                                <?php else: ?>
                                    🏠
                                <?php endif; ?>
                                <div class="featured-badge">⭐ Featured</div>
                            </div>
                            <div class="property-content">
                                <div class="property-price">$<?php echo number_format($property['price'], 0); ?></div>
                                <div class="property-title"><?php echo htmlspecialchars($property['title']); ?></div>
                                <div class="property-location">
                                    📍 <?php echo htmlspecialchars($property['city']); ?>
                                </div>
                                <div class="property-features">
                                    <?php if ($property['bedrooms']): ?>
                                    <div class="feature">🛏️ <?php echo $property['bedrooms']; ?> Beds</div>
                                    <?php endif; ?>
                                    <?php if ($property['bathrooms']): ?>
                                    <div class="feature">🚿 <?php echo $property['bathrooms']; ?> Baths</div>
                                    <?php endif; ?>
                                    <div class="feature">📏 <?php echo $property['size']; ?> sqm</div>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Browse by Category -->
    <section class="section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Browse by Category</h2>
                <p class="section-subtitle">Find properties by type</p>
            </div>
            
            <div class="categories-grid">
                <a href="properties.php?transaction=For Sale" class="category-card">
                    <div class="category-icon">🏘️</div>
                    <div class="category-name">For Sale</div>
                    <div class="category-count"><?php echo $for_sale_count; ?> Properties</div>
                </a>
                <a href="properties.php?transaction=For Rent" class="category-card">
                    <div class="category-icon">🔑</div>
                    <div class="category-name">For Rent</div>
                    <div class="category-count"><?php echo $for_rent_count; ?> Properties</div>
                </a>
                <a href="properties.php?transaction=For Investment" class="category-card">
                    <div class="category-icon">💼</div>
                    <div class="category-name">For Investment</div>
                    <div class="category-count">
                        <?php 
                        $invest_count = $conn->query("SELECT COUNT(*) as count FROM properties WHERE status = 'active' AND transaction_type = 'For Investment'")->fetch_assoc()['count'];
                        echo $invest_count; 
                        ?> Properties
                    </div>
                </a>
            </div>
        </div>
    </section>
    
    <!-- Recent Properties -->
    <section class="section section-white">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Recent Listings</h2>
                <p class="section-subtitle">Latest properties added to our platform</p>
            </div>
            
            <div class="properties-grid">
                <?php 
                $recent_result->data_seek(0); // Reset pointer
                $count = 0;
                while ($property = $recent_result->fetch_assoc()): 
                    if ($count >= 6) break;
                    $count++;
                ?>
                    <a href="property-detail.php?id=<?php echo $property['id']; ?>" style="text-decoration: none; color: inherit;">
                        <div class="property-card">
                            <div class="property-image">
                                <?php if ($property['primary_image']): ?>
                                    <img src="<?php echo UPLOAD_URL . $property['primary_image']; ?>" alt="Property">
                                <?php else: ?>
                                    🏠
                                <?php endif; ?>
                            </div>
                            <div class="property-content">
                                <div class="property-price">$<?php echo number_format($property['price'], 0); ?></div>
                                <div class="property-title"><?php echo htmlspecialchars($property['title']); ?></div>
                                <div class="property-location">
                                    📍 <?php echo htmlspecialchars($property['city']); ?>
                                </div>
                                <div class="property-features">
                                    <?php if ($property['bedrooms']): ?>
                                    <div class="feature">🛏️ <?php echo $property['bedrooms']; ?></div>
                                    <?php endif; ?>
                                    <?php if ($property['bathrooms']): ?>
                                    <div class="feature">🚿 <?php echo $property['bathrooms']; ?></div>
                                    <?php endif; ?>
                                    <div class="feature">📏 <?php echo $property['size']; ?> sqm</div>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
            
            <div style="text-align: center; margin-top: 40px;">
                <a href="properties.php" class="cta-button" style="color: white; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    View All Properties →
                </a>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="cta-section">
        <h2>Have a Property to List?</h2>
        <p>Submit your property and reach thousands of potential buyers</p>
        <a href="submit-property.php" class="cta-button">Submit Your Property</a>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-links">
            <a href="index.php">Home</a>
            <a href="properties.php">Properties</a>
            <a href="submit-property.php">Submit Property</a>
            <a href="admin/login.php">Admin</a>
        </div>
        <p>&copy; 2025 Real Estate Platform. All rights reserved.</p>
    </footer>
</body>
</html>