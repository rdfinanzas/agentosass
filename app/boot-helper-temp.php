<?php

// Start of session if not already started (only during HTTP requests, not during autoload)
if (php_sapi_name() !== 'cli' && session_status() == PHP_SESSION_NONE) {
    session_start();
}
