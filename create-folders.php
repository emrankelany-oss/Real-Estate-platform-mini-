<?php
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/real-estate/uploads/properties/';

if (!file_exists($upload_dir)) {
    if (mkdir($upload_dir, 0777, true)) {
        echo "✅ Folder created successfully: " . $upload_dir;
    } else {
        echo "❌ Failed to create folder: " . $upload_dir;
    }
} else {
    echo "✅ Folder already exists: " . $upload_dir;
}

// Test write permissions
$test_file = $upload_dir . 'test.txt';
if (file_put_contents($test_file, 'test')) {
    echo "<br>✅ Write permission OK";
    unlink($test_file);
} else {
    echo "<br>❌ No write permission";
}
?>
```

---

## Run This File

Open your browser: **http://localhost/real-estate/create-folders.php**

---

## What You Should See:
```
✅ Folder created successfully: C:/xampp/htdocs/real-estate/uploads/properties/
✅ Write permission OK