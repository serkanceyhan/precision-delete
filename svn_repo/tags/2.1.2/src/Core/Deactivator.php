<?php

namespace SmartDeleteManager\Core;

if (!defined('ABSPATH')) {
    exit;
}

class Deactivator {

    public static function deactivate() {
        // Cleanup transients or defined schedule events
    }
}
