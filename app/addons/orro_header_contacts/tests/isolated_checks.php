<?php

$root = dirname(__DIR__, 4);
$template = file_get_contents(
    $root . '/design/themes/abt__youpitheme/templates/addons/orro_header_contacts/blocks/contacts.tpl'
);
$callback_template = file_get_contents(
    $root . '/design/themes/abt__youpitheme/templates/addons/orro_header_contacts/blocks/callback.tpl'
);
$block_schema = file_get_contents(
    $root . '/app/addons/orro_header_contacts/schemas/block_manager/blocks.post.php'
);
$styles = file_get_contents(
    $root . '/design/themes/abt__youpitheme/css/addons/orro_header_contacts/styles.less'
);

$styles_are_namespaced = true;
foreach (preg_split('/\R/', $styles) as $line) {
    $line = trim($line);
    if ($line === '' || substr($line, -1) !== '{') {
        continue;
    }

    if (
        strpos($line, '@') === 0
        || strpos($line, '&') === 0
        || strpos($line, '.orro-header-contacts') === 0
        || strpos($line, '.orro-header-callback') === 0
        || strpos($line, '.fixed-top &') === 0
    ) {
        continue;
    }

    $styles_are_namespaced = false;
    break;
}

$checks = [
    'Moscow phone is normalized' => substr_count($template, 'tel:+79296454413') === 1,
    'Novosibirsk phone is normalized' => substr_count($template, 'tel:+79137621194') === 1,
    'Khabarovsk phone is normalized' => substr_count($template, 'tel:+79141803618') === 1,
    'Callback has its own registered block type' => strpos($block_schema, "['orro_header_callback']") !== false,
    'Contacts block contains no callback popup' => strpos($template, 'common/popupbox.tpl') === false,
    'Exactly one callback popup is rendered' => substr_count($callback_template, 'common/popupbox.tpl') === 1,
    'Standard Call Requests endpoint is reused' => substr_count($callback_template, 'call_requests.request?') === 1,
    'Compact callback label is used' => strpos($callback_template, 'link_text=__("orro_header_contacts.callback_short")') !== false,
    'Call Requests availability is respected' => strpos($callback_template, '$addons.call_requests.status == "A"') !== false,
    'Phone links have accessible names' => substr_count($template, 'aria-label="{__("orro_header_contacts.call_') === 3,
    'Phone analytics goal is preserved' => substr_count($template, "'click_phone'") === 3,
    'Callback analytics goal is preserved' => substr_count($callback_template, "'shapkaobratniizvonok'") === 1,
    'Legacy responsive hiding is absent' => strpos($template, 'hidden-phone') === false
        && strpos($template, 'hidden-tablet') === false,
    'No hostname-based isolation is used' => strpos($template . $callback_template, 'location.hostname') === false,
    'Tablet contacts use a dedicated row' => strpos($styles, '(min-width: 768px) and (max-width: 960px)') !== false,
    'Mobile third office spans all columns without LESS division' => strpos($styles, 'grid-column-start: 1') !== false
        && strpos($styles, 'grid-column-end: -1') !== false
        && strpos($styles, 'grid-column: 1 / -1') === false,
    'Sticky contacts fit the fixed header' => strpos($styles, '.fixed-top &') !== false
        && strpos($styles, 'grid-template-rows: 64px') !== false,
    'Mobile layout stays compact and two by two' => strpos($styles, 'grid-template-rows: repeat(2, 44px)') !== false,
    'Keyboard focus is forced over the legacy theme reset' => substr_count($styles, 'outline: 2px solid @links !important') === 2,
    'Styles are namespaced' => $styles_are_namespaced,
];

foreach ($checks as $message => $passed) {
    if (!$passed) {
        fwrite(STDERR, "FAILED: {$message}\n");
        exit(1);
    }
}

echo "ORRO header contacts isolated checks passed.\n";
