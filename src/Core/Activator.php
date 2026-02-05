<?php

namespace SmartDeleteManager\Core;

if (!defined('ABSPATH')) {
    exit;
}

class Activator {

    public static function activate() {
        // Future DB creation or option setting goes here.
        // V2.0 Workflow suggests dbDelta here if we had custom tables.
    }
}
