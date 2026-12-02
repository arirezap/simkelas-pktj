<?php
require __DIR__ . '/inc/bootstrap.php';
logout_user();
session_start();
flash('success', 'Anda telah keluar.');
redirect('login.php');
