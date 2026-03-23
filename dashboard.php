<?php
require_once 'php/config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];

// Fetch Summary Metrics
$m_apps = $pdo->query("SELECT count(*) FROM applications WHERE user_id=$user_id")->fetchColumn();
$m_apts = $pdo->query("SELECT count(*) FROM appointments WHERE user_id=$user_id")->fetchColumn();
$m_cmp = $pdo->query("SELECT count(*) FROM complaints WHERE user_id=$user_id")->fetchColumn();

// Fetch Latest Application Timeline Status
$stmt = $pdo->prepare("SELECT s.service_name, a.status FROM applications a JOIN services s ON a.service_id = s.id WHERE a.user_id = ? ORDER BY a.updated_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$latest_app = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GovBot - E-Governance Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== LIGHT MODE (Default) ===== */
        :root {
            --bg-page: #f4f6f9;
            --bg-card: #ffffff;
            --bg-chat: #e5e7eb;
            --bg-bot-bubble: #ffffff;
            --bg-user-bubble: #dcf8c6;
            --bg-sidebar: #ffffff;
            --bg-input: #f9fafb;
            --text-primary: #1a365d;
            --text-body: #374151;
            --text-muted: #6b7280;
            --border: #e5e7eb;
            --card-shadow: 0 1px 3px rgba(0,0,0,0.07);
        }

        /* ===== DARK MODE ===== */
        html.dark {
            --bg-page: #0f172a;
            --bg-card: #1e293b;
            --bg-chat: #1a2639;
            --bg-bot-bubble: #1e293b;
            --bg-user-bubble: #1a4731;
            --bg-sidebar: #1e293b;
            --bg-input: #1e293b;
            --text-primary: #93c5fd;
            --text-body: #e2e8f0;
            --text-muted: #94a3b8;
            --border: #334155;
            --card-shadow: 0 1px 3px rgba(0,0,0,0.4);
        }

        body { font-family: 'Outfit', sans-serif; background-color: var(--bg-page); color: var(--text-body); transition: background-color 0.3s, color 0.3s; }
        .gov-primary { background-color: #1a365d; }
        .gov-accent { background-color: #2f855a; }
        .gov-text-primary { color: var(--text-primary); }
        
        /* Cards */
        .dash-card { background: var(--bg-card); border-color: var(--border); box-shadow: var(--card-shadow); }
        .sidebar-card { background: var(--bg-sidebar); border-color: var(--border); }
        .chat-area-bg { background-color: var(--bg-chat); }
        
        /* Chat bubbles */
        .bg-bot { background-color: var(--bg-bot-bubble); border: 1px solid var(--border); color: var(--text-body); }
        .bg-user { background-color: var(--bg-user-bubble); }
        
        /* Chat input bar */
        .chat-input-bar { background: var(--bg-input); border-color: var(--border); }
        .chat-input { background: var(--bg-card); border-color: var(--border); color: var(--text-body); }
        .chat-input::placeholder { color: var(--text-muted); }
        
        /* Cards text */
        .card-label { color: var(--text-muted); }
        .card-value { color: var(--text-primary); }
        
        /* Sidebar quick cards */
        .quick-card { background: var(--bg-card); border-color: var(--border); }
        .quick-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.15); }
        .quick-card-text { color: var(--text-body); }
        
        /* Helper */
        .dark-border { border-color: var(--border); }
        .dark-text { color: var(--text-muted); }
        .dark-bg { background: var(--bg-card); }
        
        .chat-container { height: calc(100vh - 350px); min-height: 350px; }
        .chat-layout { max-width: 900px; margin: 0 auto; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .theme-toggle { transition: transform 0.3s; }
        .theme-toggle:hover { transform: rotate(20deg); }
        @media (max-width: 1023px) {
            .chat-container { height: calc(100vh - 260px); min-height: 300px; }
            #mobileSidebar { transition: transform 0.3s ease; }
        }
        /* Google Translate bar override */
        body > .skiptranslate { display: none !important; }
        .goog-te-banner-frame { display: none !important; }
        body { top: 0 !important; }
        .goog-te-gadget-simple { background: transparent !important; border: none !important; }
        .goog-te-gadget-simple span, .goog-te-gadget-simple a { display: none !important; }

        /* Language picker */
        #langPicker { position: relative; }
        #langMenu { min-width: 190px; }
    </style>
</head>
<body class="flex flex-col min-h-screen">
    <script>
        // Apply saved theme immediately to prevent flash
        if (localStorage.getItem('govbot-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    <!-- 1. Top Navigation Bar (Header) -->
    <header class="gov-primary text-white p-4 shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto flex justify-between items-center px-2 lg:px-6">
            <div class="flex items-center space-x-3">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/55/Emblem_of_India.svg/200px-Emblem_of_India.svg.png" alt="Gov Logo" class="h-10 w-auto bg-white rounded-full p-1 opacity-90">
                <div class="hidden sm:block">
                    <h1 class="text-xl font-extrabold tracking-wide">DIGITAL PLATFORM</h1>
                    <p class="text-[10px] text-gray-300 uppercase tracking-widest">GovBot Assistant</p>
                </div>
            </div>
            
            <div class="flex items-center gap-5 relative">
                <!-- 🌐 Language Selector -->
                <div id="langPicker" class="relative">
                    <button onclick="toggleLangMenu()" title="Change Language"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-white hover:bg-white hover:bg-opacity-15 transition text-sm font-semibold border border-white border-opacity-25">
                        <i class="fas fa-globe text-base"></i>
                        <span id="activeLangLabel">EN</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </button>
                    <div id="langMenu" class="hidden absolute right-0 top-11 bg-white rounded-xl shadow-2xl border border-gray-100 overflow-hidden z-50 text-black">
                        <div class="px-4 py-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest bg-gray-50 border-b">Select Language</div>
                        <div class="py-1" id="langList"></div>
                    </div>
                </div>

                <!-- 🌙 Dark Mode Toggle -->
                <button id="themeToggle" onclick="toggleTheme()" title="Toggle Dark/Light Mode" class="theme-toggle relative p-2 text-white hover:text-yellow-300 transition">
                    <i id="themeIcon" class="fas fa-moon text-xl"></i>
                </button>

                <!-- 🍔 Mobile Sidebar Toggle -->
                <button id="menuToggle" onclick="toggleSidebar()" class="lg:hidden p-2 text-white hover:text-gray-300 transition" title="Menu">
                    <i class="fas fa-bars text-xl"></i>
                </button>

                <!-- Notifications Bell -->
                <button id="notifBtn" class="relative p-2 text-white hover:text-gray-300 transition">
                    <i class="fas fa-bell text-xl"></i>
                    <span id="notifBadge" class="hidden absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full border-2 border-[#1a365d]">0</span>
                </button>
                
                <!-- Notifications Dropdown -->
                <div id="notifDropdown" class="hidden absolute top-12 right-10 w-80 bg-white rounded-xl shadow-2xl border border-gray-100 overflow-hidden text-black z-50">
                    <div class="p-3 bg-gray-50 border-b flex justify-between items-center">
                        <h3 class="font-bold text-gray-800 text-sm">Notifications</h3>
                        <button onclick="markNotificationRead()" class="text-xs text-blue-600 font-semibold hover:underline">Mark read</button>
                    </div>
                    <div id="notifList" class="max-h-80 overflow-y-auto">
                        <div class="p-4 text-center text-sm text-gray-500">Loading...</div>
                    </div>
                </div>

                <!-- User Profile & Logout -->
                <div class="hidden md:flex items-center gap-3 border-l border-blue-800 pl-4">
                    <div class="w-8 h-8 rounded-full bg-white text-blue-900 flex items-center justify-center font-bold text-sm">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                    <span class="font-medium text-sm"><?php echo htmlspecialchars($user_name); ?></span>
                </div>
                <a href="php/logout.php" title="Logout" class="hover:text-red-300 ml-2 transition">
                    <i class="fas fa-sign-out-alt text-xl"></i>
                </a>
            </div>
        </div>
    </header>

    <main class="flex-grow p-4 lg:p-6 max-w-7xl mx-auto w-full">
        
        <!-- 2. Dashboard Summary Section (Top Cards) -->
        <section class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="dash-card p-4 rounded-2xl border flex items-center justify-between">
                <div>
                    <p class="text-xs card-label font-semibold uppercase tracking-wide">Applications</p>
                    <h3 class="text-2xl font-extrabold gov-text-primary mt-1"><?php echo $m_apps; ?></h3>
                </div>
                <div class="w-10 h-10 rounded-full bg-blue-50 flex items-center justify-center text-blue-600">
                    <i class="fas fa-file-alt"></i>
                </div>
            </div>
            <div class="dash-card p-4 rounded-2xl border flex items-center justify-between">
                <div>
                    <p class="text-xs card-label font-semibold uppercase tracking-wide">Appointments</p>
                    <h3 class="text-2xl font-extrabold gov-text-primary mt-1"><?php echo $m_apts; ?></h3>
                </div>
                <div class="w-10 h-10 rounded-full bg-green-50 flex items-center justify-center text-green-600">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>
            <div class="dash-card p-4 rounded-2xl border flex items-center justify-between">
                <div>
                    <p class="text-xs card-label font-semibold uppercase tracking-wide">Complaints</p>
                    <h3 class="text-2xl font-extrabold gov-text-primary mt-1"><?php echo $m_cmp; ?></h3>
                </div>
                <div class="w-10 h-10 rounded-full bg-red-50 flex items-center justify-center text-red-600">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
            </div>
            <div class="dash-card p-4 rounded-2xl border flex items-center justify-between cursor-pointer hover:opacity-90 transition" onclick="sendQuickMsg('recommend scheme')">
                <div>
                    <p class="text-xs card-label font-semibold uppercase tracking-wide">Eligible Schemes</p>
                    <h3 class="text-2xl font-extrabold text-blue-500 mt-1">Check <i class="fas fa-arrow-right text-sm ml-1"></i></h3>
                </div>
                <div class="w-10 h-10 rounded-full bg-yellow-50 flex items-center justify-center text-yellow-600">
                    <i class="fas fa-hand-holding-heart"></i>
                </div>
            </div>
        </section>

        <!-- Mobile Sidebar Overlay -->
        <div id="sidebarOverlay" class="hidden fixed inset-0 bg-black bg-opacity-40 z-40 lg:hidden" onclick="toggleSidebar()"></div>

        <!-- Mobile Sidebar -->
        <div id="mobileSidebar" class="fixed top-0 left-0 h-full w-72 z-50 shadow-2xl transform -translate-x-full lg:hidden overflow-y-auto" style="background:var(--bg-sidebar)">
            <div class="gov-primary text-white p-4 flex justify-between items-center">
                <h3 class="font-bold">⚡ Quick Services</h3>
                <button onclick="toggleSidebar()" class="text-white"><i class="fas fa-times text-xl"></i></button>
            </div>
            <div class="p-4 space-y-2">
                <button onclick="sendQuickMsg('Aadhaar Registration');toggleSidebar()" class="quick-card w-full flex items-center gap-3 p-3 rounded-xl border transition-all text-left group"><div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600"><i class="fas fa-id-card"></i></div><span class="text-sm font-semibold quick-card-text">Aadhaar Services</span></button>
                <button onclick="sendQuickMsg('Apply PAN Card');toggleSidebar()" class="quick-card w-full flex items-center gap-3 p-3 rounded-xl border transition-all text-left group"><div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center text-green-600"><i class="fas fa-money-check"></i></div><span class="text-sm font-semibold quick-card-text">PAN Card</span></button>
                <button onclick="sendQuickMsg('Passport application');toggleSidebar()" class="quick-card w-full flex items-center gap-3 p-3 rounded-xl border transition-all text-left group"><div class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600"><i class="fas fa-passport"></i></div><span class="text-sm font-semibold quick-card-text">Passport</span></button>
                <button onclick="sendQuickMsg('Driving License');toggleSidebar()" class="quick-card w-full flex items-center gap-3 p-3 rounded-xl border transition-all text-left group"><div class="w-8 h-8 rounded-full bg-orange-100 flex items-center justify-center text-orange-600"><i class="fas fa-car"></i></div><span class="text-sm font-semibold quick-card-text">Driving Licence</span></button>
                <button onclick="sendQuickMsg('Farmer Schemes');toggleSidebar()" class="quick-card w-full flex items-center gap-3 p-3 rounded-xl border transition-all text-left group"><div class="w-8 h-8 rounded-full bg-yellow-100 flex items-center justify-center text-yellow-600"><i class="fas fa-tractor"></i></div><span class="text-sm font-semibold quick-card-text">Kisan Schemes</span></button>
                <button onclick="sendQuickMsg('track status');toggleSidebar()" class="quick-card w-full flex items-center gap-3 p-3 rounded-xl border transition-all text-left group"><div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center text-purple-600"><i class="fas fa-search"></i></div><span class="text-sm font-semibold quick-card-text">Track Status</span></button>
                <button onclick="sendQuickMsg('road complaint');toggleSidebar()" class="quick-card w-full flex items-center gap-3 p-3 rounded-xl border transition-all text-left group"><div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center text-red-600"><i class="fas fa-exclamation-circle"></i></div><span class="text-sm font-semibold quick-card-text">Lodge Complaint</span></button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Left Column: Quick Services & Status Card -->
            <div class="lg:col-span-3 space-y-6">
                <!-- 3. Quick Services Panel -->
                <div class="sidebar-card rounded-2xl shadow-sm border p-5">
                    <h3 class="text-sm font-bold mb-4 border-b dark-border pb-2" style="color:var(--text-body)">Quick Services</h3>
                    <div class="grid grid-cols-2 lg:grid-cols-1 gap-3">
                        <button onclick="sendQuickMsg('Aadhaar Registration')" class="quick-card flex items-center gap-3 p-3 rounded-xl border transition-all text-left group">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition"><i class="fas fa-id-card"></i></div>
                            <span class="text-sm font-semibold quick-card-text">Aadhaar Services</span>
                        </button>
                        <button onclick="sendQuickMsg('Apply PAN Card')" class="quick-card flex items-center gap-3 p-3 rounded-xl border transition-all text-left group">
                            <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center text-green-600 group-hover:bg-green-600 group-hover:text-white transition"><i class="fas fa-money-check"></i></div>
                            <span class="text-sm font-semibold quick-card-text">PAN Card</span>
                        </button>
                        <button onclick="sendQuickMsg('Passport application')" class="quick-card flex items-center gap-3 p-3 rounded-xl border transition-all text-left group">
                            <div class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition"><i class="fas fa-passport"></i></div>
                            <span class="text-sm font-semibold quick-card-text">Passport Entry</span>
                        </button>
                        <button onclick="sendQuickMsg('Farmer Schemes')" class="quick-card flex items-center gap-3 p-3 rounded-xl border transition-all text-left group">
                            <div class="w-8 h-8 rounded-full bg-yellow-100 flex items-center justify-center text-yellow-600 group-hover:bg-yellow-600 group-hover:text-white transition"><i class="fas fa-tractor"></i></div>
                            <span class="text-sm font-semibold quick-card-text">Kisan Schemes</span>
                        </button>
                    </div>
                </div>

                <!-- 6. Application Status Panel -->
                <div class="sidebar-card rounded-2xl shadow-sm border p-5">
                    <h3 class="text-sm font-bold mb-4 border-b dark-border pb-2" style="color:var(--text-body)">Recent Application</h3>
                    <?php if($latest_app): ?>
                        <div class="mb-4">
                            <h4 class="font-bold text-blue-600 dark:text-blue-400"><?php echo htmlspecialchars($latest_app['service_name']); ?></h4>
                            <p class="text-xs mt-1" style="color:var(--text-muted)">Status Timeline</p>
                        </div>
                        <div class="relative border-l-2 ml-3 space-y-4" style="border-color:var(--border)">
                            <!-- Timeline items based on generic flow -->
                            <div class="relative pl-4">
                                <div class="absolute w-3 h-3 bg-green-500 rounded-full -left-[7px] top-1"></div>
                                <p class="text-xs font-bold" style="color:var(--text-body)">Submitted</p>
                            </div>
                            <div class="relative pl-4">
                                <div class="absolute w-3 h-3 <?php echo ($latest_app['status'] == 'Submitted') ? 'bg-gray-400 dark:bg-gray-600' : 'bg-green-500'; ?> rounded-full -left-[7px] top-1"></div>
                                <p class="text-xs font-bold" style="color:<?php echo ($latest_app['status'] == 'Submitted') ? 'var(--text-muted)' : 'var(--text-body)'; ?>">Under Verification</p>
                            </div>
                        </div>
                        <button onclick="sendQuickMsg('track application')" class="w-full mt-4 text-xs font-bold text-center text-blue-600 dark:text-blue-400 hover:underline">View All Details</button>
                    <?php else: ?>
                        <p class="text-xs text-center py-4" style="color:var(--text-muted)">No active applications found.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 4. Main Chatbot Section (Center UI) -->
            <div class="lg:col-span-9 bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden flex flex-col chat-layout w-full h-full relative">
                
                <!-- Chat Header -->
                <div class="p-4 gov-primary text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="relative">
                            <div class="w-10 h-10 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                                <i class="fas fa-robot text-xl"></i>
                            </div>
                            <div class="absolute bottom-0 right-0 w-3 h-3 bg-green-400 border-2 border-transparent rounded-full"></div>
                        </div>
                        <div>
                            <h3 class="font-bold text-lg leading-tight">GovBot Service Assistant</h3>
                            <span id="botStatus" class="text-xs text-green-300 font-medium">● Online</span>
                        </div>
                    </div>
                    <div class="flex gap-4">
                        <button class="text-white hover:text-gray-300 transition-colors"><i class="fas fa-search"></i></button>
                        <button class="text-white hover:text-gray-300 transition-colors"><i class="fas fa-ellipsis-v"></i></button>
                    </div>
                </div>

                <!-- Chat Messages Area -->
                <div id="chatWindow" class="flex-grow p-4 overflow-y-auto space-y-4 chat-container chat-area-bg" style="background-image: url('https://www.transparenttextures.com/patterns/cubes.png');opacity-blend:multiply;">
                    <!-- Welcome Initial Message -->
                    <div class="flex justify-start">
                        <div class="message-bubble bg-bot p-4 rounded-3xl rounded-tl-sm shadow-md max-w-[80%]">
                            <p class="text-sm leading-relaxed" style="color:var(--text-body)">Namaste <b><?php echo htmlspecialchars($user_name); ?></b>! 👋 I am <b>GovBot</b>, your digital assistant for e-governance services.</p>
                            <p class="text-sm mt-2" style="color:var(--text-body)">You can ask me to: <br>
                                🔹 Book appointments<br>
                                🔹 Track applications<br>
                                🔹 Register complaints<br>
                                🔹 Find government schemes
                            </p>
                            <div class="flex flex-wrap gap-2 mt-3 border-t pt-2" style="border-color:var(--border)">
                                <button onclick="sendQuickMsg('Aadhaar')" class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 border border-blue-200 hover:bg-blue-200 transition">🪪 Aadhaar</button>
                                <button onclick="sendQuickMsg('passport')" class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 border border-blue-200 hover:bg-blue-200 transition">🛂 Passport</button>
                                <button onclick="sendQuickMsg('help')" class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 border border-blue-200 hover:bg-blue-200 transition">❓ Help</button>
                                <button onclick="sendQuickMsg('track status')" class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 border border-blue-200 hover:bg-blue-200 transition">📊 Track</button>
                            </div>
                            <span class="text-[10px] text-gray-400 mt-2 block text-right">System Message</span>
                        </div>
                    </div>
                </div>

                <!-- Typing Indicator -->
                <div id="typingIndicator" class="hidden px-6 py-2 bg-transparent absolute bottom-[80px]">
                    <div class="px-4 py-2 rounded-2xl rounded-bl-sm shadow-sm inline-flex items-center space-x-2" style="background:var(--bg-bot-bubble);border:1px solid var(--border)">
                        <div class="w-1.5 h-1.5 bg-gray-500 rounded-full animate-bounce"></div>
                        <div class="w-1.5 h-1.5 bg-gray-500 rounded-full animate-bounce [animation-delay:0.2s]"></div>
                        <div class="w-1.5 h-1.5 bg-gray-500 rounded-full animate-bounce [animation-delay:0.4s]"></div>
                    </div>
                </div>

                <!-- 5. Chat Input Area (Bottom Fixed) -->
                <div class="p-4 chat-input-bar border-t">
                    <form id="chatForm" class="flex items-center space-x-3 max-w-4xl mx-auto">
                        <button type="button" class="text-gray-400 hover:text-gray-300 transition shrink-0"><i class="fas fa-paperclip text-xl"></i></button>
                        <div class="flex-grow relative">
                            <input type="text" id="userInput" autocomplete="off" placeholder="Type a message (e.g. track passport)..." class="w-full px-5 py-3 rounded-full chat-input focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none shadow-sm text-sm transition-all">
                        </div>
                        <button type="button" onclick="voiceInput()" id="micBtn" class="w-10 h-10 border dark-border rounded-full flex items-center justify-center hover:opacity-80 transition-colors shrink-0" style="background:var(--bg-card);color:var(--text-body)">
                            <i class="fas fa-microphone"></i>
                        </button>
                        <button type="submit" class="w-12 h-12 gov-primary text-white rounded-full flex items-center justify-center hover:bg-blue-800 shadow-md transition-all shrink-0">
                            <i class="fas fa-paper-plane ml-[-2px]"></i>
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </main>

    <!-- APPLICATION FORM MODAL -->
    <div id="applyModal" class="fixed inset-0 bg-black bg-opacity-60 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden">
            <div class="gov-primary text-white p-5 flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-bold">📝 Online Application Form</h3>
                    <p id="applyServiceName" class="text-xs text-blue-200 mt-0.5">Loading service...</p>
                </div>
                <button onclick="closeApplyModal()" class="text-white hover:text-gray-300 text-xl">&times;</button>
            </div>
            <form id="applyForm" class="p-6 space-y-4">
                <input type="hidden" id="applyServiceId" name="service_id">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Full Name *</label>
                        <input type="text" id="applyName" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Aadhaar No. *</label>
                        <input type="text" id="applyAadhaar" required maxlength="12" placeholder="12-digit number" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Date of Birth *</label>
                        <input type="date" id="applyDob" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Mobile Number *</label>
                        <input type="tel" id="applyMobile" required maxlength="10" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Permanent Address *</label>
                    <textarea id="applyAddress" required rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-2">Upload Documents (Identity/Address Proof) *</label>
                    
                    <div class="grid grid-cols-2 gap-3 mb-2">
                        <!-- Gallery / File Upload Button -->
                        <button type="button" onclick="document.getElementById('applyFile').click()" class="flex flex-col items-center justify-center p-3 border-2 border-dashed border-blue-300 bg-blue-50 rounded-xl hover:bg-blue-100 transition text-blue-700">
                            <i class="fas fa-folder-open text-xl mb-1"></i>
                            <span class="text-xs font-bold">Gallery / Files</span>
                        </button>
                        
                        <!-- Camera Capture Button -->
                        <button type="button" onclick="openCamera()" class="flex flex-col items-center justify-center p-3 border-2 border-dashed border-green-300 bg-green-50 rounded-xl hover:bg-green-100 transition text-green-700">
                            <i class="fas fa-camera text-xl mb-1"></i>
                            <span class="text-xs font-bold">Take Photo</span>
                        </button>
                    </div>

                    <!-- Hidden actual file input -->
                    <input type="file" id="applyFile" accept="image/jpeg, image/png, application/pdf" class="hidden" onchange="handleFileSelect(event)">
                    
                    <!-- Preview Area -->
                    <div id="filePreviewArea" class="hidden relative mt-2 border border-gray-200 rounded-lg p-2 bg-gray-50 flex items-center gap-3">
                        <img id="imagePreview" src="" class="hidden w-12 h-12 object-cover rounded shadow-sm border border-gray-300">
                        <div id="pdfIcon" class="hidden w-12 h-12 bg-red-100 text-red-600 items-center justify-center rounded shadow-sm border border-red-200">
                            <i class="fas fa-file-pdf text-xl"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p id="fileName" class="text-sm font-semibold text-gray-800 truncate">filename.jpg</p>
                            <p id="fileSize" class="text-xs text-gray-500">1.2 MB</p>
                        </div>
                        <button type="button" onclick="clearFileSelection()" class="text-red-500 hover:text-red-700 p-2">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="w-full gov-primary text-white font-bold py-3 rounded-xl hover:bg-blue-800 transition text-sm shadow-md">
                    <i class="fas fa-paper-plane mr-2"></i> Submit Application
                </button>
            </form>
        </div>
    </div>

    <!-- CAMERA CAPTURE MODAL -->
    <div id="cameraModal" class="fixed inset-0 bg-black z-[100] hidden flex-col items-center justify-center p-4">
        <div class="w-full max-w-md bg-black rounded-2xl overflow-hidden relative">
            <div class="absolute top-4 right-4 z-10">
                <button onclick="closeCamera()" class="w-10 h-10 bg-black bg-opacity-50 text-white rounded-full flex items-center justify-center hover:bg-opacity-80 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="relative bg-gray-900 aspect-[3/4] w-full flex items-center justify-center">
                <video id="cameraStream" autoplay playsinline class="w-full h-full object-cover"></video>
                <canvas id="cameraCanvas" class="hidden w-full h-full object-cover"></canvas>
            </div>
            
            <div class="p-6 pb-8 text-center bg-black">
                <!-- Capture state -->
                <div id="captureControls">
                    <button onclick="takePhoto()" class="w-16 h-16 bg-white rounded-full border-4 border-gray-400 hover:scale-105 transition transform shadow-[0_0_15px_rgba(255,255,255,0.5)]"></button>
                    <p class="text-white text-sm mt-4 font-medium">Position document in frame</p>
                </div>
                <!-- Review state (hidden by default) -->
                <div id="reviewControls" class="hidden flex justify-center gap-6">
                    <button onclick="retakePhoto()" class="px-6 py-3 bg-gray-700 text-white font-bold rounded-xl hover:bg-gray-600 transition flex items-center gap-2">
                        <i class="fas fa-redo"></i> Retake
                    </button>
                    <button onclick="confirmPhoto()" class="px-6 py-3 gov-accent text-white font-bold rounded-xl hover:bg-green-600 transition flex items-center gap-2">
                        <i class="fas fa-check"></i> Use Photo
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>

    <!-- ═══ GOOGLE TRANSLATE ═══════════════════════════════════ -->
    <!-- Hidden div that Google Translate attaches to -->
    <div id="google_translate_element" style="display:none"></div>

    <script type="text/javascript">
    // ── Google Translate Initialization ──────────────────────
    function googleTranslateElementInit() {
        new google.translate.TranslateElement({
            pageLanguage: 'en',
            autoDisplay: false
        }, 'google_translate_element');
    }
    </script>
    <script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

    <script>
    // ── Language Data ─────────────────────────────────────────
    const LANGUAGES = [
        { code: 'en', label: 'English',   native: 'English',    flag: '🇬🇧' },
        { code: 'hi', label: 'Hindi',     native: 'हिंदी',       flag: '🇮🇳' },
        { code: 'te', label: 'Telugu',    native: 'తెలుగు',      flag: '🇮🇳' },
        { code: 'ta', label: 'Tamil',     native: 'தமிழ்',       flag: '🇮🇳' },
        { code: 'kn', label: 'Kannada',   native: 'ಕನ್ನಡ',       flag: '🇮🇳' },
        { code: 'bn', label: 'Bengali',   native: 'বাংলা',       flag: '🇮🇳' },
        { code: 'mr', label: 'Marathi',   native: 'मराठी',       flag: '🇮🇳' },
        { code: 'gu', label: 'Gujarati',  native: 'ગુજરાતી',     flag: '🇮🇳' },
        { code: 'pa', label: 'Punjabi',   native: 'ਪੰਜਾਬੀ',      flag: '🇮🇳' },
        { code: 'ml', label: 'Malayalam', native: 'മലയാളം',      flag: '🇮🇳' },
        { code: 'ur', label: 'Urdu',      native: 'اردو',        flag: '🇵🇰' },
        { code: 'or', label: 'Odia',      native: 'ଓଡ଼ିଆ',       flag: '🇮🇳' },
    ];

    // ── Populate dropdown ─────────────────────────────────────
    const langList = document.getElementById('langList');
    const activeLangLabel = document.getElementById('activeLangLabel');
    const savedLang = localStorage.getItem('govbot-lang') || 'en';

    LANGUAGES.forEach(lang => {
        const btn = document.createElement('button');
        btn.className = 'w-full flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-blue-50 transition text-left';
        btn.innerHTML = `<span class="text-lg">${lang.flag}</span>
                         <div class="flex flex-col"><span class="font-semibold text-gray-800">${lang.native}</span>
                         <span class="text-xs text-gray-400">${lang.label}</span></div>`;
        btn.addEventListener('click', () => setLanguage(lang));
        if (lang.code === savedLang) btn.classList.add('bg-blue-50');
        langList.appendChild(btn);
    });

    // ── Toggle dropdown ───────────────────────────────────────
    window.toggleLangMenu = () => {
        document.getElementById('langMenu').classList.toggle('hidden');
    };
    // Close when clicking outside
    document.addEventListener('click', e => {
        const picker = document.getElementById('langPicker');
        if (picker && !picker.contains(e.target)) {
            document.getElementById('langMenu').classList.add('hidden');
        }
    });

    // ── Apply language via Google Translate cookie ────────────
    function setLanguage(lang) {
        localStorage.setItem('govbot-lang', lang.code);
        activeLangLabel.textContent = lang.code.toUpperCase();
        document.getElementById('langMenu').classList.add('hidden');

        if (lang.code === 'en') {
            // Reset to English — clear the cookie
            const expires = new Date(0).toUTCString();
            document.cookie = `googtrans=; expires=${expires}; path=/`;
            document.cookie = `googtrans=; expires=${expires}; path=/; domain=${location.hostname}`;
            location.reload();
        } else {
            // Set Google Translate cookie
            document.cookie = `googtrans=/en/${lang.code}; path=/`;
            document.cookie = `googtrans=/en/${lang.code}; path=/; domain=${location.hostname}`;
            location.reload();
        }
    }

    // ── Restore saved language on load ────────────────────────
    (function restoreLang() {
        const saved = LANGUAGES.find(l => l.code === savedLang);
        if (saved) activeLangLabel.textContent = saved.code.toUpperCase();
    })();
    </script>
</body>
</html>
