<?php
function getCycleData($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT last_period, cycle_length, period_length FROM cycle_settings WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        return $result->fetch_assoc();
    } else {
        return null;
    }
}

function logPeriod($user_id, $start_date, $flow, $symptoms) {
    global $conn;
    
    $cycle_data = getCycleData($user_id);
    $period_length = $cycle_data ? $cycle_data['period_length'] : 5;
    
    $end_date = date('Y-m-d', strtotime($start_date . ' + ' . ($period_length - 1) . ' days'));
    
    $stmt = $conn->prepare("INSERT INTO period_logs (user_id, start_date, end_date, flow, symptoms) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $start_date, $end_date, $flow, $symptoms);
    
    if ($stmt->execute()) {
        $update = $conn->prepare("UPDATE cycle_settings SET last_period = ? WHERE user_id = ?");
        $update->bind_param("si", $start_date, $user_id);
        $update->execute();
        
        return true;
    } else {
        return false;
    }
}

function getPeriodHistory($user_id, $limit = 12) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id, start_date, end_date, flow, symptoms FROM period_logs 
                           WHERE user_id = ? ORDER BY start_date DESC LIMIT ?");
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $periods = [];
    while ($row = $result->fetch_assoc()) {
        $periods[] = $row;
    }
    
    return $periods;
}

function calculateCyclePhases($last_period, $cycle_length, $period_length) {
    $today = new DateTime();
    $last_period_date = new DateTime($last_period);
    
    $days_since_last_period = $today->diff($last_period_date)->days;
    
    $current_cycle_day = ($days_since_last_period % $cycle_length) + 1;
    
    $next_period = clone $last_period_date;
    $next_period->add(new DateInterval("P{$cycle_length}D"));
    
    while ($next_period < $today) {
        $next_period->add(new DateInterval("P{$cycle_length}D"));
    }
    
    $ovulation_date = clone $next_period;
    $ovulation_date->sub(new DateInterval("P14D"));
    
    $fertile_window_start = clone $ovulation_date;
    $fertile_window_start->sub(new DateInterval("P5D"));
    
    $days_until_next_period = $today->diff($next_period)->days;
    
    return [
        "current_cycle_day" => $current_cycle_day,
        "next_period" => $next_period->format("Y-m-d"),
        "ovulation_date" => $ovulation_date->format("Y-m-d"),
        "fertile_window_start" => $fertile_window_start->format("Y-m-d"),
        "days_until_next_period" => $days_until_next_period,
        "is_period" => $current_cycle_day <= $period_length,
        "is_ovulation" => $today->format("Y-m-d") === $ovulation_date->format("Y-m-d"),
        "is_fertile" => $today >= $fertile_window_start && $today <= $ovulation_date,
    ];
}
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>
