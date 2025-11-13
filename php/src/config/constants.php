<?php

// JWT Secret Key
define('JWT_SECRET', 'b4p4k_purb4y4_k3r3n_4b1s');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRATION', 86400); // 24 hours in seconds

// Password hashing
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_HASH_COST', 12);

?>
