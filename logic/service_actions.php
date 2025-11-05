<?php
session_start();

require_once '../app/core/Database.php';
require_once '../app/models/Service.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$service = new Service($db);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        if (isset($_POST['name'])) {
            $service->name = $_POST['name'];
            $service->description = $_POST['description'];
            $service->user_id = $_POST['user_id'];

            if ($service->create()) {
                $_SESSION['message'] = "Service ajouté avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de l'ajout du service.";
            }
        }
        break;

    case 'update':
        if (isset($_POST['id']) && isset($_POST['name'])) {
            $service->id = $_POST['id'];
            $service->name = $_POST['name'];
            $service->description = $_POST['description'];
            $service->user_id = $_POST['user_id'];

            if ($service->update()) {
                $_SESSION['message'] = "Service mis à jour avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de la mise à jour du service.";
            }
        }
        break;

    case 'delete':
        if (isset($_GET['id'])) {
            $service->id = $_GET['id'];

            if ($service->delete()) {
                $_SESSION['message'] = "Service supprimé avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression du service.";
            }
        }
        break;
}

header("Location: ../views/services.php");
exit();
