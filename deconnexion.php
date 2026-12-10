<?php
require __DIR__ . '/config.php';
unset($_SESSION['client_id']); session_regenerate_id(true);
redirect('index.php');
