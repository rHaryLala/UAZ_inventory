<?php
session_start();

require_once '../app/core/Database.php';
require_once '../app/models/Building.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$building = new Building($db);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        if (isset($_POST['name'])) {
            $building->name = $_POST['name'];

            if ($building->create()) {
                $_SESSION['message'] = "Bâtiment ajouté avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de l'ajout du bâtiment.";
            }
        }
        break;

    case 'update':
        if (isset($_POST['id']) && isset($_POST['name'])) {
            $building->id = $_POST['id'];
            $building->name = $_POST['name'];

            if ($building->update()) {
                $_SESSION['message'] = "Bâtiment mis à jour avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de la mise à jour du bâtiment.";
            }
        }
        break;

    case 'delete':
        if (isset($_GET['id'])) {
            $building->id = $_GET['id'];
            
            // Compter les salles avant suppression pour le message
            $roomCount = $building->countRooms();

            if ($building->delete()) {
                if ($roomCount > 0) {
                    $_SESSION['message'] = "Bâtiment et ses $roomCount salle(s) supprimé(s) avec succès.";
                } else {
                    $_SESSION['message'] = "Bâtiment supprimé avec succès.";
                }
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression du bâtiment.";
            }
        }
        break;

    case 'get_room_count':
        if (isset($_GET['id'])) {
            header('Content-Type: application/json');
            $building->id = $_GET['id'];
            $roomCount = $building->countRooms();
            echo json_encode(['room_count' => $roomCount]);
            exit();
        }
        break;
}

header("Location: ../views/buildings.php");
exit();
