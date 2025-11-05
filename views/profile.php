<?php
require_once '../app/config.php';
require_once '../app/models/Auth.php';
Auth::check();

$userId = $_SESSION['id'] ?? null;
$username = htmlspecialchars($_SESSION['username'] ?? '');
$email = htmlspecialchars($_SESSION['email'] ?? '');

require_once '../app/core/Database.php';
require_once '../app/models/User.php';

$database = new Database();
$db = $database->getConnection();
$user_model = new User($db);

$user = $user_model->findById($userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newUsername = $_POST['username'] ?? '';
    $newEmail = $_POST['email'] ?? '';
    $newPassword = $_POST['password'] ?? '';

    // Mettre à jour le profil
    $user_model->updateProfile($userId, $newUsername, $newEmail, $newPassword);
    // Mettre à jour la session
    $_SESSION['username'] = $newUsername;
    $_SESSION['email'] = $newEmail;
    header('Location: profile.php?success=1');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier mon profil</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 min-h-screen">
    <div class="max-w-xl mx-auto mt-16 bg-white rounded-xl shadow-lg p-8">
        <h2 class="text-2xl font-bold mb-6 text-gray-900">Modifier mon profil</h2>
        <?php if (isset($_GET['success'])): ?>
            <div class="mb-4 text-green-600">Profil mis à jour avec succès.</div>
        <?php endif; ?>
        <form method="POST" class="space-y-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Nom d'utilisateur</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 transition-all duration-200">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 transition-all duration-200">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Nouveau mot de passe</label>
                <input type="password" name="password"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 transition-all duration-200"
                       placeholder="Laisser vide pour ne pas changer">
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-all duration-200">
                    Enregistrer
                </button>
            </div>
        </form>
    </div>
</body>
</html>