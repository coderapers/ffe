<?php
namespace app\framework\system\common;

enum AccessControlStage: string {
    case LOGIN = 'LOGIN';
    case REGISTRATION = 'REGISTRATION';
    case REGISTRATION_SUCCESS = 'REGISTRATION_SUCCESS';
    case CHANGE_PASSWORD = 'CHANGE_PASSWORD';
}