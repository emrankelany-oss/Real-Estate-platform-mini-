<?php
require_once 'includes/config.php';

echo "Database connection successful!<br>";
echo "Database: " . DB_NAME . "<br>";

// Test query
$result = $conn->query("SELECT COUNT(*) as count FROM properties");
$row = $result->fetch_assoc();
echo "Properties in database: " . $row['count'];
?>
```

**Save it**, then open your browser and go to:

**http://localhost/real-estate/test.php**

---

## What You Should See:
```
Database connection successful!
Database: real_estate_db
Properties in database: 0