<?php
require 'config.php';
redirect(!empty($_SESSION['user']) ? DASHBOARD[$_SESSION['user']['role']] : 'login.php');
