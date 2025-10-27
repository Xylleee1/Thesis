<?php
session_start();
require_once __DIR__ . '/../classes/database.php';

if (!isset($_SESSION['panelist_id'])) {
    header("Location: ../app/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();
$panelist_id = $_SESSION['panelist_id'];

$stmt = $conn->prepare("SELECT * FROM availability WHERE panelist_id = ?");
$stmt->execute([$panelist_id]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Availability</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<nav class="bg-blue-600 text-white p-4 flex justify-between items-center shadow-md">
  <div class="flex items-center gap-2">
    <i data-lucide="eye" class="w-6 h-6"></i>
    <h1 class="font-semibold text-lg">View Availability</h1>
  </div>
  <a href="dashboard.php" class="bg-gray-200 text-blue-700 px-3 py-1 rounded-lg hover:bg-gray-300 flex items-center gap-1">
    <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
  </a>
</nav>

<div class="p-8">
  <div class="bg-white p-6 rounded-2xl shadow-lg">
    <?php if ($records): ?>
    <table class="w-full border border-gray-200 text-sm text-left">
      <thead class="bg-blue-50">
        <tr>
          <th class="p-3 border-b">Day</th>
          <th class="p-3 border-b">Start Time</th>
          <th class="p-3 border-b">End Time</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($records as $r): ?>
        <tr class="hover:bg-gray-50">
          <td class="p-3 border-b"><?= htmlspecialchars($r['day']) ?></td>
          <td class="p-3 border-b"><?= htmlspecialchars($r['start_time']) ?></td>
          <td class="p-3 border-b"><?= htmlspecialchars($r['end_time']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
    <p class="text-gray-500">No availability found.</p>
    <?php endif; ?>
  </div>
</div>
<script>lucide.createIcons();</script>
</body>
</html>
