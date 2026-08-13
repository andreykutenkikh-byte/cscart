<?php

defined('BOOTSTRAP') or die('Access denied');

$schema['orro_header_contacts'] = [
    'templates' => 'addons/orro_header_contacts/blocks/contacts.tpl',
    'wrappers'  => 'blocks/wrappers',
];

$schema['orro_header_callback'] = [
    'templates' => 'addons/orro_header_contacts/blocks/callback.tpl',
    'wrappers'  => 'blocks/wrappers',
];

return $schema;
