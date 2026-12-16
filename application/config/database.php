<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$active_group = 'default';
$query_builder = TRUE;

$server_db_config = dirname(rtrim(FCPATH, '/\\')) . '/db_config.php';
$prod_db = file_exists($server_db_config) ? require $server_db_config : array();

$db['default'] = array(
	'dsn'	=> '',
	'hostname' => isset($prod_db['hostname']) ? $prod_db['hostname'] : 'localhost',
	'username' => isset($prod_db['username']) ? $prod_db['username'] : 'root',
	'password' => isset($prod_db['password']) ? $prod_db['password'] : '',
	'database' => isset($prod_db['database']) ? $prod_db['database'] : 'pencaksilat_db',
	'dbdriver' => 'mysqli',
	'dbprefix' => '',
	'pconnect' => FALSE,
	'db_debug' => (ENVIRONMENT !== 'production'),
	'cache_on' => FALSE,
	'cachedir' => '',
	'char_set' => 'utf8mb4',
	'dbcollat' => 'utf8mb4_unicode_ci',
	'swap_pre' => '',
	'encrypt' => FALSE,
	'compress' => FALSE,
	'stricton' => FALSE,
	'failover' => array(),
	'save_queries' => TRUE
);
