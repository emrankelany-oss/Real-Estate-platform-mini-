<?php
require_once 'includes/config.php';

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$type = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : '';
$transaction = isset($_GET['transaction']) ? $conn->real_escape_string($_GET['transaction']) : '';
$min_price = isset($_GET['min_price']) ? intval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? intval($_GET['max_price']) : 0;
$bedrooms = isset($_GET['bedrooms']) ? intval($_GET['bedrooms']) : 0;

// Build SQL query
$sql = "SELECT p.*, 
        (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM properties p 
        WHERE p.status = 'active'";

if (!empty($search)) {
    $sql .= " AND (p.title LIKE '%$search%' OR p.city LIKE '%$search%' OR p.location LIKE '%$search%' OR p.description LIKE '%$search%')";
}

if (!empty($type)) {
    $sql .= " AND p.property_type = '$type'";
}

if (!empty($transaction)) {
    $sql .= " AND p.transaction_type = '$transaction'";
}

if ($min_price > 0) {
    $sql .= " AND p.price >= $min_price";
}

if ($max_price > 0) {
    $sql .= " AND p.price <= $max_price";
}

if ($bedrooms > 0) {
    $sql .= " AND p.bedrooms >= $bedrooms";
}

$sql .= " ORDER BY p.featured DESC, p.created_at DESC";

$result = $conn->query($sql);
$total_results = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Properties - Real Estate Platform</title>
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
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 40px;
            text-align: center;
        }
        
        .page-header h1 {
            font-size: 42px;
            margin-bottom: 10px;
        }
        
        .page-header p {
            font-size: 18px;
            opacity: 0.9;
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 40px;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 40px;
        }
        
        /* Filters Sidebar */
        .filters-sidebar {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .filters-title {
            font-size: 22px;
            color: #333;
            margin-bottom: 25px;
            font-weight: 600;
        }
        
        .filter-group {
            margin-bottom: 25px;
        }
        
        .filter-label {
            display: block;
            font-size: 14px;
            color: #666;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .filter-input,
        .filter-select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s;
        }
        
        .filter-input:focus,
        .filter-select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .filter-button {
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
        
        .filter-button:hover {
            transform: translateY(-2px);
        }
        
        .clear-filters {
            width: 100%;
            padding: 12px;
            background: #f0f0f0;
            color: #333;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            min-height: 500px;
        }
        
        .results-header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .results-count {
            font-size: 18px;
            color: #333;
            font-weight: 600;
        }
        
        /* Properties Grid */
        .properties-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
        }
        
        .property-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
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
        
        .transaction-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(255,255,255,0.95);
            color: #667eea;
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
            line-height: 1.4;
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
            flex-wrap: wrap;
        }
        
        .feature {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
            font-size: 14px;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 15px;
        }
        
        .empty-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .empty-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .empty-text {
            color: #666;
            font-size: 16px;
            margin-bottom: 30px;
        }
        
        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            padding: 40px;
            text-align: center;
            margin-top: 60px;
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
        
        @media (max-width: 1024px) {
            .container {
                grid-template-columns: 1fr;
            }
            
            .filters-sidebar {
                position: static;
            }
        }
        
        @media (max-width: 768px) {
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
            <a href="index.php" class="logo">🏠 Real Estate</a>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="properties.php">Properties</a>
                <a href="submit-property.php" class="btn-submit">Submit Property</a>
            </div>
        </div>
    </nav>
    
    <!-- Page Header -->
    <div class="page-header">
        <h1>Browse Properties</h1>
        <p>Find your perfect property from our listings</p>
    </div>
    
    <!-- Main Container -->
    <div class="container">
        <!-- Filters Sidebar -->
        <aside class="filters-sidebar">
            <h2 class="filters-title">🔍 Filter Properties</h2>
            
            <form method="GET" action="properties.php">
                <div class="filter-group">
                    <label class="filter-label">Search Keywords</label>
                    <input type="text" name="search" class="filter-input" 
                           placeholder="City, location..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Property Type</label>
                    <select name="type" class="filter-select">
                        <option value="">All Types</option>
                        <option value="Apartment" <?php echo $type == 'Apartment' ? 'selected' : ''; ?>>Apartment</option>
                        <option value="Villa" <?php echo $type == 'Villa' ? 'selected' : ''; ?>>Villa</option>
                        <option value="House" <?php echo $type == 'House' ? 'selected' : ''; ?>>House</option>
                        <option value="Land" <?php echo $type == 'Land' ? 'selected' : ''; ?>>Land</option>
                        <option value="Commercial Space" <?php echo $type == 'Commercial Space' ? 'selected' : ''; ?>>Commercial Space</option>
                        <option value="Townhouse" <?php echo $type == 'Townhouse' ? 'selected' : ''; ?>>Townhouse</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Transaction Type</label>
                    <select name="transaction" class="filter-select">
                        <option value="">All Types</option>
                        <option value="For Sale" <?php echo $transaction == 'For Sale' ? 'selected' : ''; ?>>For Sale</option>
                        <option value="For Rent" <?php echo $transaction == 'For Rent' ? 'selected' : ''; ?>>For Rent</option>
                        <option value="For Investment" <?php echo $transaction == 'For Investment' ? 'selected' : ''; ?>>For Investment</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Min Price ($)</label>
                    <input type="number" name="min_price" class="filter-input" 
                           placeholder="0" 
                           value="<?php echo $min_price > 0 ? $min_price : ''; ?>">
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Max Price ($)</label>
                    <input type="number" name="max_price" class="filter-input" 
                           placeholder="Any" 
                           value="<?php echo $max_price > 0 ? $max_price : ''; ?>">
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Min Bedrooms</label>
                    <select name="bedrooms" class="filter-select">
                        <option value="0">Any</option>
                        <option value="1" <?php echo $bedrooms == 1 ? 'selected' : ''; ?>>1+</option>
                        <option value="2" <?php echo $bedrooms == 2 ? 'selected' : ''; ?>>2+</option>
                        <option value="3" <?php echo $bedrooms == 3 ? 'selected' : ''; ?>>3+</option>
                        <option value="4" <?php echo $bedrooms == 4 ? 'selected' : ''; ?>>4+</option>
                        <option value="5" <?php echo $bedrooms == 5 ? 'selected' : ''; ?>>5+</option>
                    </select>
                </div>
                
                <button type="submit" class="filter-button">Apply Filters</button>
                <a href="properties.php" class="clear-filters">Clear All Filters</a>
            </form>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="results-header">
                <div class="results-count">
                    📊 Found <?php echo $total_results; ?> Properties
                </div>
            </div>
            
            <?php if ($result->num_rows > 0): ?>
                <div class="properties-grid">
                    <?php while ($property = $result->fetch_assoc()): ?>
                        <a href="property-detail.php?id=<?php echo $property['id']; ?>" class="property-card">
                            <div class="property-image">
                                <?php if ($property['primary_image']): ?>
                                    <img src="<?php echo UPLOAD_URL . $property['primary_image']; ?>" alt="Property">
                                <?php else: ?>
                                    🏠
                                <?php endif; ?>
                                
                                <?php if ($property['featured']): ?>
                                    <div class="featured-badge">⭐ Featured</div>
                                <?php endif; ?>
                                
                                <div class="transaction-badge"><?php echo $property['transaction_type']; ?></div>
                            </div>
                            <div class="property-content">
                                <div class="property-price">$<?php echo number_format($property['price'], 0); ?></div>
                                <div class="property-title"><?php echo htmlspecialchars($property['title']); ?></div>
                                <div class="property-location">
                                    📍 <?php echo htmlspecialchars($property['city']); ?>, <?php echo htmlspecialchars($property['neighborhood'] ?: 'N/A'); ?>
                                </div>
                                <div class="property-features">
                                    <div class="feature">🏢 <?php echo $property['property_type']; ?></div>
                                    <?php if ($property['bedrooms']): ?>
                                    <div class="feature">🛏️ <?php echo $property['bedrooms']; ?> Beds</div>
                                    <?php endif; ?>
                                    <?php if ($property['bathrooms']): ?>
                                    <div class="feature">🚿 <?php echo $property['bathrooms']; ?> Baths</div>
                                    <?php endif; ?>
                                    <div class="feature">📏 <?php echo $property['size']; ?> sqm</div>
                                </div>
                            </div>
                        </a>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🔍</div>
                    <h2 class="empty-title">No Properties Found</h2>
                    <p class="empty-text">Try adjusting your filters or search criteria</p>
                    <a href="properties.php" class="filter-button" style="max-width: 200px; margin: 0 auto; display: block; text-decoration: none;">
                        View All Properties
                    </a>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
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