<?php
session_start();

require_once '../app/core/Database.php';
require_once '../app/models/Room.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$room = new Room($db);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        if (isset($_POST['name']) && isset($_POST['building_id'])) {
            $room->name = $_POST['name'];
            $room->building_id = $_POST['building_id'];

            if ($room->create()) {
                $_SESSION['message'] = "Salle ajoutée avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de l'ajout de la salle.";
            }
        }
        break;

    case 'update':
        if (isset($_POST['id']) && isset($_POST['name']) && isset($_POST['building_id'])) {
            $room->id = $_POST['id'];
            $room->name = $_POST['name'];
            $room->building_id = $_POST['building_id'];

            if ($room->update()) {
                $_SESSION['message'] = "Salle mise à jour avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de la mise à jour de la salle.";
            }
        }
        break;

    case 'delete':
        if (isset($_GET['id'])) {
            $room->id = $_GET['id'];

            if ($room->delete()) {
                $_SESSION['message'] = "Salle supprimée avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression de la salle.";
            }
        }
        break;

    case 'get_rooms':
        if (isset($_GET['building_id'])) {
            header('Content-Type: application/json');
            $rooms = $room->readByBuilding($_GET['building_id']);
            echo json_encode($rooms);
            exit();
        }
        break;
}

header("Location: ../views/buildings.php");
exit();