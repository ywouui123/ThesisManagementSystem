<?php
require 'config.php';
flash('error','Student login has been disabled. Please use a Department or Admin account.');
header('Location: login.php'); exit;