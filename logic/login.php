<?php

require_once '../app/core/Database.php';
require_once '../app/models/Auth.php';

if (isset($_POST['login'])) {
    $db = new Database();
    $auth = new Auth($db);
    $auth->login($_POST['email'], $_POST['password']);
} else {
    header('Location: ../index.php');
    exit();
}