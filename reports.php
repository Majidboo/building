<?php 
include 'config.php'; 

// Security: Check if user is logged in
if (!$active_user) { 
    header("Location: login.php"); 
    exit(); 
}
if ($active_user['user_type'] !== 'Admin' && $active_user['user_type'] !== 'Faculty') {
    header("Location: index.php?error=unauthorized");
    exit();
}

// 1. Get Totals
$totalEvents = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();

// 2. Get Venue Usage
$stmt = $pdo->query("SELECT venue, COUNT(*) as count FROM events GROUP BY venue");
$venueCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// 3. FIXED: Downtime Logic
$currentVenueCounts = $venueCounts ?: [];
$bookedVenues = array_keys($currentVenueCounts);

// Find venues in $allVenues that are NOT in $bookedVenues
$downtimeVenues = array_diff($allVenues, $bookedVenues);

// Calculate Utilization
$utilizationRate = (count($allVenues) > 0) ? (count($bookedVenues) / count($allVenues)) * 100 : 0;

// 4. Get Detailed Occupancy Data (Grouped by Venue)
$detailsStmt = $pdo->query("SELECT * FROM events ORDER BY event_date DESC, event_time DESC");
$occupancyData = [];
while ($row = $detailsStmt->fetch(PDO::FETCH_ASSOC)) {
    $occupancyData[$row['venue']][] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Reports - Scheduling System</title>
    <style>
        .modal { display: none; position: fixed; z-index: 100; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); }
        .modal.active { display: flex; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex">
    <aside class="w-64 bg-slate-900 text-white p-6 flex flex-col hidden md:flex">
        <h1 class="text-xl font-bold mb-10 tracking-tight">🏢 CB System</h1>
        <nav class="flex-1 space-y-4">
            <a href="index.php" class="block p-3 hover:bg-slate-800 rounded-xl text-sm transition">📅 Dashboard</a>
            <a href="manage.php" class="block p-3 rounded-xl text-sm transition">⚙️ Manage Events</a>
            <a href="reports.php" class="block p-3 bg-blue-600 rounded-xl text-sm font-bold">📊 Reports</a>
        </nav>
        <div class="pt-6 border-t border-slate-800 text-sm">
            <p class="text-slate-500 uppercase text-[10px] font-bold">Admin Panel</p>
            <a href="logout.php" class="text-red-400 hover:underline">Logout</a>
        </div>
    </aside>

    <main class="flex-1 p-8">
        <div class="max-w-6xl mx-auto">
            <h2 class="text-2xl font-bold mb-8 text-slate-800">System Analytics & Downtime Report</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <p class="text-xs font-bold text-slate-400 uppercase">Total Scheduled</p>
                    <p class="text-3xl font-black text-blue-600"><?= $totalEvents ?> Events</p>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <p class="text-xs font-bold text-slate-400 uppercase">Building Efficiency</p>
                    <p class="text-3xl font-black text-slate-800"><?= number_format($utilizationRate, 0) ?>%</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <h3 class="font-bold mb-6 text-slate-700">Venue Usage vs. Capacity</h3>
                    <div class="space-y-6">
                        <?php foreach($allVenues as $v): 
                            $c = $currentVenueCounts[$v] ?? 0;
                            $w = ($totalEvents > 0) ? ($c / $totalEvents) * 100 : 0;
                            $safeId = str_replace(' ', '_', $v);
                        ?>
                        <div>
                            <div class="flex justify-between items-center text-xs mb-2">
                                <div>
                                    <span class="font-bold text-slate-800"><?= $v ?></span>
                                    <span class="ml-2 text-slate-400"><?= $c ?> Bookings</span>
                                </div>
                                <button onclick="openModal('modal-<?= $safeId ?>')" class="text-blue-600 font-bold hover:underline">View Occupants →</button>
                            </div>
                            <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                                <div class="bg-blue-600 h-full transition-all duration-500" style="width: <?= $w ?>%"></div>
                            </div>

                            <div id="modal-<?= $safeId ?>" class="modal items-center justify-center p-4">
                                <div class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
                                    <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                                        <h3 class="text-lg font-bold text-slate-800">Occupancy Detail: <?= $v ?></h3>
                                        <button onclick="closeModal('modal-<?= $safeId ?>')" class="text-slate-400 text-2xl">&times;</button>
                                    </div>
                                    <div class="p-6 max-h-[60vh] overflow-y-auto">
                                        <?php if(isset($occupancyData[$v])): ?>
                                            <table class="w-full text-left text-sm">
                                                <thead class="text-[10px] uppercase text-slate-400 font-bold border-b border-slate-100">
                                                    <tr>
                                                        <th class="pb-3">Event Name</th>
                                                        <th class="pb-3">Date & Time</th>
                                                        <th class="pb-3">Organized By</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-50">
                                                    <?php foreach($occupancyData[$v] as $event): ?>
                                                        <tr>
                                                            <td class="py-4 font-bold text-slate-700"><?= htmlspecialchars($event['event_name']) ?></td>
                                                            <td class="py-4 text-slate-500">
                                                                <?= date("M d, Y", strtotime($event['event_date'])) ?><br>
                                                                <span class="text-[10px]"><?= date("g:i A", strtotime($event['event_time'])) ?> - <?= date("g:i A", strtotime($event['time_out'])) ?></span>
                                                            </td>
                                                            <td class="py-4 font-medium text-blue-600">@<?= htmlspecialchars($event['organizer']) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        <?php else: ?>
                                            <div class="text-center py-10">
                                                <p class="text-slate-400">No events currently scheduled for this venue.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="p-4 bg-slate-50 text-right">
                                        <button onclick="closeModal('modal-<?= $safeId ?>')" class="px-6 py-2 bg-slate-200 text-slate-700 rounded-xl font-bold text-sm">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <h3 class="font-bold mb-2 text-slate-700">Downtime Analysis</h3>
                    <p class="text-xs text-slate-400 mb-6 font-medium">Venues currently receiving 0% traffic:</p>
                    <div class="space-y-3">
                        <?php if(empty($downtimeVenues)): ?>
                            <div class="p-10 text-center border-2 border-dashed border-emerald-100 rounded-2xl">
                                <p class="text-sm text-emerald-600 font-bold">✅ No downtime detected.</p>
                                <p class="text-[10px] text-emerald-400 uppercase mt-1">All venues are active!</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($downtimeVenues as $dv): ?>
                                <div class="flex items-center gap-3 p-4 bg-slate-50 border border-slate-100 rounded-xl">
                                    <div class="w-2 h-2 rounded-full bg-rose-400 animate-pulse"></div>
                                    <span class="text-sm font-bold text-slate-600"><?= $dv ?></span>
                                    <span class="ml-auto text-[10px] text-rose-500 uppercase font-black tracking-widest">Idle</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        // Close modal if clicking outside the content
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        }
    </script>
</body>
</html>