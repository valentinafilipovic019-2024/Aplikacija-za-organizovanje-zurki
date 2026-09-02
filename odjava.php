<?php
require_once __DIR__ . '/klase/Autentikacija.php';

$auth = new Autentikacija();
$auth->izloguj();

header('Location: prijava.php');
exit;
