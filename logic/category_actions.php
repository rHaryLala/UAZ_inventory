<?php
session_start();

require_once '../app/core/Database.php';
require_once '../app/models/Category.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$category = new Category($db);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        if (isset($_POST['name'], $_POST['description'])) {
            $category->name = htmlspecialchars($_POST['name']);
            $category->description = htmlspecialchars($_POST['description']);

            if ($category->create()) {
                $_SESSION['message'] = "Catégorie ajoutée avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de l'ajout de la catégorie.";
            }
        }
        break;

    case 'update':
        if (isset($_POST['id'], $_POST['name'], $_POST['description'])) {
            $category->id = $_POST['id'];
            $category->name = htmlspecialchars($_POST['name']);
            $category->description = htmlspecialchars($_POST['description']);

            if ($category->update()) {
                $_SESSION['message'] = "Catégorie mise à jour avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de la mise à jour de la catégorie.";
            }
        }
        break;

    case 'delete':
        if (isset($_GET['id'])) {
            $category->id = $_GET['id'];
            if ($category->delete()) {
                $_SESSION['message'] = "Catégorie supprimée avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression de la catégorie.";
            }
        }
        break;
}

header("Location: ../views/categories.php");
exit();
