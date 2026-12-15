<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Activity Log Retention
    |--------------------------------------------------------------------------
    |
    | Security and session activity logs are retained for this many days.
    | The scheduled activity-log:prune command removes older entries daily.
    |
    */
    'retention_days' => (int) env('ACTIVITY_LOG_RETENTION_DAYS', 30),
];
