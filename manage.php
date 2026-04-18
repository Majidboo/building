<?php 
include 'config.php'; 

// 1. First check if anyone is logged in
if (!$active_user) { 
    header("Location: login.php"); 
    exit(); 
}

// 2. PROTECT THE PAGE: Allow Admin and Faculty
if ($active_user['user_type'] !== 'Admin' && $active_user['user_type'] !== 'staff' && $active_user['user_type'] !== 'staff') {
    header("Location: index.php?error=unauthorized");
    exit();
}

$message = ""; $status = "";
$edit_event = null;
$allVenues = ["Main Hall", "Conference Room A", "Outdoor Plaza", "Community Gym"];

// --- HANDLE DELETE ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    if ($stmt->execute([$id])) { 
        $status = "success";
        $message = "Event deleted successfully.";
    }
}

// --- HANDLE EDIT (Load Data for Modal) ---
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $edit_event = $stmt->fetch();
}

// --- HANDLE UPDATE OR NEW SAVE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = htmlspecialchars($_POST['event_name']);
    $date = $_POST['date'];
    $time_in = $_POST['time_in'];
    $time_out = $_POST['time_out'];
    $venue = $_POST['venue'];
    $id = $_POST['event_id'] ?? null;

    $sql = "SELECT * FROM events WHERE event_date = ? AND venue = ? AND ((event_time < ? AND time_out > ?))";
    $params = [$date, $venue, $time_out, $time_in];
    
    if ($id) {
        $sql .= " AND id != ?";
        $params[] = $id;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    if ($stmt->rowCount() > 0) {
        $status = "error";
        $message = "⚠️ CONFLICT: Venue is occupied.";
    } elseif (strtotime($time_in) >= strtotime($time_out)) {
        $status = "error";
        $message = "❌ ERROR: Time Out must be later than Time In.";
    } else {
        if ($id) {
            $update = $pdo->prepare("UPDATE events SET event_name=?, event_date=?, event_time=?, time_out=?, venue=? WHERE id=?");
            $update->execute([$name, $date, $time_in, $time_out, $venue, $id]);
            $message = "Schedule updated successfully!";
        } else {
            $insert = $pdo->prepare("INSERT INTO events (event_name, event_date, event_time, time_out, venue, organizer) VALUES (?, ?, ?, ?, ?, ?)");
            $insert->execute([$name, $date, $time_in, $time_out, $venue, $active_user['username']]);
            $message = "Schedule added successfully!";
        }
        $status = "success";
        $edit_event = null;
    }
}

// --- UPDATED QUERY: JOIN with users table to get the role of the organizer ---
$query = "SELECT e.*, u.user_type as organizer_role 
          FROM events e 
          LEFT JOIN users u ON e.organizer = u.username 
          ORDER BY e.event_date DESC, e.event_time DESC";
$events = $pdo->query($query)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Manage Events - Admin/Faculty</title>
    <style>
        .modal-active { overflow: hidden; }
        #editModal { display: <?= $edit_event ? 'flex' : 'none' ?>; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex <?= $edit_event ? 'modal-active' : '' ?>">

    <aside class="w-64 bg-slate-900 text-white p-6 flex flex-col hidden md:flex">
        <h1 class="text-xl font-bold mb-10 tracking-tight">🏢 CB System</h1>
        <nav class="flex-1 space-y-4">
            <a href="index.php" class="block p-3 hover:bg-slate-800 rounded-xl text-sm transition">📅 Dashboard</a>
            <?php if ($active_user['user_type'] === 'Admin'): ?>
            <a href="manage.php" class="block p-3 bg-blue-600 rounded-xl text-sm font-bold">⚙️ Manage Events</a>
            <?php endif; ?>
            <a href="reports.php" class="block p-3 hover:bg-slate-800 rounded-xl text-sm transition">📊 Reports</a>
        </nav>
        <div class="pt-6 border-t border-slate-800 text-sm">
            <p class="text-slate-500 uppercase text-[10px] font-bold">Admin Panel</p>
            <a href="logout.php" class="text-red-400 hover:underline">Logout</a>
        </div>
    </aside>

    <main class="flex-1 p-8 relative">
        <?php if ($message): ?>
        <div id="notification" class="fixed top-5 right-5 z-[60] animate-bounce">
            <div class="flex items-center p-4 rounded-2xl shadow-2xl border <?= $status == 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' ?>">
                <span class="mr-3 text-lg"><?= $status == 'success' ? '✅' : '❌' ?></span>
                <p class="text-sm font-bold"><?= $message ?></p>
                <button onclick="document.getElementById('notification').remove()" class="ml-4 font-black hover:opacity-50">&times;</button>
            </div>
        </div>
        <script>setTimeout(() => { document.getElementById('notification')?.remove(); }, 5000);</script>
        <?php endif; ?>

        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
                <h2 class="text-2xl font-bold text-slate-800">Administrative Control Panel</h2>
                
                <div class="relative w-full md:w-80">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        🔍
                    </span>
                    <input type="text" id="liveSearch" placeholder="Search events, venues, or roles..." 
                           class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none transition shadow-sm">
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-8">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <table class="w-full text-left" id="eventTable">
                        <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-500">
                            <tr>
                                <th class="p-4">Event & Venue</th>
                                <th class="p-4">Time Window</th>
                                <th class="p-4">Organized By</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach($events as $e): ?>
                                <tr class="hover:bg-slate-50 transition table-row-item">
                                    <td class="p-4">
                                        <div class="font-bold text-slate-800 text-sm event-name"><?= htmlspecialchars($e['event_name']) ?></div>
                                        <div class="text-blue-500 text-[10px] font-bold uppercase event-venue"><?= htmlspecialchars($e['venue']) ?></div>
                                    </td>
                                    <td class="p-4">
                                        <div class="text-xs font-medium text-slate-700"><?= date("M d, Y", strtotime($e['event_date'])) ?></div>
                                        <div class="text-slate-400 text-[11px]">
                                            <?= date("g:i A", strtotime($e['event_time'])) ?> - <?= date("g:i A", strtotime($e['time_out'])) ?>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="text-xs font-bold text-slate-700 organizer-name"><?= htmlspecialchars($e['organizer']) ?></div>
                                        <div class="inline-block px-2 py-0.5 mt-1 rounded text-[9px] font-black uppercase tracking-widest organizer-role <?= $e['organizer_role'] === 'Admin' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600' ?>">
                                            <?= htmlspecialchars($e['organizer_role'] ?? 'User') ?>
                                        </div>
                                    </td>
                                    <td class="p-4 text-right space-x-3">
                                        <a href="manage.php?edit=<?= $e['id'] ?>" class="text-blue-600 font-bold text-xs hover:underline">Edit</a>
                                        <a href="manage.php?delete=<?= $e['id'] ?>" onclick="return confirm('Delete this record?')" class="text-red-500 font-bold text-xs hover:underline">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div id="noResults" class="hidden p-8 text-center text-slate-400 text-sm">
                        No matching schedules found.
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div id="editModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                <h3 class="text-xl font-bold text-slate-800">Edit Schedule</h3>
                <a href="manage.php" class="text-slate-400 hover:text-slate-600 text-2xl font-bold">&times;</a>
            </div>
            <form method="POST" class="p-6 space-y-4">
                <?php if($edit_event): ?>
                    <input type="hidden" name="event_id" value="<?= $edit_event['id'] ?>">
                    
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase">Event Name</label>
                        <input type="text" name="event_name" required value="<?= htmlspecialchars($edit_event['event_name']) ?>" class="w-full p-3 bg-slate-50 border rounded-xl outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase">Date</label>
                        <input type="date" name="date" required value="<?= $edit_event['event_date'] ?>" class="w-full p-3 bg-slate-50 border rounded-xl">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase">Time In</label>
                            <input type="time" name="time_in" required value="<?= $edit_event['event_time'] ?>" class="w-full p-3 bg-slate-50 border rounded-xl">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase">Time Out</label>
                            <input type="time" name="time_out" required value="<?= $edit_event['time_out'] ?>" class="w-full p-3 bg-slate-50 border rounded-xl">
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase">Venue</label>
                        <select name="venue" required class="w-full p-3 bg-slate-50 border rounded-xl">
                            <?php foreach($allVenues as $v): ?>
                                <option value="<?= $v ?>" <?= ($edit_event['venue'] == $v) ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <a href="manage.php" class="flex-1 text-center py-3 border border-slate-200 rounded-xl font-bold text-slate-600 hover:bg-slate-50 transition">Cancel</a>
                        <button type="submit" class="flex-1 bg-blue-600 text-white py-3 rounded-xl font-bold hover:bg-blue-700 transition shadow-lg shadow-blue-200">Update Changes</button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <script>
        const searchInput = document.getElementById('liveSearch');
        const rows = document.querySelectorAll('.table-row-item');
        const noResults = document.getElementById('noResults');

        searchInput.addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase();
            let visibleCount = 0;

            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = "";
                    visibleCount++;
                } else {
                    row.style.display = "none";
                }
            });

            noResults.classList.toggle('hidden', visibleCount > 0);
        });
    </script>

</body>
</html>