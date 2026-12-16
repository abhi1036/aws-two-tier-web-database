<?php
// Copy to /etc/university-db.php on the web server.
// Replace placeholders there. Never commit real credentials.
// Generate admin_password_hash with PHP password_hash(); see the deployment guide.

return [
    'host' => 'DATABASE_PRIVATE_IP_OR_DNS',
    'user' => 'student_manager',
    'password' => 'REPLACE_WITH_A_UNIQUE_STRONG_DATABASE_PASSWORD',
    'admin_password_hash' => 'REPLACE_WITH_A_PASSWORD_HASH',
];
