<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'dashboard';
$route['admin']              = 'dashboard/index';
$route['login']              = 'auth/login';
$route['logout']             = 'auth/logout';
$route['switch-turnamen']    = 'auth/switch_turnamen';
$route['log-aksi']           = 'log_aksi/index';
$route['404_override']       = '';
$route['translate_uri_dashes'] = FALSE;
