<?php
// Version Check Script
echo "<h1>TC Hub - Version Check</h1>";
echo "<hr>";

// Check if dashboard.php has the new code
$dashboard_content = file_get_contents(__DIR__ . '/dashboard.php');

if (strpos($dashboard_content, 'upload-toggle-buttons') !== false) {
    echo "<h2 style='color: green;'>✅ DASHBOARD.PHP IS UPDATED!</h2>";
    echo "<p>The dashboard.php file contains the new toggle buttons code.</p>";
} else {
    echo "<h2 style='color: red;'>❌ DASHBOARD.PHP IS OLD!</h2>";
    echo "<p>The dashboard.php file does NOT contain the new toggle buttons code.</p>";
}

echo "<hr>";

// Check if dashboard.css has the new code
$css_content = file_get_contents(__DIR__ . '/css/dashboard.css');

if (strpos($css_content, 'upload-toggle-buttons') !== false) {
    echo "<h2 style='color: green;'>✅ DASHBOARD.CSS IS UPDATED!</h2>";
    echo "<p>The dashboard.css file contains the new toggle buttons styles.</p>";
} else {
    echo "<h2 style='color: red;'>❌ DASHBOARD.CSS IS OLD!</h2>";
    echo "<p>The dashboard.css file does NOT contain the new toggle buttons styles.</p>";
}

echo "<hr>";

// Check if dashboard.js has the new code
$js_content = file_get_contents(__DIR__ . '/js/dashboard.js');

if (strpos($js_content, 'toggleImageMode') !== false) {
    echo "<h2 style='color: green;'>✅ DASHBOARD.JS IS UPDATED!</h2>";
    echo "<p>The dashboard.js file contains the new toggle functions.</p>";
} else {
    echo "<h2 style='color: red;'>❌ DASHBOARD.JS IS OLD!</h2>";
    echo "<p>The dashboard.js file does NOT contain the new toggle functions.</p>";
}

echo "<hr>";

// Check if upload.php has the new code
$upload_content = file_get_contents(__DIR__ . '/api/upload.php');

if (strpos($upload_content, 'thumbnail_url') !== false) {
    echo "<h2 style='color: green;'>✅ UPLOAD.PHP IS UPDATED!</h2>";
    echo "<p>The upload.php file contains the new URL support code.</p>";
} else {
    echo "<h2 style='color: red;'>❌ UPLOAD.PHP IS OLD!</h2>";
    echo "<p>The upload.php file does NOT contain the new URL support code.</p>";
}

echo "<hr>";
echo "<h3>File Locations:</h3>";
echo "<ul>";
echo "<li>Dashboard: " . __DIR__ . "/dashboard.php</li>";
echo "<li>CSS: " . __DIR__ . "/css/dashboard.css</li>";
echo "<li>JS: " . __DIR__ . "/js/dashboard.js</li>";
echo "<li>Upload API: " . __DIR__ . "/api/upload.php</li>";
echo "</ul>";

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<p>If any files show as OLD, you need to copy them to XAMPP again.</p>";
echo "<p>If all files show as UPDATED, clear your browser cache and hard refresh (Ctrl+F5).</p>";
?>
