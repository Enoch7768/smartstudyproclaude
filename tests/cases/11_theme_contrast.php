<?php

T::group('Theme contrast: light, dark and admin controls');
$root = dirname(__DIR__, 2);
$app = (string) file_get_contents($root . '/public/assets/css/app.css');
$mentor = (string) file_get_contents($root . '/public/assets/css/mentor.css');
