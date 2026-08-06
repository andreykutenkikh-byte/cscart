<?php

defined('BOOTSTRAP') or die('Access denied');

fn_register_hooks(
    'save_log',
    ['update_product_amount', 9000],
    ['update_product_post', 9000]
);
