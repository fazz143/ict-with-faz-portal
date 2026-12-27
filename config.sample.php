<?php
// Copy this file to config.php and fill in your own database settings.
// config.php is listed in .gitignore, so your password never goes to GitHub.
//
// Database settings.
// On InfinityFree, copy these four values from Control Panel > MySQL Databases.
define('DB_HOST', 'localhost');     // e.g. sql123.infinityfree.com
define('DB_NAME', 'classrec');      // e.g. if0_12345678_classrec
define('DB_USER', 'root');          // e.g. if0_12345678
define('DB_PASS', '');              // your vPanel / hosting account password

define('APP_NAME', 'ICT with Faz');
define('APP_TAGLINE', 'Your A/L ICT Partner');
define('TEACHER_NAME', 'MFF. Fazna');
define('CONTACT_PHONE', '070 000 0000');      // shown on the site
define('CONTACT_PHONE_INTL', '+94700000000'); // used for call and WhatsApp links
define('INSTAGRAM_URL', 'https://www.instagram.com/ict_with_faz/');
date_default_timezone_set('Asia/Colombo');
