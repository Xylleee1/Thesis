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

// Handle group creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leader_name = trim($_POST['leader_name']);
    $course = trim($_POST['course']);
    $thesis_title = trim($_POST['thesis_title']);
    $adviser_id = $_POST['adviser_id'] ?? null;

    try {
        $conn->beginTransaction();

        // Insert into thesis_group
        $stmt = $conn->prepare("INSERT INTO thesis_group (title, leader_name, course, status) VALUES (?, ?, ?, 'Active')");
        $stmt->execute([$thesis_title, $leader_name, $course]);
        $group_id = $conn->lastInsertId();

        // Insert into thesis if table exists
        try {
            $stmt2 = $conn->prepare("INSERT INTO thesis (group_id, title, leader_name, course, status, adviser_id) VALUES (?, ?, ?, ?, 'Proposal', ?)");
            $stmt2->execute([$group_id, $thesis_title, $leader_name, $course, $adviser_id]);
        } catch (PDOException $e) {}

        $conn->commit();
        $message = '<div class="bg-green-100 text-green-700 border border-green-400 p-4 rounded-lg mb-4"><i data-lucide="check-circle" class="inline w-5 h-5 mr-2"></i>Thesis group created successfully!</div>';
    } catch (PDOException $e) {
        $conn->rollBack();
        $message = '<div class="bg-red-100 text-red-700 border border-red-400 p-4 rounded-lg mb-4"><i data-lucide="alert-triangle" class="inline w-5 h-5 mr-2"></i>Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Fetch all thesis groups
try {
    $sql = "SELECT 
            tg.group_id,
            tg.title,
            tg.leader_name,
            tg.course,
            tg.status,
            CONCAT(f.first_name, ' ', f.last_name) as adviser_name
        FROM thesis_group tg
        LEFT JOIN thesis t ON tg.group_id = t.group_id
        LEFT JOIN faculty f ON t.adviser_id = f.panelist_id
        ORDER BY tg.group_id DESC";
    
    $stmt = $conn->query($sql);
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $groups = [];
}

// Fetch faculty for dropdown
$stmt = $conn->query("SELECT panelist_id, first_name, last_name, department FROM faculty ORDER BY last_name ASC");
$faculty_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch same groups for dropdown use
$groupStmt = $conn->query("SELECT group_id, title FROM thesis_group ORDER BY group_id DESC");
$groupDropdown = $groupStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Thesis Groups</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<main class="flex-1 ml-64 p-10">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-2">
            <i data-lucide="book-open"></i> Thesis Groups Management
        </h1>
        <button onclick="toggleModal()" class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700 flex items-center gap-2 shadow-md">
            <i data-lucide="plus-circle"></i> Create New Group
        </button>
    </div>

    <?= $message ?>

    <!-- Group List -->
    <div class="bg-white shadow-lg rounded-2xl p-6 overflow-x-auto">
        <h2 class="text-xl font-semibold mb-4 flex items-center gap-2 text-gray-800">
            <i data-lucide="list"></i> All Thesis Groups
        </h2>
        <table class="min-w-full border border-gray-200">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="px-6 py-3 text-left">Group ID</th>
                    <th class="px-6 py-3 text-left">Title</th>
                    <th class="px-6 py-3 text-left">Leader</th>
                    <th class="px-6 py-3 text-left">Course</th>
                    <th class="px-6 py-3 text-left">Adviser</th>
                    <th class="px-6 py-3 text-left">Status</th>
                    <th class="px-6 py-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($groups)): ?>
                    <?php foreach ($groups as $group): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-6 py-3 font-bold text-blue-600"><?= htmlspecialchars($group['group_id']) ?></td>
                            <td class="px-6 py-3"><?= htmlspecialchars($group['title'] ?? 'No title') ?></td>
                            <td class="px-6 py-3"><?= htmlspecialchars($group['leader_name']) ?></td>
                            <td class="px-6 py-3"><?= htmlspecialchars($group['course']) ?></td>
                            <td class="px-6 py-3"><?= htmlspecialchars($group['adviser_name'] ?? 'Not Assigned') ?></td>
                            <td class="px-6 py-3">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-700">
                                    <?= htmlspecialchars($group['status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-3 text-center">
                                <div class="inline-flex gap-3">
                                    <a href="viewGroup.php?id=<?= $group['group_id'] ?>" class="text-blue-600 hover:text-blue-800">
                                        <i data-lucide="eye"></i>
                                    </a>
                                    <a href="editGroup.php?id=<?= $group['group_id'] ?>" class="text-green-600 hover:text-green-800">
                                        <i data-lucide="edit"></i>
                                    </a>
                                    <a href="deleteGroup.php?id=<?= $group['group_id'] ?>" onclick="return confirm('Delete this group?')" class="text-red-600 hover:text-red-800">
                                        <i data-lucide="trash-2"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="7" class="text-center text-gray-500 py-6">No groups found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Create Group Modal -->
<div id="createModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="bg-blue-600 text-white p-6 rounded-t-2xl flex justify-between items-center">
            <h3 class="text-2xl font-bold">
                <i data-lucide="plus-circle"></i> Create New Thesis Group
            </h3>
            <button onclick="toggleModal()" class="text-white hover:bg-blue-700 p-2 rounded-full">
                <i data-lucide="x"></i>
            </button>
        </div>

        <form method="POST" class="p-6 space-y-4">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Select Existing Group (Optional)</label>
                <select name="group_id" class="w-full border border-gray-300 p-3 rounded-lg">
                    <option value="">Select Group</option>
                    <?php foreach ($groupDropdown as $g): ?>
                        <option value="<?= $g['group_id'] ?>">G<?= $g['group_id'] ?> – <?= htmlspecialchars($g['title'] ?: 'No Title') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">Leader Name *</label>
                <input type="text" name="leader_name" required class="w-full border border-gray-300 rounded-lg p-3">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">Course *</label>
                <select name="course" required class="w-full border border-gray-300 rounded-lg p-3">
                    <option value="">Select Course</option>
                    <option value="BSCS">BS Computer Science</option>
                    <option value="BSIT">BS Information Technology</option>
                    <option value="BSCE">BS App Development</option>
                    <option value="BSEE">BS Networking</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">Thesis Title *</label>
                <textarea name="thesis_title" required rows="3" class="w-full border border-gray-300 rounded-lg p-3"></textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">Thesis Adviser</label>
                <select name="adviser_id" class="w-full border border-gray-300 rounded-lg p-3">
                    <option value="">Select Adviser</option>
                    <?php foreach ($faculty_list as $fac): ?>
                        <option value="<?= $fac['panelist_id'] ?>"><?= htmlspecialchars($fac['first_name'].' '.$fac['last_name'].' ('.$fac['department'].')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex gap-4">
                <button type="submit" class="flex-1 bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700">
                    Save Group
                </button>
                <button type="button" onclick="toggleModal()" class="bg-gray-300 text-gray-800 px-6 py-3 rounded-lg font-semibold hover:bg-gray-400">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
lucide.createIcons();

function toggleModal() {
    document.getElementById('createModal').classList.toggle('hidden');
}
</script>

</body>
</html>
