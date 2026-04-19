<?php
$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$dbname = 'logbook';

$conn = new mysqli($host, $db_user, $db_pass, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

/**
 * Shared utility to format raw text into clean HTML bullet points
 */
function formatAsBullets($text) {
    if (empty($text)) return '';
    $lines = explode("\n", $text);
    $html = '<ul style="margin:0; padding-left:20px; text-align:left;">';
    foreach ($lines as $line) {
        $line = trim($line);
        if (!empty($line)) {
            $line = preg_replace('/^[-*•]\s*/', '', $line);
            if (!empty($line)) {
                $html .= '<li>' . htmlspecialchars($line) . '</li>';
            }
        }
    }
    $html .= '</ul>';
    return $html;
}
?>
