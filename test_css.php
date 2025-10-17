<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the base URL
$doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . $script_dir;
?>
<!DOCTYPE html>
<html>
<head>
    <title>CSS Test Page</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .test { padding: 20px; margin: 10px 0; border: 1px solid #ccc; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        .path { font-family: monospace; color: #666; }
    </style>
</head>
<body>
    <h1>CSS File Test</h1>
    
    <div class="test">
        <h3>Server Information:</h3>
        <p>Document Root: <span class="path"><?php echo $_SERVER['DOCUMENT_ROOT']; ?></span></p>
        <p>Base URL: <span class="path"><?php echo $base_url; ?></span></p>
    </div>
    
    <div class="test">
        <h3>Testing CSS Files:</h3>
        <p>1. <a href="<?php echo $base_url; ?>/css/styles.css" target="_blank">View styles.css</a> 
           (<?php echo file_exists($_SERVER['DOCUMENT_ROOT'] . '/websites/css/styles.css') ? 'Exists' : 'Not Found'; ?>)</p>
        
        <p>2. <a href="<?php echo $base_url; ?>/assets/css/admin.css" target="_blank">View admin.css</a> 
           (<?php echo file_exists($_SERVER['DOCUMENT_ROOT'] . '/websites/assets/css/admin.css') ? 'Exists' : 'Not Found'; ?>)</p>
    </div>
    
    <div class="test">
        <h3>Test Elements:</h3>
        <div id="styles-test" style="color: red;">This text should be red if styles.css is loaded.</div>
        <div id="admin-test" style="font-weight: bold;">This text should be bold if admin.css is loaded.</div>
    </div>
    
    <div class="test">
        <h3>Direct Links:</h3>
        <p><a href="<?php echo $base_url; ?>/admin/">Go to Admin Panel</a></p>
    </div>
</body>
</html>
