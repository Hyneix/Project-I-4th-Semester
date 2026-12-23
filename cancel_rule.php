<?php
// Used by both the user side and the admin side.
// A booking can be cancelled only if check-in is MORE than this many days away.
$cancel_limit_days = 3;

function can_cancel($check_in_date)
{
    global $cancel_limit_days;
    date_default_timezone_set('Asia/Kathmandu');

    $days_left = (strtotime($check_in_date) - strtotime(date('Y-m-d'))) / 86400;

    return $days_left > $cancel_limit_days;
}
