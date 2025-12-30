<?php
namespace app\controllers;

use app\framework\acl\annotations\AuthorizationRequired;
use app\framework\system\web;

#[AuthorizationRequired]
class ApiController extends web\APIController {
    
    

}