<?php
require_once 'includes/config.php';

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $owner_name = $conn->real_escape_string($_POST['owner_name']);
    $owner_phone = $conn->real_escape_string($_POST['owner_phone']);
    $owner_email = $conn->real_escape_string($_POST['owner_email']);
    $preferred_contact = $conn->real_escape_string($_POST['preferred_contact']);
    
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
    
    // Handle amenities (checkboxes)
    $amenities = isset($_POST['amenities']) ? implode(', ', $_POST['amenities']) : '';
    
    // Insert property into database
    $sql = "INSERT INTO properties (
        owner_name, owner_phone, owner_email, preferred_contact,
        title, description, property_type, transaction_type, price,
        location, city, neighborhood, size, bedrooms, bathrooms,
        year_built, property_condition, amenities, additional_notes, status
    ) VALUES (
        '$owner_name', '$owner_phone', '$owner_email', '$preferred_contact',
        '$title', '$description', '$property_type', '$transaction_type', '$price',
        '$location', '$city', '$neighborhood', '$size', '$bedrooms', '$bathrooms',
        '$year_built', '$property_condition', '$amenities', '$additional_notes', 'pending'
    )";
    
    if ($conn->query($sql)) {
        $property_id = $conn->insert_id;
        
        // Handle image uploads
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = UPLOAD_PATH;
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $is_first = true;
            foreach ($_FILES['images']['name'] as $key => $filename) {
                if ($_FILES['images']['error'][$key] == 0) {
                    $ext = pathinfo($filename, PATHINFO_EXTENSION);
                    $new_filename = 'property_' . $property_id . '_' . time() . '_' . $key . '.' . $ext;
                    $target_file = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['images']['tmp_name'][$key], $target_file)) {
                        // Insert image into database
                        $is_primary = $is_first ? 1 : 0;
                        $conn->query("INSERT INTO property_images (property_id, image_path, is_primary) 
                                     VALUES ('$property_id', '$new_filename', '$is_primary')");
                        $is_first = false;
                    }
                }
            }
        }
        
        $success = true;
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Property - Real Estate Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 32px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 16px;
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
        
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-section:last-child {
            border-bottom: none;
        }
        
        .section-title {
            color: #667eea;
            font-size: 20px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        
        .required {
            color: #e74c3c;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }
        
        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: -9999px;
        }
        
        .file-input-label {
            display: block;
            padding: 15px;
            background: #f8f9fa;
            border: 2px dashed #667eea;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-input-label:hover {
            background: #e8eaff;
            border-color: #764ba2;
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
            width: 100%;
            transition: transform 0.2s;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .amenities-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Submit Your Property</h1>
        <p class="subtitle">Fill out the form below to list your property. All submissions will be reviewed by our admin team.</p>
        
        <?php if ($success): ?>
            <div class="success-message">
                <strong>Success!</strong> Your property has been submitted and is awaiting admin approval. We will contact you soon.
            </div>
            <a href="submit-property.php" class="back-link">Submit Another Property</a>
            <br>
            <a href="index.php" class="back-link">Back to Homepage</a>
        <?php else: ?>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <strong>Error!</strong> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <!-- Contact Information Section -->
                <div class="form-section">
                    <h2 class="section-title">Your Contact Information</h2>
                    
                    <div class="form-group">
                        <label>Full Name <span class="required">*</span></label>
                        <input type="text" name="owner_name" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone Number <span class="required">*</span></label>
                            <input type="text" name="owner_phone" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Address <span class="required">*</span></label>
                            <input type="email" name="owner_email" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Preferred Contact Method <span class="required">*</span></label>
                        <select name="preferred_contact" required>
                            <option value="">Select method...</option>
                            <option value="WhatsApp">WhatsApp</option>
                            <option value="Phone Call">Phone Call</option>
                            <option value="Email">Email</option>
                        </select>
                    </div>
                </div>
                
                <!-- Property Basic Information -->
                <div class="form-section">
                    <h2 class="section-title">Property Basic Information</h2>
                    
                    <div class="form-group">
                        <label>Property Title <span class="required">*</span></label>
                        <input type="text" name="title" placeholder="e.g., Luxury 3BR Apartment in Downtown" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description <span class="required">*</span></label>
                        <textarea name="description" placeholder="Describe your property..." required></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Property Type <span class="required">*</span></label>
                            <select name="property_type" required>
                                <option value="">Select type...</option>
                                <option value="Apartment">Apartment</option>
                                <option value="Villa">Villa</option>
                                <option value="House">House</option>
                                <option value="Land">Land</option>
                                <option value="Commercial Space">Commercial Space</option>
                                <option value="Townhouse">Townhouse</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Transaction Type <span class="required">*</span></label>
                            <select name="transaction_type" required>
                                <option value="">Select type...</option>
                                <option value="For Sale">For Sale</option>
                                <option value="For Rent">For Rent</option>
                                <option value="For Investment">For Investment</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Price / Rent Amount (USD) <span class="required">*</span></label>
                        <input type="number" name="price" step="0.01" placeholder="e.g., 250000" required>
                    </div>
                </div>
                
                <!-- Location Information -->
                <div class="form-section">
                    <h2 class="section-title">Location</h2>
                    
                    <div class="form-group">
                        <label>Full Address <span class="required">*</span></label>
                        <input type="text" name="location" placeholder="Street address" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>City <span class="required">*</span></label>
                            <input type="text" name="city" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Neighborhood</label>
                            <input type="text" name="neighborhood">
                        </div>
                    </div>
                </div>
                
                <!-- Property Details -->
                <div class="form-section">
                    <h2 class="section-title">Property Details</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Size (sqm) <span class="required">*</span></label>
                            <input type="number" name="size" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Year Built</label>
                            <input type="number" name="year_built" min="1900" max="2025">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Bedrooms</label>
                            <input type="number" name="bedrooms" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label>Bathrooms</label>
                            <input type="number" name="bathrooms" min="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Property Condition <span class="required">*</span></label>
                        <select name="property_condition" required>
                            <option value="">Select condition...</option>
                            <option value="New">New</option>
                            <option value="Excellent">Excellent</option>
                            <option value="Good">Good</option>
                            <option value="Needs Renovation">Needs Renovation</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Amenities</label>
                        <div class="amenities-grid">
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Parking" id="parking">
                                <label for="parking">Parking</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Pool" id="pool">
                                <label for="pool">Pool</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Garden" id="garden">
                                <label for="garden">Garden</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Gym" id="gym">
                                <label for="gym">Gym</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Security" id="security">
                                <label for="security">Security</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Elevator" id="elevator">
                                <label for="elevator">Elevator</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Balcony" id="balcony">
                                <label for="balcony">Balcony</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Central AC" id="ac">
                                <label for="ac">Central AC</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="amenities[]" value="Furnished" id="furnished">
                                <label for="furnished">Furnished</label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Images -->
                <div class="form-section">
                    <h2 class="section-title">Property Images</h2>
                    
                    <div class="form-group">
                        <label>Upload Images (5-15 images) <span class="required">*</span></label>
                        <div class="file-input-wrapper">
                            <input type="file" name="images[]" id="images" multiple accept="image/*" required>
                            <label for="images" class="file-input-label">
                                📷 Click to select images (5-15 images)
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Additional Notes -->
                <div class="form-section">
                    <h2 class="section-title">Additional Information</h2>
                    
                    <div class="form-group">
                        <label>Additional Notes</label>
                        <textarea name="additional_notes" placeholder="Any other details you'd like to mention..."></textarea>
                    </div>
                </div>
                
                <button type="submit" class="submit-btn">Submit Property for Review</button>
            </form>
            
        <?php endif; ?>
    </div>
</body>
</html>