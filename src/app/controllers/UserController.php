<?php
namespace app\controllers;

use app\framework\acl;
use app\framework\system\view\MenuGroup;

#[MenuGroup('@profile', 'Profile page')]
class UserController extends acl\UserController {}