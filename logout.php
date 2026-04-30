<?php
require_once 'functions.php';

// Destroy session and redirect
session_destroy();
redirect('index.php');
?>