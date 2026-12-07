<?php
declare(strict_types=1);

use SongKEdu\QuanTriTaiKhoan\Auth\Controllers\LoginController;
use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf;

$login = new LoginController($auth);
$router->add('GET', '/login', $login->show(...));
$router->add('POST', '/login', $login->submit(...), [Csrf::verify(...)]);
$router->add('POST', '/logout', $login->logout(...), [$authenticated, Csrf::verify(...)]);

$password = new \SongKEdu\QuanTriTaiKhoan\Auth\Controllers\PasswordController($auth,$queries,$passwords);
$router->add('GET','/account/password',$password->show(...),[$authenticated]);
$router->add('POST','/account/password',$password->save(...),[$authenticated,Csrf::verify(...)]);
