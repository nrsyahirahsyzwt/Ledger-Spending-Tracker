<?php
function getUserInitial($name) {
    if (empty($name)) return '?';
    return strtoupper(substr($name, 0, 1));
}

function formatAmount($amount, $currency = '$') {
    return $currency . ' ' . number_format($amount, 2);
}

function calculatePercentage($value, $total) {
    if ($total <= 0) return 0;
    return min(100, ($value / $total) * 100);
}

function getCategoryColor($category) {
    $colors = [
        'Essentials' => '#1a1a1a',
        'Food & Dining' => '#3a3a3a',
        'Transportation' => '#5c4e42',
        'Entertainment' => '#8b7a6b',
        'Shopping' => '#b8aa9c',
        'Health' => '#d4c9bc',
        'Education' => '#c4b9ab',
        'Other' => '#9b8a7c'
    ];
    
    return $colors[$category] ?? '#8b7a6b';
}

function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function getMonthOptions($selected = null) {
    $options = [];
    for ($i = 0; $i < 12; $i++) {
        $time = strtotime("-$i months");
        $value = date('Y-m', $time);
        $label = date('F Y', $time);
        $options[] = [
            'value' => $value,
            'label' => $label,
            'selected' => ($selected == $value)
        ];
    }
    return $options;
}

function truncateText($text, $length = 50) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
    
    return date('M j, Y', $time);
}

function randomHexColor() {
    $colors = ['#1a1a1a', '#3a3a3a', '#5c4e42', '#8b7a6b', '#b8aa9c', '#d4c9bc'];
    return $colors[array_rand($colors)];
}
?>