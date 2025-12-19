<?php
require 'config.php';
// Clear session and redirect to login
session_unset();
session_destroy();
// Restart session for flash message
session_start();
flash('success','You have been logged out.');
header('Location: login.php'); exit;