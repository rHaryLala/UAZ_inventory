<?php
session_start();

require_once '../app/core/Database.php';
require_once '../app/models/Item.php';

// Sécurité : Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    // Pour les requêtes AJAX, retourner une erreur JSON
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
        exit();
    }
    // Pour les requêtes normales, redirection
    $_SESSION['error'] = "Accès non autorisé.";
    header("Location: ../views/home.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$item = new Item($db);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_all':
        header('Content-Type: application/json');
        $stmt = $item->readAll();
        $items = $stmt->fetch_all(MYSQLI_ASSOC);
        if ($items) {
            echo json_encode(['success' => true, 'items' => $items]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Aucun article trouvé.', 'items' => []]);
        }
        exit(); // Important pour ne pas exécuter le reste du script

    case 'create':
        // Récupérer les données du formulaire
        $item->name = $_POST['name'];
        $item->quantity = $_POST['quantity'];
        $item->category_id = $_POST['category_id'];
        $item->room_id = $_POST['room_id'];
        $item->service_id = $_POST['service_id'];
        $item->brand = $_POST['brand'] ?? null;
        $item->model = $_POST['model'] ?? null;
        $item->serial_number = $_POST['serial_number'] ?? null;
        $item->color = $_POST['color'] ?? null;
        $item->status = $_POST['status'] ?? 'Bon';
        $item->description = $_POST['description'] ?? null;
        $item->acquisition_mode = $_POST['acquisition_mode'] ?? 'Achat';
        $item->type = $_POST['type'] ?? null;

        if ($item->create()) {
            $_SESSION['message'] = "Article ajouté avec succès.";
        } else {
            $_SESSION['error'] = "Erreur lors de l'ajout de l'article.";
        }
        header("Location: ../views/items.php");
        exit();

    case 'update':
        // Logique de mise à jour (à implémenter)
        $_SESSION['message'] = "Fonctionnalité de mise à jour à venir.";
        header("Location: ../views/items.php");
        exit();

    case 'delete':
        // Logique de suppression (à implémenter)
        $_SESSION['message'] = "Fonctionnalité de suppression à venir.";
        header("Location: ../views/items.php");
        exit();
}

// Redirection par défaut si aucune action AJAX n'a été traitée
header("Location: ../views/items.php");
exit();
?>
