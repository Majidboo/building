<?php 
include 'config.php'; 
if (!$active_user) { header("Location: login.php"); exit(); }

$message = ""; $status = "";
$edit_event = null;

// Preserve form data on error so user can reschedule easily
$form_data = [
    'event_name' => '',
    'date' => '',
    'time' => '',
    'time_out' => '', 
    'venue' => ''
];

// --- LOGIC: Load Event to Modify ---
if (isset($_GET['modify'])) {
    $id = $_GET['modify'];
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $edit_event = $stmt->fetch();
    if($edit_event) {
        $form_data = [
            'event_name' => $edit_event['event_name'],
            'date' => $edit_event['event_date'],
            'time' => $edit_event['event_time'],
            'time_out' => $edit_event['time_out'] ?? '', 
            'venue' => $edit_event['venue']
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data['event_name'] = htmlspecialchars($_POST['event_name']);
    $form_data['date'] = $_POST['date'];
    $form_data['time'] = $_POST['time'];
    $form_data['time_out'] = $_POST['time_out']; 
    $form_data['venue'] = $_POST['venue'];
    $event_id = $_POST['event_id'] ?? null;

    if (strtotime($form_data['time_out']) <= strtotime($form_data['time'])) {
        $status = "error";
        $message = "❌ <b>INVALID TIME:</b> Time Out must be later than Time In.";
    } else {
        $check_sql = "SELECT * FROM events WHERE event_date = ? AND venue = ? AND (
            (event_time < ? AND time_out > ?)
        )";
        $params = [$form_data['date'], $form_data['venue'], $form_data['time_out'], $form_data['time']];
        
        if ($event_id) {
            $check_sql .= " AND id != ?";
            $params[] = $event_id;
        }

        $stmt = $pdo->prepare($check_sql);
        $stmt->execute($params);
        
        if ($stmt->rowCount() > 0) {
            $status = "error";
            $message = "🚨 <b>CONFLICT DETECTED:</b> The " . $form_data['venue'] . " is already occupied during this time range.";
        } else {
            if ($event_id) {
                $update = $pdo->prepare("UPDATE events SET event_name=?, event_date=?, event_time=?, time_out=?, venue=? WHERE id=?");
                $update->execute([$form_data['event_name'], $form_data['date'], $form_data['time'], $form_data['time_out'], $form_data['venue'], $event_id]);
                $status = "success";
                $message = "Event rescheduled successfully!";
            } else {
                $insert = $pdo->prepare("INSERT INTO events (event_name, event_date, event_time, time_out, venue, organizer) VALUES (?, ?, ?, ?, ?, ?)");
                $insert->execute([$form_data['event_name'], $form_data['date'], $form_data['time'], $form_data['time_out'], $form_data['venue'], $active_user['username']]);
                $status = "success";
                $message = "Event saved successfully!";
            }
            $form_data = ['event_name' => '', 'date' => '', 'time' => '', 'time_out' => '', 'venue' => ''];
            $edit_event = null; 
        }
    }
}

// --- UPDATED VIEW LOGIC: Filter for Students ---
if ($active_user['user_type'] === 'Student') {
    // Students only see events THEY created
    $stmt = $pdo->prepare("SELECT * FROM events WHERE organizer = ? ORDER BY event_date DESC, event_time DESC");
    $stmt->execute([$active_user['username']]);
    $events = $stmt->fetchAll();
} else {
    // Faculty/Admins see EVERYTHING
    $events = $pdo->query("SELECT * FROM events ORDER BY event_date DESC, event_time DESC")->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Dashboard - Scheduling System</title>
</head>
<body class="bg-slate-50 min-h-screen flex">

    <aside class="w-64 bg-slate-900 text-white p-6 flex flex-col hidden md:flex">
        <h1 class="text-xl font-bold mb-10 tracking-tight">🏢 CB System</h1>
        <nav class="flex-1 space-y-4">
            <a href="index.php" class="block p-3 bg-blue-600 rounded-xl text-sm font-bold shadow-lg shadow-blue-900/20">📅 Dashboard</a>
            <a href="manage.php" class="block p-3 hover:bg-slate-800 rounded-xl text-sm transition">⚙️ Manage Events</a>
            <a href="reports.php" class="block p-3 hover:bg-slate-800 rounded-xl text-sm transition">📊 Reports</a>
        </nav>
        <div class="pt-6 border-t border-slate-800 text-sm">
            <p class="text-slate-400 mb-2 font-medium">Signed in as: <span class="text-white font-bold"><?= $active_user['username'] ?></span></p>
            <p class="text-slate-500 uppercase text-[10px] font-bold"><?= $active_user['user_type'] ?> Panel</p>
            <a href="logout.php" class="text-red-400 hover:underline">Logout</a>
        </div>
    </aside>

    <main class="flex-1 p-8">
        <div class="max-w-6xl mx-auto">
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800">Community Scheduling Dashboard</h2>
                    <p class="text-slate-500 text-sm">Welcome, <?= $active_user['username'] ?>. You are viewing <?= $active_user['user_type'] === 'Student' ? 'your personal schedules.' : 'all active schedules.' ?></p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 h-fit">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-bold text-slate-700">
                            <?= ($edit_event || $status == 'error') ? "Adjust Schedule" : "Quick Add Event" ?>
                        </h3>
                        <?php if($status == 'error' || $edit_event): ?>
                            <a href="index.php" class="text-[10px] text-slate-400 hover:text-blue-500 uppercase font-bold underline">Clear Form</a>
                        <?php endif; ?>
                    </div>

                    <?php if ($message): ?>
                        <div class="mb-4 p-4 rounded-xl text-xs shadow-sm border <?= $status == 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-red-50 text-red-700 border-red-200 ring-4 ring-red-50 animate-pulse' ?>">
                            <?= $message ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-4">
                        <?php if($edit_event || isset($_POST['event_id'])): ?>
                            <input type="hidden" name="event_id" value="<?= $_POST['event_id'] ?? $edit_event['id'] ?>">
                        <?php endif; ?>

                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 uppercase ml-1">Event Title</label>
                            <input type="text" name="event_name" required 
                               value="<?= $form_data['event_name'] ?>"
                               class="w-full p-3 bg-slate-50 border rounded-xl outline-none focus:ring-2 focus:ring-blue-500 transition">
                        </div>
                        
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="text-[10px] font-bold text-slate-400 uppercase ml-1">Date</label>
                                <input type="date" name="date" required value="<?= $form_data['date'] ?>"
                                   class="w-full p-3 border rounded-xl text-sm <?= $status == 'error' ? 'border-red-500 bg-red-50' : 'bg-slate-50' ?>">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-[10px] font-bold text-slate-400 uppercase ml-1">Time In</label>
                                    <input type="time" name="time" required value="<?= $form_data['time'] ?>"
                                       class="w-full p-3 border rounded-xl text-sm <?= $status == 'error' ? 'border-red-500 bg-red-50' : 'bg-slate-50' ?>">
                                </div>
                                <div>
                                    <label class="text-[10px] font-bold text-slate-400 uppercase ml-1">Time Out</label>
                                    <input type="time" name="time_out" required value="<?= $form_data['time_out'] ?>"
                                       class="w-full p-3 border rounded-xl text-sm <?= $status == 'error' ? 'border-red-500 bg-red-50' : 'bg-slate-50' ?>">
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 uppercase ml-1">Location</label>
                            <select name="venue" required class="w-full p-3 border rounded-xl outline-none <?= $status == 'error' ? 'border-red-500' : 'bg-slate-50' ?>">
                                <option value="" disabled <?= empty($form_data['venue']) ? 'selected' : '' ?>>Select Venue</option>
                                <?php 
                                $venues = ["Conference Room A", "Study Lounge", "Gymnasium", "Room 101","Room 102","Audio Visual Room","Main Hall"];
                                foreach($venues as $v): ?>
                                    <option value="<?= $v ?>" <?= ($form_data['venue'] == $v) ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="w-full <?= $status == 'error' ? 'bg-red-600 hover:bg-red-700' : 'bg-slate-900 hover:bg-slate-800' ?> text-white py-3 rounded-xl font-bold transition shadow-lg">
                            <?= ($edit_event || $status == 'error') ? "Update & Reschedule" : "Confirm Schedule" ?>
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-6 border-b border-slate-50 bg-slate-50/50 flex justify-between items-center">
                        <h3 class="font-bold">
                            <?= $active_user['user_type'] === 'Student' ? "My Reserved Schedules" : "Active Event Schedules" ?>
                        </h3>
                        <span class="text-[10px] bg-slate-200 px-2 py-1 rounded-md font-bold text-slate-600"><?= count($events) ?> Total</span>
                    </div>
                    <table class="w-full text-left">
                        <thead class="text-[10px] text-slate-400 uppercase font-black bg-slate-50 border-b">
                            <tr>
                                <th class="px-6 py-4">Event Details</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Time Slot</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if(empty($events)): ?>
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-slate-400 text-sm italic">
                                        No schedules found. Start by adding one!
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach($events as $e): 
                                $is_today = ($e['event_date'] == date('Y-m-d'));
                            ?>
                                <tr class="hover:bg-slate-50 transition group">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-800 text-sm"><?= $e['event_name'] ?></div>
                                        <div class="text-[10px] font-bold text-blue-500 uppercase italic"><?= $e['venue'] ?></div>
                                        <?php if($active_user['user_type'] !== 'Student'): ?>
                                            <div class="text-[9px] text-slate-400 mt-1">By: <?= $e['organizer'] ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if($is_today): ?>
                                            <span class="px-3 py-1 bg-red-100 text-red-600 rounded-full text-[9px] font-black uppercase tracking-tighter ring-1 ring-red-200">
                                                ⚠️ OCCUPIED
                                            </span>
                                        <?php else: ?>
                                            <span class="px-3 py-1 bg-emerald-50 text-emerald-600 rounded-full text-[9px] font-bold uppercase">
                                                Reserved
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="text-slate-700 text-xs font-bold"><?= date("M j, Y", strtotime($e['event_date'])) ?></div>
                                        <div class="text-slate-400 text-[10px]">
                                            <?= date("g:i A", strtotime($e['event_time'])) ?> - <?= date("g:i A", strtotime($e['time_out'])) ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </main>
</body>
</html>