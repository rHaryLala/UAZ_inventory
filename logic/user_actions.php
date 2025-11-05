<?php
session_start();

require_once '../app/core/Database.php';
require_once '../app/models/User.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        if (isset($_POST['username'], $_POST['email'], $_POST['password'], $_POST['role'])) {
            $user->username = $_POST['username'];
            $user->email = $_POST['email'];
            $user->password = $_POST['password'];
            $user->role = $_POST['role'];

            if ($user->create()) {
                $_SESSION['message'] = "Utilisateur ajouté avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de l'ajout de l'utilisateur.";
            }
        }
        break;

    case 'update':
        if (isset($_POST['id'], $_POST['username'], $_POST['email'], $_POST['role'])) {
            $user->id = $_POST['id'];
            $user->username = $_POST['username'];
            $user->email = $_POST['email'];
            $user->role = $_POST['role'];
            
            // Mettre à jour le mot de passe uniquement s'il est fourni
            if (!empty($_POST['password'])) {
                $user->password = $_POST['password'];
            }

            if ($user->update()) {
                $_SESSION['message'] = "Utilisateur mis à jour avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de la mise à jour.";
            }
        }
        break;

    case 'delete':
        if (isset($_GET['id'])) {
            $user->id = $_GET['id'];

            $wasResponsable = $user->isResponsable();

            if ($user->delete()) {
                if ($wasResponsable) {
                    $_SESSION['message'] = "Utilisateur supprimé. Il a été désassigné des services dont il était responsable.";
                } else {
                    $_SESSION['message'] = "Utilisateur supprimé avec succès.";
                }
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression de l'utilisateur.";
            }
        }
        break;
}

header("Location: ../views/users.php");
exit();
