<?php
require 'config.php';
flash('error','Student registration is disabled. Please contact an administrator to create student records.');
header('Location: login.php'); exit; 