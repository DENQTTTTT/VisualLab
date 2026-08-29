<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

destroy_session();
redirect(BASE_URL . '/auth/login.php');