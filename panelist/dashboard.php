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

$stmt = $conn->prepare("SELECT * FROM panelist WHERE panelist_id = ?");
$stmt->execute([$panelist_id]);
$panelist = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("
    SELECT 
        a.assignment_id,
        a.role,
        a.assigned_date,
        tg.group_id,
        tg.leader_name,
        tg.course,
        tg.status as group_status,
        t.title as thesis_title,
        CONCAT(adv.first_name, ' ', adv.last_name) as adviser_name,
        s.schedule_id,
        s.date as defense_date,
        s.time as defense_time,
        s.end_time,
        s.defense_type,
        s.status as schedule_status,
        r.name as room_name,
        r.mode as room_mode
    FROM assignment a
    INNER JOIN thesis_group tg ON a.group_id = tg.group_id
    LEFT JOIN thesis t ON tg.group_id = t.group_id
    LEFT JOIN faculty adv ON t.adviser_id = adv.panelist_id
    LEFT JOIN schedule s ON tg.group_id = s.group_id
    LEFT JOIN rooms r ON s.room_id = r.room_id
    WHERE a.panelist_id = ?
    ORDER BY s.date DESC, tg.group_id DESC
");
$stmt->execute([$panelist_id]);
$assigned_groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT a.group_id) as total_groups,
           SUM(CASE WHEN s.status = 'Pending' THEN 1 ELSE 0 END) as pending_defenses,
           SUM(CASE WHEN s.status = 'Completed' THEN 1 ELSE 0 END) as completed_defenses
    FROM assignment a
    LEFT JOIN schedule s ON a.group_id = s.group_id
    WHERE a.panelist_id = ?
");
$stmt->execute([$panelist_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("SELECT * FROM availability WHERE panelist_id = ? ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday')");
$stmt->execute([$panelist_id]);
$availability = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Panelist Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- Navigation -->
<nav class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white p-4 shadow-lg">
  <div class="container mx-auto flex justify-between items-center">
    <div class="flex items-center gap-3">
      <i data-lucide="layout-dashboard" class="w-7 h-7"></i>
      <div>
        <h1 class="font-bold text-lg">Panelist Dashboard</h1>
        <p class="text-xs opacity-80"><?= htmlspecialchars($panelist['designation'] ?? 'Panel Member') ?></p>
      </div>
    </div>
    <div class="flex items-center gap-4">
      <span class="text-sm"><?= htmlspecialchars($panelist['first_name'] . ' ' . $panelist['last_name']) ?></span>
      <a href="../app/logout.php" class="bg-white bg-opacity-20 px-4 py-2 rounded-lg hover:bg-opacity-30 transition flex items-center gap-2">
        <i data-lucide="log-out" class="w-4 h-4"></i> Logout
      </a>
    </div>
  </div>
</nav>

<div class="container mx-auto p-8 space-y-6">

  <!-- Stats Cards -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-2xl shadow-lg p-6">
      <div class="flex justify-between items-start mb-4">
        <div class="bg-white bg-opacity-30 p-3 rounded-xl">
          <i data-lucide="book-open" class="w-8 h-8"></i>
        </div>
      </div>
      <p class="text-3xl font-bold"><?= $stats['total_groups'] ?? 0 ?></p>
      <p class="text-blue-100 text-sm">Assigned Groups</p>
    </div>

    <div class="bg-gradient-to-br from-yellow-500 to-orange-500 text-white rounded-2xl shadow-lg p-6">
      <div class="flex justify-between items-start mb-4">
        <div class="bg-white bg-opacity-30 p-3 rounded-xl">
          <i data-lucide="clock" class="w-8 h-8"></i>
        </div>
      </div>
      <p class="text-3xl font-bold"><?= $stats['pending_defenses'] ?? 0 ?></p>
      <p class="text-orange-100 text-sm">Upcoming Defenses</p>
    </div>

    <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-2xl shadow-lg p-6">
      <div class="flex justify-between items-start mb-4">
        <div class="bg-white bg-opacity-30 p-3 rounded-xl">
          <i data-lucide="check-circle" class="w-8 h-8"></i>
        </div>
      </div>
      <p class="text-3xl font-bold"><?= $stats['completed_defenses'] ?? 0 ?></p>
      <p class="text-green-100 text-sm">Completed</p>
    </div>
  </div>

  <!-- Profile Card -->
  <div class="bg-white rounded-2xl shadow-lg p-6 flex items-center gap-6">
    <div class="bg-indigo-100 p-4 rounded-full">
      <i data-lucide="user-circle" class="w-12 h-12 text-indigo-600"></i>
    </div>
    <div class="flex-1">
      <h2 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($panelist['first_name'] . ' ' . $panelist['last_name']) ?></h2>
      <p class="text-gray-600"><?= htmlspecialchars($panelist['designation'] ?? 'Panelist') ?></p>
      <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($panelist['email']) ?></p>
    </div>
    <div class="flex gap-3">
      <a href="update_availability.php" class="bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 flex items-center gap-2 transition">
        <i data-lucide="edit" class="w-4 h-4"></i> Update Availability
      </a>
      <a href="view_availability.php" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 flex items-center gap-2 transition">
        <i data-lucide="eye" class="w-4 h-4"></i> View Availability
      </a>
    </div>
  </div>

  <!-- Assigned Thesis Groups -->
  <div class="bg-white rounded-2xl shadow-lg p-6">
    <h3 class="text-2xl font-bold mb-6 flex items-center gap-2 text-indigo-600">
      <i data-lucide="book-open" class="w-6 h-6"></i> My Assigned Thesis Groups
    </h3>
    
    <?php if (!empty($assigned_groups)): ?>
      <div class="space-y-4">
        <?php foreach ($assigned_groups as $group): ?>
          <div class="border-2 border-gray-200 rounded-xl p-5 hover:border-indigo-300 hover:shadow-md transition">
            <div class="flex justify-between items-start mb-4">
              <div class="flex-1">
                <div class="flex items-center gap-3 mb-2">
                  <h4 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($group['leader_name']) ?></h4>
                  <span class="px-3 py-1 rounded-full text-xs font-bold <?php 
                    echo match($group['role']) {
                      'Chair' => 'bg-blue-100 text-blue-700',
                      'Critic' => 'bg-green-100 text-green-700',
                      'Member' => 'bg-yellow-100 text-yellow-700',
                      default => 'bg-gray-100 text-gray-700'
                    };
                  ?>"><?= htmlspecialchars($group['role']) ?></span>
                  <span class="px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">
                    <?= htmlspecialchars($group['course']) ?>
                  </span>
                </div>
                <p class="text-gray-600 text-sm mb-3"><?= htmlspecialchars($group['thesis_title'] ?? 'No title provided') ?></p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                  <div class="flex items-center gap-2 text-gray-600">
                    <i data-lucide="user-check" class="w-4 h-4"></i>
                    <span><strong>Adviser:</strong> <?= htmlspecialchars($group['adviser_name'] ?? 'Not assigned') ?></span>
                  </div>
                  <div class="flex items-center gap-2 text-gray-600">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                    <span><strong>Assigned:</strong> <?= date('M d, Y', strtotime($group['assigned_date'])) ?></span>
                  </div>
                </div>
              </div>
              
              <span class="px-3 py-1 rounded-full text-xs font-semibold <?php 
                echo match($group['group_status']) {
                  'Active' => 'bg-green-100 text-green-700',
                  'Proposal' => 'bg-yellow-100 text-yellow-700',
                  'For Revision' => 'bg-orange-100 text-orange-700',
                  'Completed' => 'bg-blue-100 text-blue-700',
                  default => 'bg-gray-100 text-gray-700'
                };
              ?>"><?= htmlspecialchars($group['group_status']) ?></span>
            </div>
            
            <?php if ($group['schedule_id']): ?>
              <div class="mt-4 pt-4 border-t-2 border-gray-100">
                <div class="bg-indigo-50 rounded-lg p-4">
                  <div class="flex items-center gap-2 mb-3">
                    <i data-lucide="calendar-days" class="w-5 h-5 text-indigo-600"></i>
                    <h5 class="font-bold text-indigo-900">Defense Schedule</h5>
                    <span class="ml-auto px-2 py-1 rounded text-xs font-bold <?php 
                      echo match($group['schedule_status']) {
                        'Confirmed' => 'bg-green-600 text-white',
                        'Completed' => 'bg-blue-600 text-white',
                        'Cancelled' => 'bg-red-600 text-white',
                        default => 'bg-yellow-600 text-white'
                      };
                    ?>"><?= htmlspecialchars($group['schedule_status']) ?></span>
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
                    <div class="flex items-center gap-2">
                      <i data-lucide="calendar" class="w-4 h-4 text-indigo-600"></i>
                      <div>
                        <p class="text-xs text-gray-500">Date</p>
                        <p class="font-semibold text-gray-800"><?= date('M d, Y', strtotime($group['defense_date'])) ?></p>
                      </div>
                    </div>
                    <div class="flex items-center gap-2">
                      <i data-lucide="clock" class="w-4 h-4 text-indigo-600"></i>
                      <div>
                        <p class="text-xs text-gray-500">Time</p>
                        <p class="font-semibold text-gray-800">
                          <?= date('g:i A', strtotime($group['defense_time'])) ?>
                          <?php if ($group['end_time']): ?>
                            - <?= date('g:i A', strtotime($group['end_time'])) ?>
                          <?php endif; ?>
                        </p>
                      </div>
                    </div>
                    <div class="flex items-center gap-2">
                      <i data-lucide="map-pin" class="w-4 h-4 text-indigo-600"></i>
                      <div>
                        <p class="text-xs text-gray-500">Venue</p>
                        <p class="font-semibold text-gray-800"><?= htmlspecialchars($group['room_name'] ?? 'TBA') ?></p>
                        <?php if ($group['room_mode']): ?>
                          <p class="text-xs text-gray-500"><?= htmlspecialchars($group['room_mode']) ?></p>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                  <div class="mt-3 flex items-center gap-2">
                    <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded text-xs font-semibold">
                      <?= htmlspecialchars($group['defense_type']) ?>
                    </span>
                  </div>
                </div>
              </div>
            <?php else: ?>
              <div class="mt-4 pt-4 border-t-2 border-gray-100">
                <div class="bg-yellow-50 rounded-lg p-4 text-center">
                  <i data-lucide="calendar-x" class="w-6 h-6 mx-auto mb-2 text-yellow-600"></i>
                  <p class="text-sm text-yellow-800 font-semibold">No defense scheduled yet</p>
                  <p class="text-xs text-yellow-600 mt-1">You will be notified once the defense is scheduled</p>
                </div>
              </div>
            <?php endif; ?>
            
            <div class="mt-4 pt-4 border-t-2 border-gray-100">
              <a href="viewAssignment.php?assignment_id=<?= $group['assignment_id'] ?>" 
                 class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                <i data-lucide="eye" class="w-4 h-4"></i> View Full Details
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="text-center py-12 bg-gray-50 rounded-lg">
        <i data-lucide="inbox" class="w-16 h-16 mx-auto mb-4 text-gray-400"></i>
        <h4 class="text-lg font-semibold text-gray-700 mb-2">No Assignments Yet</h4>
        <p class="text-gray-500">You haven't been assigned to any thesis groups yet.</p>
        <p class="text-sm text-gray-400 mt-2">Check back later or contact the administrator.</p>
      </div>
    <?php endif; ?>
  </div>

  <!-- My Availability Schedule -->
  <div class="bg-white rounded-2xl shadow-lg p-6">
    <div class="flex justify-between items-center mb-4">
      <h3 class="text-xl font-bold flex items-center gap-2 text-green-600">
        <i data-lucide="calendar" class="w-5 h-5"></i> My Availability Schedule
      </h3>
      <div class="flex gap-3">
        <a href="view_availability.php" class="text-blue-600 hover:text-blue-800 flex items-center gap-1 text-sm">
          <i data-lucide="eye" class="w-4 h-4"></i> View All
        </a>
        <a href="update_availability.php" class="text-green-600 hover:text-green-800 flex items-center gap-1 text-sm">
          <i data-lucide="edit" class="w-4 h-4"></i> Update
        </a>
      </div>
    </div>

    <?php if ($availability): ?>
      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 rounded-lg text-sm">
          <thead class="bg-green-100 text-green-800 font-semibold">
            <tr>
              <th class="px-4 py-2 text-left">Day</th>
              <th class="px-4 py-2 text-left">Start Time</th>
              <th class="px-4 py-2 text-left">End Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($availability as $avail): ?>
              <tr class="border-t border-gray-100 hover:bg-green-50 transition">
                <td class="px-4 py-2"><?= htmlspecialchars($avail['day']) ?></td>
                <td class="px-4 py-2"><?= date('g:i A', strtotime($avail['start_time'])) ?></td>
                <td class="px-4 py-2"><?= date('g:i A', strtotime($avail['end_time'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="text-center py-8 bg-gray-50 rounded-lg">
        <i data-lucide="calendar-x" class="w-12 h-12 mx-auto mb-3 text-gray-400"></i>
        <p class="text-gray-600 mb-3">No availability set yet</p>
        <a href="update_availability.php" class="inline-flex items-center gap-2 bg-green-600 text-white px-5 py-2 rounded-lg hover:bg-green-700 transition">
          <i data-lucide="plus" class="w-4 h-4"></i> Set Your Availability
        </a>
      </div>
    <?php endif; ?>
  </div>

</div>

<script>lucide.createIcons();</script>
</body>
</html>
