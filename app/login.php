<?php
session_start();
require_once __DIR__ . '/../classes/database.php';

$db = new Database();
$conn = $db->connect(); 
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    try {
        // ✅ ADMIN LOGIN
        $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && (password_verify($password, $admin['password']) || $password === $admin['password'])) {
            $_SESSION['role'] = 'Admin';
            $_SESSION['admin_id'] = $admin['id'];
            header("Location: adminDashboard.php");
            exit;
        }

        // ✅ PANELIST LOGIN
        // Make sure your actual table name is "panelist"
        // (Change to "panelists" if that's what you have)
        $stmt = $conn->prepare("SELECT * FROM panelist WHERE email = ? OR username = ?");
        $stmt->execute([$username, $username]);
        $panelist = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($panelist && $password === $panelist['password']) {
            $_SESSION['role'] = 'Panelist';
            $_SESSION['panelist_id'] = $panelist['panelist_id'];
            header("Location: ../panelist/dashboard.php");
            exit;
        }

        // ❌ If neither login matched
        $error = "Invalid username or password.";

    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gradient-to-br from-blue-100 via-blue-50 to-blue-200 min-h-screen flex items-center justify-center">

    <div class="bg-white shadow-2xl rounded-3xl w-full max-w-md p-10">
        <div class="flex flex-col items-center mb-8">
            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 p-5 rounded-full mb-4 shadow-lg">
                <i data-lucide="shield-check" class="w-10 h-10 text-white"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-1">Welcome</h1>
            <p class="text-gray-500 text-sm">Sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-5 flex items-center gap-2">
                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div class="relative">
                <i data-lucide="user" class="absolute left-3 top-3.5 text-gray-400 w-5 h-5"></i>
                <input type="text" name="username" placeholder="Email or Username" required
                    class="w-full border border-gray-300 rounded-lg pl-12 p-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition duration-200">
            </div>

            <div class="relative">
                <i data-lucide="lock" class="absolute left-3 top-3.5 text-gray-400 w-5 h-5"></i>
                <input type="password" name="password" placeholder="Password" required
                    class="w-full border border-gray-300 rounded-lg pl-12 p-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition duration-200">
            </div>

            <button type="submit"
                class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-3 rounded-lg font-semibold hover:from-blue-700 hover:to-indigo-700 transition duration-300 flex justify-center items-center gap-2 shadow-md">
                <i data-lucide="log-in" class="w-5 h-5"></i>
                Sign In
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-gray-500">
            © <?= date('Y') ?> System. All rights reserved.
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
