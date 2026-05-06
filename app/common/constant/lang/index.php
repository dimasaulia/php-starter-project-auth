<?php

$auth = require __DIR__ . '/auth.php';
$user = require __DIR__ . '/user.php';
$compute = require __DIR__ . '/compute.php';

return array_merge_recursive($auth, $user, $compute);
