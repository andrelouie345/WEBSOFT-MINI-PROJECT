<?php
$logPath = 'C:/Users/andre/.gemini/antigravity/brain/e26da695-c29e-4517-9edb-9e3087b5df47/.system_generated/logs/overview.txt';
$lines = file($logPath);
$restored = [];

foreach ($lines as $line) {
    $data = json_decode($line, true);
    if (!$data || empty($data['tool_calls'])) continue;
    
    foreach ($data['tool_calls'] as $call) {
        if ($call['name'] === 'replace_file_content' || $call['name'] === 'multi_replace_file_content') {
            $args = $call['args'];
            $file = $args['TargetFile'];
            
            // If we haven't tracked this file's original content yet
            if (!isset($restored[$file])) {
                if ($call['name'] === 'replace_file_content') {
                    // This was the first edit. The target content was the original state for that block.
                    // But wait! If we replaced the ENTIRE file, TargetContent is the whole file!
                    // Let's check if the start and end lines were the whole file. 
                    // Actually, let's just log what we find to see if we can use it.
                    $restored[$file] = $args['TargetContent'];
                }
            }
        }
    }
}
print_r(array_keys($restored));
?>
