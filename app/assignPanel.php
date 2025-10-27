<?php
session_start();
require_once __DIR__ . '/../classes/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();
$message = '';

// Get selected group
$group_id = $_GET['group_id'] ?? null;
$group_info = null;
if ($group_id) {
    $stmt = $conn->prepare("
        SELECT tg.*, COALESCE(t.title, '') AS thesis_title, t.adviser_id,
               CONCAT(f.first_name, ' ', f.last_name) AS adviser_name
        FROM thesis_group tg
        LEFT JOIN thesis t ON tg.group_id = t.group_id
        LEFT JOIN faculty f ON t.adviser_id = f.panelist_id
        WHERE tg.group_id = ?
    ");
    $stmt->execute([$group_id]);
    $group_info = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch all faculty members
$faculty_list = $conn->query("SELECT panelist_id, first_name, last_name, expertise, email FROM faculty ORDER BY last_name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch existing panel for selected group
$assigned_panel = [];
if ($group_id) {
    $stmt = $conn->prepare("
        SELECT a.*, CONCAT(f.first_name, ' ', f.last_name) AS panelist_name, f.expertise, f.email
        FROM assignment a
        INNER JOIN faculty f ON a.panelist_id = f.panelist_id
        WHERE a.group_id = ?
    ");
    $stmt->execute([$group_id]);
    $assigned_panel = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle schedule + panel assignment
$schedule_date = $_POST['schedule_date'] ?? null;
$schedule_time = $_POST['schedule_time'] ?? null;
$available_panelists = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $day = $schedule_date ? date('l', strtotime($schedule_date)) : null;

    // Fetch available panelists if schedule is selected
    if ($schedule_date && $schedule_time) {
        $stmt = $conn->prepare("
            SELECT f.panelist_id, f.first_name, f.last_name, f.expertise
            FROM faculty f
            INNER JOIN availability a ON f.panelist_id = a.panelist_id
            WHERE a.day = ?
              AND TIME(a.start_time) <= TIME(?)
              AND TIME(a.end_time) >= TIME(?)
            ORDER BY f.last_name
        ");
        $stmt->execute([$day, $schedule_time, $schedule_time]);
        $available_panelists = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Assign panel if requested
    if (isset($_POST['assign_panel'])) {
        $chair_id = $_POST['chair'] ?? null;
        $critic_id = $_POST['critic'] ?? null;
        $member_id = $_POST['member'] ?? null;

        $errors = [];
        $selected = array_filter([$chair_id, $critic_id, $member_id]);
        if (count($selected) !== count(array_unique($selected))) {
            $errors[] = "Cannot assign the same faculty to multiple roles.";
        }
        if ($group_info && !empty($group_info['adviser_id']) && in_array($group_info['adviser_id'], $selected)) {
            $errors[] = "Adviser cannot be assigned as panelist.";
        }

        if (empty($errors)) {
            try {
                $conn->beginTransaction();
                $conn->prepare("DELETE FROM assignment WHERE group_id = ?")->execute([$group_id]);

                $stmt = $conn->prepare("INSERT INTO assignment (group_id, panelist_id, role, assigned_date) VALUES (?, ?, ?, NOW())");
                $roles = [['Chair', $chair_id], ['Critic', $critic_id], ['Member', $member_id]];
                foreach ($roles as [$role, $pid]) {
                    if ($pid) $stmt->execute([$group_id, $pid, $role]);
                }

                $conn->commit();
                $message = '<div class="bg-green-100 text-green-700 p-4 rounded-lg mb-4"><i data-lucide="check-circle" class="inline w-5 h-5 mr-2"></i>Panel assigned successfully!</div>';

                // Refresh assigned panel
                $stmt = $conn->prepare("
                    SELECT a.*, CONCAT(f.first_name, ' ', f.last_name) AS panelist_name, f.expertise, f.email
                    FROM assignment a
                    INNER JOIN faculty f ON a.panelist_id = f.panelist_id
                    WHERE a.group_id = ?
                ");
                $stmt->execute([$group_id]);
                $assigned_panel = $stmt->fetchAll(PDO::FETCH_ASSOC);

            } catch (PDOException $e) {
                $conn->rollBack();
                $message = '<div class="bg-red-100 text-red-700 p-4 rounded-lg mb-4"><i data-lucide="alert-triangle" class="inline w-5 h-5 mr-2"></i>Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        } else {
            $message = '<div class="bg-red-100 text-red-700 p-4 rounded-lg mb-4"><ul>';
            foreach ($errors as $e) $message .= '<li>' . htmlspecialchars($e) . '</li>';
            $message .= '</ul></div>';
        }
    }
}

// Fetch all groups
$groups = $conn->query("
    SELECT tg.group_id, tg.leader_name, tg.course, tg.status, COALESCE(t.title, '') AS thesis_title,
           COUNT(a.assignment_id) AS panel_count
    FROM thesis_group tg
    LEFT JOIN thesis t ON tg.group_id = t.group_id
    LEFT JOIN assignment a ON tg.group_id = a.group_id
    GROUP BY tg.group_id
    ORDER BY panel_count ASC, tg.group_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch panelists availability for right column - FIXED QUERY
$availability_by_panelist = [];
$stmt = $conn->query("
    SELECT f.panelist_id, a.day, a.start_time, a.end_time
    FROM faculty f
    LEFT JOIN availability a ON f.panelist_id = a.panelist_id
    WHERE a.availability_id IS NOT NULL
    ORDER BY f.last_name, FIELD(a.day, 'Monday','Tuesday','Wednesday','Thursday','Friday')
");
$avail_results = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach($avail_results as $av){
    if (!isset($availability_by_panelist[$av['panelist_id']])) {
        $availability_by_panelist[$av['panelist_id']] = [];
    }
    $availability_by_panelist[$av['panelist_id']][] = $av;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Assign Panel Members</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<style>
.highlight-available {
    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    border-left: 4px solid #10b981;
    animation: pulse 2s ease-in-out infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.8; }
}
</style>
</head>
<body class="bg-gray-100 min-h-screen flex">
<?php include 'sidebar.php'; ?>
<main class="flex-1 ml-64 p-8">
<h1 class="text-3xl font-bold mb-6 flex items-center gap-2"><i data-lucide="user-check"></i> Assign Panel Members</h1>
<?= $message ?>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <!-- Left: Thesis Groups -->
    <div class="lg:col-span-1">
        <div class="bg-white p-6 rounded-2xl shadow-lg sticky top-4">
            <h2 class="text-xl font-bold mb-4">Thesis Groups</h2>
            <div class="space-y-2 max-h-[600px] overflow-y-auto">
                <?php foreach ($groups as $g): ?>
                    <a href="?group_id=<?= $g['group_id'] ?>" class="block p-3 rounded-lg border-2 transition <?= ($g['group_id']==$group_id)?'border-purple-600 bg-purple-50':'border-gray-200 hover:border-purple-300 hover:bg-gray-50' ?>">
                        <div class="flex justify-between">
                            <div>
                                <p class="font-semibold"><?= htmlspecialchars($g['leader_name']) ?></p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($g['course']) ?></p>
                            </div>
                            <span class="px-2 py-1 text-xs font-bold rounded <?= ($g['panel_count']>=3)?'bg-green-100 text-green-700':'bg-yellow-100 text-yellow-700' ?>"><?= $g['panel_count'] ?>/3</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Center: Assignment Form -->
    <div class="lg:col-span-2">
        <?php if ($group_info): ?>
        <div class="bg-white p-6 rounded-2xl shadow-lg">
            <h2 class="text-xl font-bold mb-4"><?= htmlspecialchars($group_info['leader_name']) ?> - Assign Panel</h2>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="group_id" value="<?= $group_id ?>">
                <input type="hidden" name="assign_panel" value="1">

                <!-- Schedule Picker -->
                <div class="p-4 bg-purple-50 border border-purple-200 rounded-lg">
                    <label class="block mb-2 font-bold text-purple-800">Select Schedule</label>
                    <div class="grid grid-cols-2 gap-4">
                        <input type="date" name="schedule_date" value="<?= htmlspecialchars($schedule_date) ?>" required class="border rounded p-2">
                        <input type="time" name="schedule_time" value="<?= htmlspecialchars($schedule_time) ?>" required class="border rounded p-2">
                    </div>
                    <button type="submit" class="mt-3 bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700 text-sm">
                        <i data-lucide="search" class="inline w-4 h-4"></i> Check Availability
                    </button>
                </div>

                <?php if($schedule_date && $schedule_time): ?>
                    <?php if(!empty($available_panelists)): ?>
                        <?php
                        $roles = ['Chair'=>'blue','Critic'=>'green','Member'=>'yellow'];
                        foreach ($roles as $role=>$color):
                            $selected_id = null;
                            foreach ($assigned_panel as $ap) if($ap['role']==$role) $selected_id=$ap['panelist_id'];
                        ?>
                        <div class="p-4 bg-<?= $color ?>-50 border border-<?= $color ?>-200 rounded-lg">
                            <label class="block mb-2 font-bold text-<?= $color ?>-800"><?= $role ?></label>
                            <select name="<?= strtolower($role) ?>" required class="w-full border border-<?= $color ?>-300 rounded-lg p-2">
                                <option value="">-- Select <?= $role ?> --</option>
                                <?php foreach ($available_panelists as $f):
                                    if (!empty($group_info['adviser_id']) && $group_info['adviser_id']==$f['panelist_id']) continue;
                                ?>
                                    <option value="<?= $f['panelist_id'] ?>" <?= ($selected_id==$f['panelist_id'])?'selected':'' ?>>
                                        <?= htmlspecialchars($f['last_name'].', '.$f['first_name'].' - '.$f['expertise']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endforeach; ?>
                        <button type="submit" class="bg-purple-600 text-white py-2 px-4 rounded-lg hover:bg-purple-700 w-full">
                            <i data-lucide="save" class="inline w-4 h-4"></i> Assign Panel
                        </button>
                    <?php else: ?>
                        <p class="mt-4 text-red-600 font-semibold">No panelists available at this date/time.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </form>
        </div>
        <?php else: ?>
        <div class="bg-white p-12 rounded-2xl shadow-lg text-center">
            <i data-lucide="arrow-left" class="w-16 h-16 mx-auto mb-4 text-gray-400"></i>
            <p class="text-gray-600">Select a group from the left to assign panel members.</p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Right: Panelists Availability -->
    <div class="lg:col-span-1">
        <div class="bg-white p-6 rounded-2xl shadow-lg sticky top-4">
            <h2 class="text-xl font-bold mb-4 text-green-600 flex items-center gap-2">
                <i data-lucide="calendar"></i> Availability
            </h2>

            <div class="overflow-y-auto max-h-[600px] space-y-4">
            <?php 
                $day_of_selection = $schedule_date ? date('l', strtotime($schedule_date)) : null;
                foreach ($faculty_list as $f):
                    $avail_list = $availability_by_panelist[$f['panelist_id']] ?? [];
                    $is_available_today = false;
                    
                    if ($day_of_selection) {
                        foreach($avail_list as $av) {
                            if($av['day'] == $day_of_selection) {
                                $is_available_today = true;
                                break;
                            }
                        }
                    }
            ?>
                <div class="border-b border-gray-200 pb-3 <?= $is_available_today ? 'highlight-available p-3 rounded-lg' : '' ?>">
                    <p class="font-semibold <?= $is_available_today ? 'text-green-700' : '' ?>">
                        <?= htmlspecialchars($f['last_name'].', '.$f['first_name']) ?>
                        <?php if($is_available_today): ?>
                            <i data-lucide="check-circle" class="inline w-4 h-4 text-green-600"></i>
                        <?php endif; ?>
                    </p>
                    <?php if($day_of_selection): ?>
                        <?php
                        $shown = false;
                        foreach($avail_list as $av){
                            if($av['day'] == $day_of_selection){
                                $shown = true;
                        ?>
                        <div class="text-xs font-medium text-green-800 bg-green-200 p-1 rounded mt-1">
                            <?= htmlspecialchars($av['day']) ?>: 
                            <?= date('g:i A', strtotime($av['start_time'])) ?> - 
                            <?= date('g:i A', strtotime($av['end_time'])) ?>
                        </div>
                        <?php }} 
                        if(!$shown): ?>
                            <div class="text-xs text-red-700 bg-red-100 p-1 rounded mt-1">
                                Not available on <?= $day_of_selection ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if(!empty($avail_list)): 
                            foreach($avail_list as $av): ?>
                                <div class="text-xs text-gray-700 bg-gray-100 p-1 rounded mt-1">
                                    <?= htmlspecialchars($av['day']) ?>: 
                                    <?= date('g:i A', strtotime($av['start_time'])) ?> - 
                                    <?= date('g:i A', strtotime($av['end_time'])) ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-xs text-gray-500 italic mt-1">No availability set</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>
</main>

<script>
    document.addEventListener("DOMContentLoaded", function(){ 
        if(window.lucide) lucide.createIcons(); 
    });
</script>
</body>
</html>