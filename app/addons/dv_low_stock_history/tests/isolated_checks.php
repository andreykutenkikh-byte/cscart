<?php

define('BOOTSTRAP', true);

require dirname(__DIR__) . '/func.php';

$checks = [
    ['send', true, false, 'send'],
    ['baseline', true, false, 'baseline'],
    ['resolved', true, false, 'new'],
    [null, true, false, 'new'],
    ['new', false, false, 'resolved'],
    ['send', false, false, 'resolved'],
    ['send', true, true, 'send'],
    ['new', true, true, 'baseline'],
    ['resolved', true, true, 'baseline'],
    [null, true, true, 'baseline'],
    ['send', false, true, 'resolved'],
];

foreach ($checks as $index => $check) {
    [$current_status, $eligible, $baseline, $expected] = $check;
    $actual = fn_dv_low_stock_history_decide_queue_status($current_status, $eligible, $baseline);
    if ($actual !== $expected) {
        fwrite(STDERR, sprintf(
            "Check %d failed: expected %s, got %s\n",
            $index + 1,
            $expected,
            $actual
        ));
        exit(1);
    }
}

echo "DV low stock warehouse isolated checks passed.\n";
