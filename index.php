<?php
// Always redirect to the login page; include a flag so the login page can be shown even for active sessions
header('Location: login.php?force=1'); exit;
