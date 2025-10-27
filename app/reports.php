<?php
session_start();
require_once __DIR__ . '/../classes/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();

// Get report type
$report_type = $_GET['type'] ?? 'overview';

// Overview Statistics
$overview = [
    'faculty_count' => $conn->query("SELECT COUNT(*) as c FROM faculty")->fetch()['c'],
    'group_count' => $conn->query("SELECT COUNT(*) as c FROM thesis_group")->fetch()['c'],
    'schedule_count' => $conn->query("SELECT COUNT(*) as c FROM schedule WHERE status != 'Cancelled'")->fetch()['c'],
    'completed_defenses' => $conn->query("SELECT COUNT(*) as c FROM schedule WHERE status = 'Completed'")->fetch()['c'],
    'pending_defenses' => $conn->query("SELECT COUNT(*) as c FROM schedule WHERE status = 'Pending'")->fetch()['c'],
    'evaluation_count' => $conn->query("SELECT COUNT(*) as c FROM evaluation")->fetch()['c']
];

// Panel Assignment Report
$panel_assignments = $conn->query("
    SELECT 
        CONCAT(f.first_name, ' ', f.last_name) as panelist_name,
        f.expertise,
        f.department,
        COUNT(DISTINCT a.group_id) as total_groups,
        SUM(CASE WHEN a.role = 'Chair' THEN 1 ELSE 0 END) as chair_count,
        SUM(CASE WHEN a.role = 'Critic' THEN 1 ELSE 0 END) as critic_count,
        SUM(CASE WHEN a.role = 'Member' THEN 1 ELSE 0 END) as member_count
    FROM faculty f
    LEFT JOIN assignment a ON f.panelist_id = a.panelist_id
    GROUP BY f.panelist_id
    ORDER BY total_groups DESC, f.last_name
")->fetchAll(PDO::FETCH_ASSOC);

// Schedule Report
$schedule_report = $conn->query("
    SELECT 
        s.schedule_id,
        s.date,
        s.time,
        s.defense_type,
        s.status,
        tg.leader_name,
        tg.course,
        t.title as thesis_title,
        r.name as room_name,
        GROUP_CONCAT(CONCAT(f.first_name, ' ', f.last_name, ' (', a.role, ')') SEPARATOR ', ') as panel
    FROM schedule s
    INNER JOIN thesis_group tg ON s.group_id = tg.group_id
    LEFT JOIN thesis t ON tg.group_id = t.group_id
    LEFT JOIN rooms r ON s.room_id = r.room_id
    LEFT JOIN assignment a ON s.schedule_id = a.schedule_id
    LEFT JOIN faculty f ON a.panelist_id = f.panelist_id
    WHERE s.status != 'Cancelled'
    GROUP BY s.schedule_id
    ORDER BY s.date DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Evaluation Report
$evaluation_report = $conn->query("
    SELECT 
        tg.leader_name,
        tg.course,
        AVG(e.content_score) as avg_content,
        AVG(e.presentation_score) as avg_presentation,
        AVG(e.defense_score) as avg_defense,
        AVG(e.overall_score) as avg_overall,
        COUNT(e.evaluation_id) as eval_count
    FROM thesis_group tg
    LEFT JOIN evaluation e ON tg.group_id = e.group_id
    GROUP BY tg.group_id
    HAVING eval_count > 0
    ORDER BY avg_overall DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Availability Report
$availability_report = $conn->query("
    SELECT 
        CONCAT(f.first_name, ' ', f.last_name) as panelist_name,
        f.department,
        COUNT(a.availability_id) as slot_count,
        GROUP_CONCAT(DISTINCT a.day ORDER BY FIELD(a.day, 'Monday','Tuesday','Wednesday','Thursday','Friday') SEPARATOR ', ') as days
    FROM faculty f
    LEFT JOIN availability a ON f.panelist_id = a.panelist_id
    GROUP BY f.panelist_id
    ORDER BY slot_count DESC, f.last_name
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>System Reports</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<style>
@media print {
    .no-print { display: none !important; }
    body { background: white !important; }
}
</style>
</head>
<body class="bg-gray-100 min-h-screen flex">
<aside class="no-print"><?php include 'sidebar.php'; ?></aside>
<main class="flex-1 ml-64 p-8">
<div class="no-print flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-2">
        <i data-lucide="file-text"></i> System Reports
    </h1>
    <button onclick="window.print()" class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700 flex items-center gap-2 shadow-md">
        <i data-lucide="printer"></i> Print Report
    </button>
</div>

<!-- Report Type Selector -->
<div class="no-print bg-white rounded-2xl shadow-lg p-4 mb-6">
    <div class="flex gap-2 overflow-x-auto">
        <a href="?type=overview" class="px-4 py-2 rounded-lg <?= $report_type == 'overview' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
            Overview
        </a>
        <a href="?type=panel" class="px-4 py-2 rounded-lg <?= $report_type == 'panel' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
            Panel Assignments
        </a>
        <a href="?type=schedule" class="px-4 py-2 rounded-lg <?= $report_type == 'schedule' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
            Schedules
        </a>
        <a href="?type=evaluation" class="px-4 py-2 rounded-lg <?= $report_type == 'evaluation' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
            Evaluations
        </a>
        <a href="?type=availability" class="px-4 py-2 rounded-lg <?= $report_type == 'availability' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
            Availability
        </a>
    </div>
</div>

<?php if ($report_type == 'overview'): ?>
<!-- Overview Report -->
<div class="bg-white rounded-2xl shadow-lg p-6">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">System Overview</h2>
    <p class="text-sm text-gray-500 mb-6">Generated on: <?= date('F j, Y g:i A') ?></p>
    
    <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
        <div class="bg-blue-50 border-l-4 border-blue-600 p-4 rounded-r-lg">
            <p class="text-sm text-gray-600">Total Faculty</p>
            <p class="text-3xl font-bold text-blue-600"><?= $overview['faculty_count'] ?></p>
        </div>
        <div class="bg-green-50 border-l-4 border-green-600 p-4 rounded-r-lg">
            <p class="text-sm text-gray-600">Thesis Groups</p>
            <p class="text-3xl font-bold text-green-600"><?= $overview['group_count'] ?></p>
        </div>
        <div class="bg-purple-50 border-l-4 border-purple-600 p-4 rounded-r-lg">
            <p class="text-sm text-gray-600">Total Schedules</p>
            <p class="text-3xl font-bold text-purple-600"><?= $overview['schedule_count'] ?></p>
        </div>
        <div class="bg-yellow-50 border-l-4 border-yellow-600 p-4 rounded-r-lg">
            <p class="text-sm text-gray-600">Pending Defenses</p>
            <p class="text-3xl font-bold text-yellow-600"><?= $overview['pending_defenses'] ?></p>
        </div>
        <div class="bg-indigo-50 border-l-4 border-indigo-600 p-4 rounded-r-lg">
            <p class="text-sm text-gray-600">Completed Defenses</p>
            <p class="text-3xl font-bold text-indigo-600"><?= $overview['completed_defenses'] ?></p>
        </div>
        <div class="bg-orange-50 border-l-4 border-orange-600 p-4 rounded-r-lg">
            <p class="text-sm text-gray-600">Total Evaluations</p>
            <p class="text-3xl font-bold text-orange-600"><?= $overview['evaluation_count'] ?></p>
        </div>
    </div>
</div>

<?php elseif ($report_type == 'panel'): ?>
<!-- Panel Assignment Report -->
<div class="bg-white rounded-2xl shadow-lg p-6">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Panel Assignment Report</h2>
    <p class="text-sm text-gray-500 mb-6">Generated on: <?= date('F j, Y g:i A') ?></p>
    
    <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 text-sm">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="px-4 py-3 text-left">Panelist Name</th>
                    <th class="px-4 py-3 text-left">Department</th>
                    <th class="px-4 py-3 text-left">Expertise</th>
                    <th class="px-4 py-3 text-center">Total Groups</th>
                    <th class="px-4 py-3 text-center">Chair</th>
                    <th class="px-4 py-3 text-center">Critic</th>
                    <th class="px-4 py-3 text-center">Member</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($panel_assignments as $pa): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($pa['panelist_name']) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($pa['department']) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($pa['expertise']) ?></td>
                    <td class="px-4 py-3 text-center font-bold text-blue-600"><?= $pa['total_groups'] ?></td>
                    <td class="px-4 py-3 text-center"><?= $pa['chair_count'] ?></td>
                    <td class="px-4 py-3 text-center"><?= $pa['critic_count'] ?></td>
                    <td class="px-4 py-3 text-center"><?= $pa['member_count'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($report_type == 'schedule'): ?>
<!-- Schedule Report -->
<div class="bg-white rounded-2xl shadow-lg p-6">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Defense Schedule Report</h2>
    <p class="text-sm text-gray-500 mb-6">Generated on: <?= date('F j, Y g:i A') ?></p>
    
    <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 text-sm">
            <thead class="bg-green-600 text-white">
                <tr>
                    <th class="px-4 py-3 text-left">Date</th>
                    <th class="px-4 py-3 text-left">Time</th>
                    <th class="px-4 py-3 text-left">Group Leader</th>
                    <th class="px-4 py-3 text-left">Course</th>
                    <th class="px-4 py-3 text-left">Type</th>
                    <th class="px-4 py-3 text-left">Room</th>
                    <th class="px-4 py-3 text-left">Panel</th>
                    <th class="px-4 py-3 text-left">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedule_report as $sr): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="px-4 py-3 font-semibold"><?= date('M d, Y', strtotime($sr['date'])) ?></td>
                    <td class="px-4 py-3"><?= date('g:i A', strtotime($sr['time'])) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($sr['leader_name']) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($sr['course']) ?></td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded text-xs font-semibold">
                            <?= htmlspecialchars($sr['defense_type']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3"><?= htmlspecialchars($sr['room_name'] ?? 'TBA') ?></td>
                    <td class="px-4 py-3 text-xs"><?= htmlspecialchars($sr['panel'] ?? 'Not assigned') ?></td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 rounded text-xs font-semibold <?php 
                            echo match($sr['status']) {
                                'Confirmed' => 'bg-green-100 text-green-700',
                                'Completed' => 'bg-blue-100 text-blue-700',
                                default => 'bg-yellow-100 text-yellow-700'
                            };
                        ?>"><?= htmlspecialchars($sr['status']) ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($report_type == 'evaluation'): ?>
<!-- Evaluation Report -->
<div class="bg-white rounded-2xl shadow-lg p-6">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Evaluation Summary Report</h2>
    <p class="text-sm text-gray-500 mb-6">Generated on: <?= date('F j, Y g:i A') ?></p>
    
    <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 text-sm">
            <thead class="bg-purple-600 text-white">
                <tr>
                    <th class="px-4 py-3 text-left">Group Leader</th>
                    <th class="px-4 py-3 text-left">Course</th>
                    <th class="px-4 py-3 text-center">Avg Content</th>
                    <th class="px-4 py-3 text-center">Avg Presentation</th>
                    <th class="px-4 py-3 text-center">Avg Defense</th>
                    <th class="px-4 py-3 text-center">Overall Score</th>
                    <th class="px-4 py-3 text-center">Evaluations</th>
                    <th class="px-4 py-3 text-center">Rating</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($evaluation_report as $er): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($er['leader_name']) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($er['course']) ?></td>
                    <td class="px-4 py-3 text-center"><?= number_format($er['avg_content'], 1) ?></td>
                    <td class="px-4 py-3 text-center"><?= number_format($er['avg_presentation'], 1) ?></td>
                    <td class="px-4 py-3 text-center"><?= number_format($er['avg_defense'], 1) ?></td>
                    <td class="px-4 py-3 text-center font-bold text-lg">
                        <span class="px-3 py-1 rounded-full <?= $er['avg_overall'] >= 85 ? 'bg-green-100 text-green-700' : ($er['avg_overall'] >= 75 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') ?>">
                            <?= number_format($er['avg_overall'], 2) ?>%
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center"><?= $er['eval_count'] ?></td>
                    <td class="px-4 py-3 text-center">
                        <?php 
                        $stars = $er['avg_overall'] >= 90 ? 5 : ($er['avg_overall'] >= 80 ? 4 : ($er['avg_overall'] >= 70 ? 3 : 2));
                        echo str_repeat('⭐', $stars);
                        ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="mt-6 p-4 bg-blue-50 rounded-lg">
        <h3 class="font-bold text-blue-800 mb-2">Summary Statistics</h3>
        <div class="grid grid-cols-3 gap-4 text-sm">
            <div>
                <p class="text-gray-600">Total Evaluated Groups</p>
                <p class="text-2xl font-bold text-blue-600"><?= count($evaluation_report) ?></p>
            </div>
            <div>
                <p class="text-gray-600">Average Overall Score</p>
                <p class="text-2xl font-bold text-green-600">
                    <?= count($evaluation_report) > 0 ? number_format(array_sum(array_column($evaluation_report, 'avg_overall')) / count($evaluation_report), 2) : 0 ?>%
                </p>
            </div>
            <div>
                <p class="text-gray-600">Passing Rate</p>
                <p class="text-2xl font-bold text-purple-600">
                    <?php 
                    $passing = array_filter($evaluation_report, fn($e) => $e['avg_overall'] >= 75);
                    echo count($evaluation_report) > 0 ? number_format((count($passing) / count($evaluation_report)) * 100, 1) : 0;
                    ?>%
                </p>
            </div>
        </div>
    </div>
</div>

<?php elseif ($report_type == 'availability'): ?>
<!-- Availability Report -->
<div class="bg-white rounded-2xl shadow-lg p-6">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Panelist Availability Report</h2>
    <p class="text-sm text-gray-500 mb-6">Generated on: <?= date('F j, Y g:i A') ?></p>
    
    <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 text-sm">
            <thead class="bg-orange-600 text-white">
                <tr>
                    <th class="px-4 py-3 text-left">Panelist Name</th>
                    <th class="px-4 py-3 text-left">Department</th>
                    <th class="px-4 py-3 text-center">Available Slots</th>
                    <th class="px-4 py-3 text-left">Available Days</th>
                    <th class="px-4 py-3 text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($availability_report as $ar): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($ar['panelist_name']) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($ar['department']) ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-3 py-1 rounded-full font-bold <?= $ar['slot_count'] >= 3 ? 'bg-green-100 text-green-700' : ($ar['slot_count'] > 0 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') ?>">
                            <?= $ar['slot_count'] ?>
                        </span>
                    </td>
                    <td class="px-4 py-3"><?= htmlspecialchars($ar['days'] ?: 'None set') ?></td>
                    <td class="px-4 py-3 text-center">
                        <?php if ($ar['slot_count'] >= 3): ?>
                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-semibold">Highly Available</span>
                        <?php elseif ($ar['slot_count'] > 0): ?>
                            <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded text-xs font-semibold">Limited</span>
                        <?php else: ?>
                            <span class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs font-semibold">Not Set</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="mt-6 p-4 bg-orange-50 rounded-lg">
        <h3 class="font-bold text-orange-800 mb-2">Availability Summary</h3>
        <div class="grid grid-cols-3 gap-4 text-sm">
            <div>
                <p class="text-gray-600">Total Panelists</p>
                <p class="text-2xl font-bold text-orange-600"><?= count($availability_report) ?></p>
            </div>
            <div>
                <p class="text-gray-600">With Availability Set</p>
                <p class="text-2xl font-bold text-green-600">
                    <?= count(array_filter($availability_report, fn($a) => $a['slot_count'] > 0)) ?>
                </p>
            </div>
            <div>
                <p class="text-gray-600">Without Availability</p>
                <p class="text-2xl font-bold text-red-600">
                    <?= count(array_filter($availability_report, fn($a) => $a['slot_count'] == 0)) ?>
                </p>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Export Options -->
<div class="no-print bg-white rounded-2xl shadow-lg p-6 mt-6">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2 text-gray-800">
        <i data-lucide="download"></i> Export Options
    </h2>
    <div class="flex gap-4">
        <button onclick="exportToCSV()" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 flex items-center gap-2">
            <i data-lucide="file-spreadsheet"></i> Export to CSV
        </button>
        <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 flex items-center gap-2">
            <i data-lucide="printer"></i> Print Report
        </button>
    </div>
</div>

</main>

<script>
lucide.createIcons();

function exportToCSV() {
    const table = document.querySelector('table');
    if (!table) {
        alert('No data to export');
        return;
    }
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (let row of rows) {
        const cols = row.querySelectorAll('td, th');
        const csvRow = [];
        for (let col of cols) {
            csvRow.push('"' + col.innerText.replace(/"/g, '""') + '"');
        }
        csv.push(csvRow.join(','));
    }
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'report_<?= $report_type ?>_<?= date('Y-m-d') ?>.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>
</body>
</html>