<?php
// Change this ONE line when you move the site online
define('BASE_URL', 'http://localhost:8080/Cherinet-Lema-Portfolio/');

// true while developing, FALSE when online (hides technical errors from visitors)
define('DEBUG', true);

ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(E_ALL);