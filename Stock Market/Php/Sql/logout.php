<?php
/**
 * StockVault - User Logout API
 * POST /php/logout.php
 */

require_once 'config.php';

startSession();

// Destroy session
session_unset();
session_destroy();

jsonResponse(['success' => true, 'message' => 'Logged out successfully']);