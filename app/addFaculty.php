<?php
session_start();
require_once __DIR__ . '/../classes/faculty.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$faculty = new Faculty();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $faculty->first_name = trim($_POST['first_name']);
    $faculty->last_name  = trim($_POST['last_name']);
    $faculty->email      = trim($_POST['email']);
    $faculty->department = trim($_POST['department']);
    $faculty->expertise  = trim($_POST['expertise']);

    if ($faculty->addFaculty()) {
        $message = '<div class="bg-green-100 text-green-700 border border-green-400 p-3 rounded mb-4 text-center">Faculty added successfully!</div>';
    } else {
        $message = '<div class="bg-red-100 text-red-700 border border-red-400 p-3 rounded mb-4 text-center">Failed to add faculty.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Faculty</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 ml-64 p-10">
    <h1 class="text-3xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <i data-lucide="user-plus"></i> Add New Faculty
    </h1>

    <?= $message ?>

    <form method="POST" class="bg-white shadow-md rounded-xl p-8 max-w-xl mx-auto space-y-4">
        <input type="text" name="first_name" placeholder="First Name" required class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-blue-500">
        <input type="text" name="last_name" placeholder="Last Name" required class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-blue-500">
        <input type="email" name="email" placeholder="Email" required class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-blue-500">
        <input type="text" name="department" placeholder="Department" required class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-blue-500">
        <input type="text" name="expertise" placeholder="Expertise" required class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-blue-500">

        <button type="submit" class="w-full bg-blue-600 text-white font-semibold py-3 rounded-lg hover:bg-blue-700 transition">
            Add Faculty
        </button>
    </form>
</main>


<script>lucide.createIcons();</script>
</body>
</html>
