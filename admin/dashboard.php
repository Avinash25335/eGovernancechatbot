<?php
require_once '../php/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Handle Service Addition/Update/Deletion
if (isset($_POST['save_service'])) {
    $name = $_POST['service_name'];
    $desc = $_POST['description'];
    $keys = $_POST['keywords'];
    $cat = $_POST['category'];

    if (isset($_POST['service_id']) && !empty($_POST['service_id'])) {
        // Update
        $stmt = $pdo->prepare("UPDATE services SET service_name=?, description=?, keywords=?, category=? WHERE id=?");
        $stmt->execute([$name, $desc, $keys, $cat, $_POST['service_id']]);
    } else {
        // Add
        $stmt = $pdo->prepare("INSERT INTO services (service_name, description, keywords, category) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $desc, $keys, $cat]);
    }
    header("Location: dashboard.php");
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: dashboard.php");
    exit;
}

// Handle Complaint Resolution
if (isset($_GET['resolve_complaint'])) {
    $c_id = $_GET['resolve_complaint'];
    
    // Get complaint details
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE id = ?");
    $stmt->execute([$c_id]);
    $complaint = $stmt->fetch();
    
    if ($complaint) {
        $stmt = $pdo->prepare("UPDATE complaints SET status = 'Resolved' WHERE id = ?");
        $stmt->execute([$c_id]);
        
        // Trigger notification
        require_once '../php/notifications_engine.php';
        createNotification($pdo, $complaint['user_id'], 'Complaint Resolved', "Your complaint with Ticket ID {$complaint['ticket_id']} has been successfully resolved.", 'success');
    }
    
    header("Location: dashboard.php");
    exit;
}

// Handle Application Status Update
if (isset($_POST['update_app_status'])) {
    $aid = $_POST['app_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("SELECT a.*, s.service_name FROM applications a JOIN services s ON a.service_id = s.id WHERE a.id = ?");
    $stmt->execute([$aid]);
    $app = $stmt->fetch();
    
    if ($app) {
        $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $stmt->execute([$status, $aid]);
        
        require_once '../php/notifications_engine.php';
        $type = ($status == 'Approved') ? 'success' : (($status == 'Rejected') ? 'error' : 'info');
        createNotification($pdo, $app['user_id'], "Application $status", "Your application for {$app['service_name']} has been marked as $status.", $type);
    }
    header("Location: dashboard.php");
    exit;
}

// Handle Appointment Status Update
if (isset($_POST['update_appt_status'])) {
    $apid = $_POST['appt_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("SELECT app.*, s.service_name FROM appointments app JOIN services s ON app.service_id = s.id WHERE app.id = ?");
    $stmt->execute([$apid]);
    $appt = $stmt->fetch();
    
    if ($appt) {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->execute([$status, $apid]);
        
        require_once '../php/notifications_engine.php';
        $type = ($status == 'Cancelled') ? 'error' : 'success';
        createNotification($pdo, $appt['user_id'], "Appointment $status", "Your appointment for {$appt['service_name']} on {$appt['appointment_date']} has been $status.", $type);
    }
    header("Location: dashboard.php");
    exit;
}

// Fetch Services
$services = $pdo->query("SELECT * FROM services")->fetchAll();

// Fetch User Chat Logs
$chats = $pdo->query("SELECT c.*, u.name as user_name FROM chat_history c JOIN users u ON c.user_id = u.id ORDER BY c.datetime DESC LIMIT 50")->fetchAll();

// Fetch Advanced Data
$appointments = $pdo->query("SELECT a.*, u.name as user_name, s.service_name FROM appointments a JOIN users u ON a.user_id = u.id JOIN services s ON a.service_id = s.id ORDER BY a.created_at DESC LIMIT 10")->fetchAll();
$applications = $pdo->query("SELECT a.*, u.name as user_name, s.service_name FROM applications a JOIN users u ON a.user_id = u.id JOIN services s ON a.service_id = s.id ORDER BY a.updated_at DESC LIMIT 10")->fetchAll();
$complaints = $pdo->query("SELECT c.*, u.name as user_name FROM complaints c JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC LIMIT 10")->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - GovBot</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'gov-dark': '#0f172a',
                        'gov-card': '#1e293b',
                    }
                }
            }
        }
        
        // Check local storage for theme preference
        if (localStorage.getItem('govbot-admin-theme') === 'dark' || (!('govbot-admin-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        } else {
            document.documentElement.classList.remove('dark')
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        
        /* Dark Mode Variables matching citizen portal */
        :root {
            --bg-body: #f3f4f6;
            --bg-card: #ffffff;
            --text-body: #1f2937;
            --text-muted: #6b7280;
            --border: #e5e7eb;
        }
        .dark {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --text-body: #f8fafc;
            --text-muted: #94a3b8;
            --border: #334155;
        }
        
        body { background-color: var(--bg-body); color: var(--text-body); transition: background-color 0.3s, color 0.3s; }
        .admin-card { background-color: var(--bg-card); border-color: var(--border); transition: background-color 0.3s, border-color 0.3s; }
        .admin-text { color: var(--text-body); }
        .admin-muted { color: var(--text-muted); }
        .dark-border { border-color: var(--border); }
    </style>
</head>
<body class="min-h-screen">
    <nav class="bg-blue-900 text-white p-4 shadow-lg flex justify-between items-center px-8 relative z-20">
        <h1 class="text-2xl font-bold italic">GovBot Admin</h1>
        <div class="flex items-center gap-6">
            <button onclick="toggleAdminTheme()" class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center hover:bg-opacity-30 transition">
                <i id="adminThemeIcon" class="fas fa-moon text-xl"></i>
            </button>
            <a href="dashboard.php" class="hover:text-blue-300 font-medium">Dashboard</a>
            <a href="../php/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg text-sm font-semibold transition">Logout</a>
        </div>
    </nav>

    <main class="p-8 max-w-7xl mx-auto space-y-8 relative z-10">
        <!-- Analytics Overview -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="admin-card p-6 rounded-2xl shadow-sm border-l-4 border border-blue-600">
                <p class="admin-muted text-sm font-medium">Total Services</p>
                <h3 class="text-3xl font-bold admin-text"><?php echo count($services); ?></h3>
            </div>
            <div class="admin-card p-6 rounded-2xl shadow-sm border-l-4 border border-green-600">
                <p class="admin-muted text-sm font-medium">Appointments</p>
                <h3 class="text-3xl font-bold admin-text"><?php echo count($appointments); ?></h3>
            </div>
            <div class="admin-card p-6 rounded-2xl shadow-sm border-l-4 border border-yellow-600">
                <p class="admin-muted text-sm font-medium">Applications</p>
                <h3 class="text-3xl font-bold admin-text"><?php echo count($applications); ?></h3>
            </div>
            <div class="admin-card p-6 rounded-2xl shadow-sm border-l-4 border border-red-600">
                <p class="admin-muted text-sm font-medium">Complaints</p>
                <h3 class="text-3xl font-bold admin-text"><?php echo count($complaints); ?></h3>
            </div>
        </div>

        <!-- Appointments Management -->
        <section class="admin-card rounded-2xl shadow-sm overflow-hidden border">
            <div class="p-6 border-b dark-border">
                <h2 class="text-lg font-bold admin-text"><i class="fas fa-calendar-alt text-green-500 mr-2"></i> Managed Appointments</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b dark-border" style="background:var(--bg-body)">
                        <tr>
                            <th class="px-4 py-3 font-semibold admin-muted">User</th>
                            <th class="px-4 py-3 font-semibold admin-muted">Service</th>
                            <th class="px-4 py-3 font-semibold admin-muted">Date/Time</th>
                            <th class="px-4 py-3 font-semibold admin-muted">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark-border admin-text">
                        <?php foreach($appointments as $apt): ?>
                        <tr>
                            <td class="px-4 py-3"><?php echo htmlspecialchars($apt['user_name']); ?></td>
                            <td class="px-4 py-3"><?php echo htmlspecialchars($apt['service_name']); ?></td>
                            <td class="px-4 py-3"><?php echo $apt['appointment_date'] . ' ' . $apt['appointment_time']; ?></td>
                            <td class="px-4 py-3">
                                <form method="POST" class="flex gap-2">
                                    <input type="hidden" name="appt_id" value="<?php echo $apt['id']; ?>">
                                    <select name="status" onchange="this.form.submit()" class="text-xs border dark-border rounded p-1 bg-transparent admin-text focus:ring-2 focus:ring-blue-500 outline-none">
                                        <option value="Scheduled" class="text-gray-800" <?php if($apt['status'] == 'Scheduled') echo 'selected'; ?>>Scheduled</option>
                                        <option value="Completed" class="text-gray-800" <?php if($apt['status'] == 'Completed') echo 'selected'; ?>>Completed</option>
                                        <option value="Cancelled" class="text-gray-800" <?php if($apt['status'] == 'Cancelled') echo 'selected'; ?>>Cancelled</option>
                                    </select>
                                    <input type="hidden" name="update_appt_status">
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- System Activity Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Applications -->
            <section class="admin-card rounded-2xl shadow-sm overflow-hidden border">
                <div class="p-6 border-b dark-border">
                    <h2 class="text-lg font-bold admin-text"><i class="fas fa-file-alt text-blue-500 mr-2"></i> Recent Applications</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b dark-border" style="background:var(--bg-body)">
                            <tr>
                                <th class="px-4 py-3 font-semibold admin-muted">Applicant</th>
                                <th class="px-4 py-3 font-semibold admin-muted">Service</th>
                                <th class="px-4 py-3 font-semibold admin-muted">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y dark-border admin-text">
                            <?php foreach($applications as $app): ?>
                            <tr>
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($app['user_name']); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($app['service_name']); ?></td>
                                <td class="px-4 py-3">
                                    <form method="POST" class="flex gap-2">
                                        <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                        <select name="status" onchange="this.form.submit()" class="text-xs border dark-border rounded p-1 bg-transparent admin-text focus:ring-2 focus:ring-blue-500 outline-none">
                                            <option value="Submitted" class="text-gray-800" <?php if($app['status'] == 'Submitted') echo 'selected'; ?>>Submitted</option>
                                            <option value="Under Verification" class="text-gray-800" <?php if($app['status'] == 'Under Verification') echo 'selected'; ?>>Under Verification</option>
                                            <option value="Approved" class="text-gray-800" <?php if($app['status'] == 'Approved') echo 'selected'; ?>>Approved</option>
                                            <option value="Rejected" class="text-gray-800" <?php if($app['status'] == 'Rejected') echo 'selected'; ?>>Rejected</option>
                                        </select>
                                        <input type="hidden" name="update_app_status">
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Recent Complaints -->
            <section class="admin-card rounded-2xl shadow-sm overflow-hidden border">
                <div class="p-6 border-b dark-border">
                    <h2 class="text-lg font-bold admin-text"><i class="fas fa-exclamation-circle text-red-500 mr-2"></i> Active Complaints</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b dark-border" style="background:var(--bg-body)">
                            <tr>
                                <th class="px-4 py-3 font-semibold admin-muted">Ticket ID</th>
                                <th class="px-4 py-3 font-semibold admin-muted">User</th>
                                <th class="px-4 py-3 font-semibold admin-muted">Description</th>
                                <th class="px-4 py-3 font-semibold admin-muted text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y dark-border admin-text">
                            <?php foreach($complaints as $cmp): ?>
                            <tr>
                                <td class="px-4 py-3 font-bold text-red-600"><?php echo $cmp['ticket_id']; ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($cmp['user_name']); ?></td>
                                <td class="px-4 py-3 truncate max-w-xs text-gray-500" title="<?php echo htmlspecialchars($cmp['description']); ?>"><?php echo htmlspecialchars($cmp['description']); ?></td>
                                <td class="px-4 py-3 text-right">
                                    <?php if($cmp['status'] !== 'Resolved'): ?>
                                    <a href="?resolve_complaint=<?php echo $cmp['id']; ?>" class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded hover:bg-green-200 transition font-bold" onclick="return confirm('Mark as resolved and notify user?')">Resolve</a>
                                    <?php else: ?>
                                    <span class="text-xs text-gray-400 font-bold"><i class="fas fa-check"></i> Resolved</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Service Management -->
        <section class="admin-card rounded-2xl shadow-sm overflow-hidden border">
            <div class="p-6 border-b dark-border flex justify-between items-center">
                <h2 class="text-xl font-bold admin-text">Government Services Database</h2>
                <button onclick="openModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-md transition">
                    + Add New Service
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b dark-border" style="background:var(--bg-body)">
                        <tr>
                            <th class="px-6 py-4 text-xs font-bold admin-muted uppercase">Service Name</th>
                            <th class="px-6 py-4 text-xs font-bold admin-muted uppercase">Category</th>
                            <th class="px-6 py-4 text-xs font-bold admin-muted uppercase">Description</th>
                            <th class="px-6 py-4 text-xs font-bold admin-muted uppercase text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark-border admin-text">
                        <?php foreach($services as $s): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                            <td class="px-6 py-4 font-bold admin-text"><?php echo $s['service_name']; ?></td>
                            <td class="px-6 py-4"><span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-xs font-semibold"><?php echo $s['category']; ?></span></td>
                            <td class="px-6 py-4 text-sm admin-muted truncate max-w-md"><?php echo $s['description']; ?></td>
                            <td class="px-6 py-4 text-right">
                                <button onclick='editService(<?php echo json_encode($s); ?>)' class="text-blue-600 hover:text-blue-800 mr-4 transition"><i class="fas fa-edit"></i></button>
                                <a href="?delete=<?php echo $s['id']; ?>" class="text-red-500 hover:text-red-700 transition" onclick="return confirm('Delete this service completely?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- User Chats -->
        <!-- User Chats -->
        <section class="admin-card rounded-2xl shadow-sm overflow-hidden border">
            <div class="p-6 border-b dark-border">
                <h2 class="text-xl font-bold admin-text"><i class="fas fa-comments text-green-500 mr-2"></i> Recent Chat Logs</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b dark-border" style="background:var(--bg-body)">
                        <tr>
                            <th class="px-6 py-4 text-xs font-bold admin-muted uppercase">User</th>
                            <th class="px-6 py-4 text-xs font-bold admin-muted uppercase">Message</th>
                            <th class="px-6 py-4 text-xs font-bold admin-muted uppercase">Bot Reply</th>
                            <th class="px-6 py-4 text-xs font-bold admin-muted uppercase">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark-border text-sm admin-text">
                        <?php foreach($chats as $c): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                            <td class="px-6 py-4 font-medium"><?php echo htmlspecialchars($c['user_name']); ?></td>
                            <td class="px-6 py-4 italic admin-muted">"<?php echo htmlspecialchars($c['message']); ?>"</td>
                            <td class="px-6 py-4 admin-muted truncate max-w-sm"><?php echo htmlspecialchars(strip_tags($c['bot_reply'])); ?></td>
                            <td class="px-6 py-4 admin-muted whitespace-nowrap"><?php echo date('M d, H:i', strtotime($c['datetime'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- Modal -->
    <div id="serviceModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex flex-col items-center justify-center p-4 z-50">
        <div class="admin-card rounded-2xl w-full max-w-lg overflow-hidden border">
            <div class="p-6 border-b dark-border flex justify-between items-center">
                <h3 id="modalTitle" class="text-lg font-bold admin-text">Add New Service</h3>
                <button onclick="closeModal()" class="admin-muted hover:text-red-500 transition"><i class="fas fa-times text-xl"></i></button>
            </div>
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="service_id" id="service_id">
                <div>
                    <label class="block text-sm font-medium admin-text">Service Name</label>
                    <input type="text" name="service_name" id="service_name" required class="w-full border dark-border rounded-lg mt-1 p-2 outline-none focus:ring-2 focus:ring-blue-500 bg-transparent admin-text">
                </div>
                <div>
                    <label class="block text-sm font-medium admin-text">Category</label>
                    <select name="category" id="category" class="w-full border dark-border rounded-lg mt-1 p-2 outline-none focus:ring-2 focus:ring-blue-500 bg-transparent admin-text">
                        <option class="text-gray-800">Identity</option>
                        <option class="text-gray-800">Finance</option>
                        <option class="text-gray-800">Transport</option>
                        <option class="text-gray-800">Travel</option>
                        <option class="text-gray-800">Social Welfare</option>
                        <option class="text-gray-800">Education</option>
                        <option class="text-gray-800">Support</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium admin-text">Keywords (Comma separated)</label>
                    <input type="text" name="keywords" id="keywords" required placeholder="pan, new pan, tax" class="w-full border dark-border rounded-lg mt-1 p-2 outline-none focus:ring-2 focus:ring-blue-500 bg-transparent admin-text">
                </div>
                <div>
                    <label class="block text-sm font-medium admin-text">Description / Bot Response</label>
                    <textarea name="description" id="description" required rows="4" class="w-full border dark-border rounded-lg mt-1 p-2 outline-none focus:ring-2 focus:ring-blue-500 bg-transparent admin-text"></textarea>
                </div>
                <button type="submit" name="save_service" class="w-full bg-blue-600 text-white font-bold py-3 rounded-lg hover:bg-blue-700 transition shadow-md">Save Service</button>
            </form>
        </div>
    </div>

    <script>
        // Theme Toggle Logic
        function toggleAdminTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('govbot-admin-theme', isDark ? 'dark' : 'light');
            document.getElementById('adminThemeIcon').className = isDark ? 'fas fa-sun text-yellow-300 text-xl' : 'fas fa-moon text-xl';
        }
        
        // Initialize Icon
        if (document.documentElement.classList.contains('dark')) {
            const icon = document.getElementById('adminThemeIcon');
            if (icon) icon.className = 'fas fa-sun text-yellow-300 text-xl';
        }

        const modal = document.getElementById('serviceModal');
        function openModal() {
            document.getElementById('modalTitle').innerText = 'Add New Service';
            document.getElementById('service_id').value = '';
            document.getElementById('service_name').value = '';
            document.getElementById('keywords').value = '';
            document.getElementById('description').value = '';
            modal.classList.remove('hidden');
        }
        function closeModal() { modal.classList.add('hidden'); }
        function editService(s) {
            document.getElementById('modalTitle').innerText = 'Edit Service';
            document.getElementById('service_id').value = s.id;
            document.getElementById('service_name').value = s.service_name;
            document.getElementById('category').value = s.category;
            document.getElementById('keywords').value = s.keywords;
            document.getElementById('description').value = s.description;
            modal.classList.remove('hidden');
        }
    </script>
</body>
</html>
