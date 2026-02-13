<?php

require(__DIR__ . "/../../config.php");

foreach ($blackmu['eventTimers'] as $eventKey => $event) {
    $intervals = array();
    if (is_array($event['start'])) {
        foreach ($event['start'] as $event_time) {
            if ($event_time == '00:00') {
                $intervals[] = strtotime('tomorrow ' . $event_time);
            } else {
                $intervals[] = strtotime($event_time);
            }
        }
    } else {
        for ($time = strtotime($event['start']); $time < strtotime('+1 day'); $time += $event['interval'] * 3600) {
            $intervals[] = $time;
        }
    }
    sort($intervals);

    foreach ($intervals as $int) {
        if ($int >= strtotime('now')) {
            $timers[$eventKey] = date('D M d Y H:i:s', $int);
            break;
        }
    }
}

echo json_encode($timers);
