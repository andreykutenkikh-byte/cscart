<?php

defined('BOOTSTRAP') or die('Access denied');

fn_register_hooks(
    'get_banner_data_post',
    'delete_banners'
);
