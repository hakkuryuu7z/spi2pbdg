<?php
require_once __DIR__ . '/includes/whitelist_helper.php';

if (!function_exists('get_client_ip')) {
    function get_client_ip(): string
    {
        return whitelist_get_client_ip();
    }
}

$visitor_ip = whitelist_get_client_ip();
whitelist_guard('general', true, false);
