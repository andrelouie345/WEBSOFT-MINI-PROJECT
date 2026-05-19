<?php
$logPath = 'C:/Users/andre/.gemini/antigravity/brain/d7486483-165e-4498-8c63-d3da81d46996/.system_generated/logs/overview.txt';
$lines = file($logPath);

foreach ($lines as $line) {
    $data = json_decode($line, true);
    if (!$data || empty($data['tool_calls'])) continue;
    
    foreach ($data['tool_calls'] as $call) {
        echo "Tool: " . $call['name'] . "\n";
    }
}
?>
