<?php
require_once '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$success = false;
$error = '';
$property_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get property details
$sql = "SELECT * FROM properties WHERE id = $property_id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header('Location: dashboard.php');
    exit;
}

$property = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $property_type = $conn->real_escape_string($_POST['property_type']);
    $transaction_type = $conn->real_escape_string($_POST['transaction_type']);
    $price = $conn->real_escape_string($_POST['price']);
    $location = $conn->real_escape_string($_POST['location']);
    $city = $conn->real_escape_string($_POST['city']);
    $neighborhood = $conn->real_escape_string($_POST['neighborhood']);
    $size = $conn->real_escape_string($_POST['size']);
    $bedrooms = $conn->real_escape_string($_POST['bedrooms']);
    $bathrooms = $conn->real_escape_string($_POST['bathrooms']);
    $year_built = $conn->real_escape_string($_POST['year_built']);
    $property_condition = $conn->real_escape_string($_POST['property_condition']);
    $additional_notes = $conn->real_escape_string($_POST['additional_notes']);
    
    // Handle amenities
    $amenities = isset($_POST['amenities']) ? implode(', ', $_POST['amenities']) : '';
    
    // Update property
    $update_sql = "UPDATE properties SET 
                   title = '$title',
                   description = '$description',
                   property_type = '$property_type',
                   transaction_type = '$transaction_type',
                   price = '$price',
                   location = '$location',
                   city = '$city',
                   neighborhood = '$neighborhood',
                   size = '$size',
                   bedrooms = '$bedrooms',
                   bathrooms = '$bathrooms',
                   year_built = '$year_built',
                   property_condition = '$property_condition',
                   amenities = '$amenities',
                   additional_notes = '$additional_notes'
                   WHERE id = $property_id";
    
    if ($conn->query($update_sql)) {
        // Handle new image uploads
        if (!empty($_FILES['new_images']['name'][0])) {
            $upload_dir = UPLOAD_PATH;
            
            foreach ($_FILES['new_images']['name'] as $key => $filename) {
                if ($_FILES['new_images']['error'][$key] == 0) {
                    $ext = pathinfo($filename, PATHINFO_EXTENSION);
                    $new_filename = 'property_' . $property_id . '_' . time() . '_' . $key . '.' . $ext;
                    $target_file = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['new_images']['tmp_name'][$key], $target_file)) {
                        // Check if this is the first image
                        $count_result = $conn->query("SELECT COUNT(*) as count FROM property_images WHERE property_id = $property_id");
                        $is_first = ($count_result->fetch_assoc()['count'] == 0) ? 1 : 0;
                        
                        $conn->query("INSERT INTO property_images (property_id, image_path, is_primary) 
                                     VALUES ('$property_id', '$new_filename', '$is_first')");
                    }
                }
            }
        }
        
        $success = true;
        // Refresh property data
        $result = $conn->query($sql);
        $property = $result->fetch_assoc();
    } else {
        $error = "Error updating property: " . $conn->error;
    }
}

// Get property images
$images_sql = "SELECT * FROM property_images WHERE property_id = $property_id ORDER BY is_primary DESC";
$images_result = $conn->query($images_sql);

// Handle image deletion
if (isset($_GET['delete_image'])) {
    $image_id = intval($_GET['delete_image']);
    
    // Get image path
    $img_result = $conn->query("SELECT image_path FROM property_images WHERE id = $image_id");
    if ($img_result->num_rows > 0) {
        $img = $img_result->fetch_assoc();
        $file_path = UPLOAD_PATH . $img['image_path'];
        
        // Delete file
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Delete from database
        $conn->query("DELETE FROM property_images WHERE id = $image_id");
    }
    
    header("Location: edit-property.php?id=$property_id&success=image_deleted");
    exit;
}

// Handle set primary image
if (isset($_GET['set_primary'])) {
    $image_id = intval($_GET['set_primary']);
    
    // Reset all images to not primary
    $conn->query("UPDATE property_images SET is_primary = 0 WHERE property_id = $property_id");
    
    // Set selected as primary
    $conn->query("UPDATE property_images SET is_primary = 1 WHERE id = $image_id");
    
    header("Location: edit-property.php?id=$property_id&success=primary_set");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Property - Admin</title>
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
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        .form-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-section {
            margin-bottom: 40px;
            padding-bottom: 40px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-section:last-child {
            border-bottom: none;
        }
        
        .section-title {
            font-size: 22px;
            color: #667eea;
            margin-bottom: 25px;
            font-weight: 600;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        
        .required {
            color: #e74c3c;
        }
        
        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .amenities-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 10px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
        }
        
        .checkbox-item input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-right: 8px;
            cursor: pointer;
        }
        
        .checkbox-item label {
            margin: 0;
            cursor: pointer;
            font-weight: normal;
        }
        
        /* Images Section */
        .images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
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
        }
        
        .image-actions {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.8);
            padding: 10px;
            display: flex;
            gap: 5px;
            justify-content: center;
        }
        
        .img-btn {
            padding: 5px 15px;
            border: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .img-btn-primary {
            background: #ffc107;
            color: #000;
        }
        
        .img-btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .primary-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: #ffc107;
            color: #000;
            padding: 5px 15px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .file-input-wrapper {
            border: 2px dashed #667eea;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-input-wrapper:hover {
            background: #e8eaff;
            border-color: #764ba2;
        }
        
        .file-input-wrapper input[type="file"] {
            display: none;
        }
        
        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
            width: 100%;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .amenities-grid {
                grid-template-columns: 1fr;
            }
            
            .images-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>✏️ Edit Property</h1>
        <a href="<?php echo $property['status'] == 'pending' ? 'pending.php' : 'active.php'; ?>" class="back-btn">
            ← Back
        </a>
    </div>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="success-message">
                ✅ Property updated successfully!
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success']) && $_GET['success'] == 'image_deleted'): ?>
            <div class="success-message">
                ✅ Image deleted successfully!
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success']) && $_GET['success'] == 'primary_set'): ?>
            <div class="success-message">
                ✅ Primary image updated!
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-message">
                ❌ <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" enctype="multipart/form-data">
                <!-- Property Images -->
                <div class="form-section">
                    <h2 class="section-title">📷 Property Images</h2>
                    
                    <?php if ($images_result->num_rows > 0): ?>
                        <div class="images-grid">
                            <?php 
                            $images_result->data_seek(0);
                            while ($image = $images_result->fetch_assoc()): 
                            ?>
                                <div class="image-item">
                                    <?php if ($image['is_primary']): ?>
                                        <div class="primary-badge">Primary</div>
                                    <?php endif; ?>
                                    <img src="<?php echo UPLOAD_URL . $image['image_path']; ?>" alt="Property">
                                    <div class="image-actions">
                                        <?php if (!$image['is_primary']): ?>
                                        <a href="?id=<?php echo $property_id; ?>&set_primary=<?php echo $image['id']; ?>" 
                                           class="img-btn img-btn-primary"
                                           onclick="return confirm('Set as primary image?')">
                                            ⭐ Set Primary
                                        </a>
                                        <?php endif; ?>
                                        <a href="?id=<?php echo $property_id; ?>&delete_image=<?php echo $image['id']; ?>" 
                                           class="img-btn img-btn-delete"
                                           onclick="return confirm('Delete this image?')">
                                            🗑️ Delete
                                        </a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #666; margin-bottom: 20px;">No images uploaded yet.</p>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label class="form-label">Add New Images</label>
                        <div class="file-input-wrapper">
                            <input type="file" name="new_images[]" id="new_images" multiple accept="image/*">
                            <label for="new_images" style="cursor: pointer;">
                                📷 Click to select images
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Basic Information -->
                <div class="form-section">
                    <h2 class="section-title">📋 Basic Information</h2>
                    
                    <div class="form-group">
                        <label class="form-label">Property Title <span class="required">*</span></label>
                        <input type="text" name="title" class="form-input" value="<?php echo htmlspecialchars($property['title']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description <span class="required">*</span></label>
                        <textarea name="description" class="form-textarea" required><?php echo htmlspecialchars($property['description']); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Property Type <span class="required">*</span></label>
                            <select name="property_type" class="form-select" required>
                                <option value="Apartment" <?php echo $property['property_type'] == 'Apartment' ? 'selected' : ''; ?>>Apartment</option>
                                <option value="Villa" <?php echo $property['property_type'] == 'Villa' ? 'selected' : ''; ?>>Villa</option>
                                <option value="House" <?php echo $property['property_type'] == 'House' ? 'selected' : ''; ?>>House</option>
                                <option value="Land" <?php echo $property['property_type'] == 'Land' ? 'selected' : ''; ?>>Land</option>
                                <option value="Commercial Space" <?php echo $property['property_type'] == 'Commercial Space' ? 'selected' : ''; ?>>Commercial Space</option>
                                <option value="Townhouse" <?php echo $property['property_type'] == 'Townhouse' ? 'selected' : ''; ?>>Townhouse</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Transaction Type <span class="required">*</span></label>
                            <select name="transaction_type" class="form-select" required>
                                <option value="For Sale" <?php echo $property['transaction_type'] == 'For Sale' ? 'selected' : ''; ?>>For Sale</option>
                                <option value="For Rent" <?php echo $property['transaction_type'] == 'For Rent' ? 'selected' : ''; ?>>For Rent</option>
                                <option value="For Investment" <?php echo $property['transaction_type'] == 'For Investment' ? 'selected' : ''; ?>>For Investment</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Price (USD) <span class="required">*</span></label>
                        <input type="number" name="price" step="0.01" class="form-input" value="<?php echo $property['price']; ?>" required>
                    </div>
                </div>
                
                <!-- Location -->
                <div class="form-section">
                    <h2 class="section-title">📍 Location</h2>
                    
                    <div class="form-group">
                        <label class="form-label">Full Address <span class="required">*</span></label>
                        <input type="text" name="location" class="form-input" value="<?php echo htmlspecialchars($property['location']); ?>" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">City <span class="required">*</span></label>
                            <input type="text" name="city" class="form-input" value="<?php echo htmlspecialchars($property['city']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Neighborhood</label>
                            <input type="text" name="neighborhood" class="form-input" value="<?php echo htmlspecialchars($property['neighborhood']); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Property Details -->
                <div class="form-section">
                    <h2 class="section-title">🏠 Property Details</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Size (sqm) <span class="required">*</span></label>
                            <input type="number" name="size" step="0.01" class="form-input" value="<?php echo $property['size']; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Year Built</label>
                            <input type="number" name="year_built" min="1900" max="2025" class="form-input" value="<?php echo $property['year_built']; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Bedrooms</label>
                            <input type="number" name="bedrooms" min="0" class="form-input" value="<?php echo $property['bedrooms']; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Bathrooms</label>
                            <input type="number" name="bathrooms" min="0" class="form-input" value="<?php echo $property['bathrooms']; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Property Condition <span class="required">*</span></label>
                        <select name="property_condition" class="form-select" required>
                            <option value="New" <?php echo $property['property_condition'] == 'New' ? 'selected' : ''; ?>>New</option>
                            <option value="Excellent" <?php echo $property['property_condition'] == 'Excellent' ? 'selected' : ''; ?>>Excellent</option>
                            <option value="Good" <?php echo $property['property_condition'] == 'Good' ? 'selected' : ''; ?>>Good</option>
                            <option value="Needs Renovation" <?php echo $property['property_condition'] == 'Needs Renovation' ? 'selected' : ''; ?>>Needs Renovation</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Amenities</label>
                        <div class="amenities-grid">
                            <?php 
                            $current_amenities = explode(', ', $property['amenities']);
                            $all_amenities = ['Parking', 'Pool', 'Garden', 'Gym', 'Security', 'Elevator', 'Balcony', 'Central AC', 'Furnished'];
                            foreach ($all_amenities as $amenity):
                            ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" name="amenities[]" value="<?php echo $amenity; ?>" 
                                           id="<?php echo strtolower(str_replace(' ', '_', $amenity)); ?>"
                                           <?php echo in_array($amenity, $current_amenities) ? 'checked' : ''; ?>>
                                    <label for="<?php echo strtolower(str_replace(' ', '_', $amenity)); ?>"><?php echo $amenity; ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Additional Information -->
                <div class="form-section">
                    <h2 class="section-title">📝 Additional Information</h2>
                    
                    <div class="form-group">
                        <label class="form-label">Additional Notes</label>
                        <textarea name="additional_notes" class="form-textarea"><?php echo htmlspecialchars($property['additional_notes']); ?></textarea>
                    </div>
                </div>
                
                <button type="submit" class="submit-btn">💾 Save Changes</button>
            </form>
        </div>
    </div>
</body>
</html>