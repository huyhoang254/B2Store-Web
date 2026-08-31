<?php
/**
 * Mark Session as Closed
 * Called when user closes browser
 */

session_start();

// Destroy the session
session_unset();
session_destroy();

// Return success (for beacon)
http_response_code(204); // No content
