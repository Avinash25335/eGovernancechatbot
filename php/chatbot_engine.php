<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Helper to save history
function saveHistory($pdo, $u_id, $msg, $reply, $type = 'text', $meta = null) {
    $stmt = $pdo->prepare("INSERT INTO chat_history (user_id, message, bot_reply, reply_type, meta_data) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$u_id, $msg, $reply, $type, $meta]);
}

if (isset($_POST['message'])) {
    $user_message = trim($_POST['message']);
    $msg_lower = strtolower($user_message);
    
    if (empty($user_message)) {
        echo json_encode(['status' => 'error', 'message' => 'Empty message.']);
        exit;
    }

    $response = [
        'status' => 'success',
        'reply' => "🤔 I'm not sure about that. Try asking about <b>Aadhaar, PAN, Passport, Driving License, Complaints</b> or type <b>'help'</b> to see all options.",
        'type' => 'text',
        'buttons' => [],
        'chips' => [],
        'timestamp' => date('h:i A')
    ];

    // 0. GREETINGS
    $greetings = ['hi', 'hello', 'hey', 'namaste', 'start', 'good morning', 'good evening'];
    if (in_array($msg_lower, $greetings) || strpos($msg_lower, 'good morning') !== false || strpos($msg_lower, 'good evening') !== false) {
        $hour = (int)date('H');
        $greet = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
        $response['reply'] = "$greet, <b>" . htmlspecialchars($user_name) . "</b>! 👋 I am <b>GovBot</b>, your Digital Government Assistant.<br><br>📌 I can help you with:<br>🔹 Apply for government services<br>🔹 Book appointments<br>🔹 Track applications<br>🔹 Register complaints<br>🔹 Find eligible schemes";
        $response['chips'] = ['🪪 Aadhaar', '🧾 PAN Card', '🛂 Passport', '📅 Book Appointment', '📢 Complaint', '📊 Track Status'];
    }
    // HELP
    elseif ($msg_lower === 'help' || strpos($msg_lower, 'what can you') !== false) {
        $response['reply'] = "🤖 <b>GovBot can help you with:</b><br><br>" .
            "🪪 <b>Identity:</b> Aadhaar, PAN Card, Voter ID<br>" .
            "🛂 <b>Travel:</b> Passport, Visa<br>" .
            "🚗 <b>Transport:</b> Driving Licence, RC Book<br>" .
            "🌾 <b>Welfare:</b> Kisan Schemes, Scholarships, Pension<br>" .
            "📢 <b>Complaints:</b> Road, Electricity, Water<br>" .
            "📊 <b>Tracking:</b> Application & Appointment status<br><br>" .
            "Just type any keyword to get started!";
        $response['chips'] = ['🪪 Aadhaar', '🛂 Passport', '🌾 Kisan Scheme', '📢 Complaint', '📊 Track Status'];
    }
    // THANKS
    elseif (in_array($msg_lower, ['thanks', 'thank you', 'ok', 'okay', 'done', 'bye', 'goodbye'])) {
        $response['reply'] = "You're welcome! 😊 Is there anything else I can help you with? Type <b>'help'</b> anytime to see services.";
        $response['chips'] = ['🏠 Back to Home', '📊 Track Status', '📢 Register Complaint'];
    }
    // 1. APPLICATION & APPOINTMENT TRACKING
    elseif (strpos($msg_lower, 'track') !== false || strpos($msg_lower, 'status') !== false || strpos($msg_lower, 'my application') !== false || strpos($msg_lower, 'my appointment') !== false) {
        $stmt = $pdo->prepare("SELECT a.*, s.service_name FROM applications a JOIN services s ON a.service_id = s.id WHERE a.user_id = ? ORDER BY a.created_at DESC");
        $stmt->execute([$user_id]);
        $apps = $stmt->fetchAll();

        $stmt2 = $pdo->prepare("SELECT app.*, s.service_name FROM appointments app JOIN services s ON app.service_id = s.id WHERE app.user_id = ? ORDER BY app.appointment_date ASC");
        $stmt2->execute([$user_id]);
        $appointments = $stmt2->fetchAll();

        $html = "";
        $statusSteps = ['Submitted', 'Under Verification', 'Approved', 'Completed'];
        
        if (count($apps) > 0) {
            $html .= "📋 <b>Your Application Status:</b><br><br>";
            foreach($apps as $app) {
                $currentStep = array_search($app['status'], $statusSteps);
                if ($currentStep === false) $currentStep = 0;
                $progress = (int)(($currentStep / (count($statusSteps)-1)) * 100);
                $html .= "<div class='mb-4 p-2 rounded-lg bg-blue-50' style='background:rgba(59,130,246,0.07)'>";
                $html .= "<b style='color:var(--text-primary)'>{$app['service_name']}</b><br>";
                $html .= "<div style='display:flex;justify-content:space-between;font-size:10px;color:#6b7280;margin:6px 0 2px'>";
                foreach($statusSteps as $i => $step) {
                    $color = ($i <= $currentStep) ? '#2563eb' : '#d1d5db';
                    $html .= "<span style='color:{$color};font-weight:" . ($i == $currentStep ? 'bold' : 'normal') . "'>" . ($i+1) . ". $step</span>";
                }
                $html .= "</div>";
                $html .= "<div style='background:#e5e7eb;border-radius:9999px;height:8px'><div style='background:#2563eb;height:8px;border-radius:9999px;width:{$progress}%;transition:width 0.5s'></div></div>";
                $html .= "<p style='font-size:11px;text-align:right;color:#1d4ed8;font-weight:600;margin-top:4px'>{$app['status']}</p>";
                $html .= "</div>";
            }
        }

        if (count($appointments) > 0) {
            $html .= "📅 <b>Upcoming Appointments:</b><br>";
            foreach($appointments as $apppt) {
                $aDate = date('D, d M Y', strtotime($apppt['appointment_date']));
                $html .= "<div style='font-size:13px;margin:4px 0'>🗓️ <b>{$apppt['service_name']}</b> — $aDate at {$apppt['appointment_time']}</div>";
            }
        }

        if (!$html) {
            $response['reply'] = "📭 You have no active applications or appointments yet.<br><br>Would you like to apply for a service?";
            $response['chips'] = ['🪪 Aadhaar', '🧾 PAN Card', '🛂 Passport', '🚗 Driving Licence'];
        } else {
            $response['reply'] = $html;
            $response['chips'] = ['📢 Register Complaint', '🔄 Refresh Status', '🌾 Check Schemes'];
        }
    }
    // 2. COMPLAINT SYSTEM
    elseif (strpos($msg_lower, 'complaint') !== false || strpos($msg_lower, 'ticket') !== false || strpos($msg_lower, 'road') !== false || strpos($msg_lower, 'electric') !== false || strpos($msg_lower, 'water') !== false || strpos($msg_lower, 'pothole') !== false || strpos($msg_lower, 'light') !== false) {
        
        if (preg_match('/gov\d{5}/i', $msg_lower, $matches)) {
            $ticket = strtoupper($matches[0]);
            $stmt = $pdo->prepare("SELECT * FROM complaints WHERE ticket_id = ? AND user_id = ?");
            $stmt->execute([$ticket, $user_id]);
            $complaint = $stmt->fetch();
            
            if ($complaint) {
                $statusLabels = [
                    'Open' => '📌 Registered & Pending Dept Assignment',
                    'In Progress' => '🚧 Under Dept Review / On-Site Verification',
                    'Resolved' => '✅ Resolution Completed & Verified',
                    'Closed' => '🔒 Case Archived'
                ];
                $label = $statusLabels[$complaint['status']] ?? $complaint['status'];
                $statusColor = $complaint['status'] === 'Resolved' ? '#16a34a' : '#ea580c';
                $response['reply'] = "🎫 <b>Ticket: $ticket</b><br>Status: <span style='color:$statusColor;font-weight:bold'>$label</span><br><small style='color:#6b7280'>Issue: {$complaint['description']}</small>";
            } else {
                $response['reply'] = "❌ No complaint with ID <b>$ticket</b> found for your account. Please check the Ticket ID.";
            }
        }
        elseif ((strpos($msg_lower, 'road') !== false || strpos($msg_lower, 'pothole') !== false || strpos($msg_lower, 'electric') !== false || strpos($msg_lower, 'water') !== false || strpos($msg_lower, 'light') !== false) && strpos($msg_lower, 'location') === false && strpos($msg_lower, 'complaint:') === false) {
            $issue = strpos($msg_lower, 'road') !== false || strpos($msg_lower, 'pothole') !== false ? 'road / pothole' : (strpos($msg_lower, 'electric') !== false ? 'electricity' : (strpos($msg_lower, 'water') !== false ? 'water supply' : 'street light'));
            $response['reply'] = "⚠️ I've noted your <b>$issue issue</b>.<br><br>To register this officially, please provide the <b>exact location or area name</b>.<br><br>Reply: <b>Location: [Your Area/Landmark]</b>";
        }
        elseif (strpos($msg_lower, 'complaint:') === 0 || strpos($msg_lower, 'location:') === 0) {
            $desc = $user_message;
            $ticket_id = 'GOV' . rand(10000, 99999);
            $stmt = $pdo->prepare("INSERT INTO complaints (ticket_id, user_id, description) VALUES (?, ?, ?)");
            $stmt->execute([$ticket_id, $user_id, $desc]);
            require_once 'notifications_engine.php';
            createNotification($pdo, $user_id, '📢 Complaint Registered', "Ticket $ticket_id has been generated. We will update you on resolution.", 'warning');
            $response['reply'] = "✅ <b>Complaint Registered Successfully!</b><br><br>🎫 Your Ticket ID: <b style='color:#2563eb;font-size:16px'>$ticket_id</b><br><br>📩 The department has been notified and will verify your complaint. You'll receive a notification when resolved.<br><br><small style='color:#6b7280'>Save your ticket ID to track progress.</small>";
            $response['chips'] = ['📊 Track Status', '📢 New Complaint', '🌾 Check Schemes'];
        } else {
            $response['reply'] = "📢 <b>Complaint Registration</b><br><br>You can lodge complaints for:<br>🛣️ Road damage / Potholes<br>💡 Electricity issues<br>💧 Water supply problems<br>🔦 Street lights<br><br>To register, type: <b>Complaint: [Description]</b><br><br>Or to check a ticket: type your <b>Ticket ID (e.g. GOV12345)</b>";
            $response['chips'] = ['🛣️ Road Problem', '💡 Electricity Issue', '💧 Water Problem'];
        }
    }
    // 3. SCHEMES
    elseif (strpos($msg_lower, 'scheme') !== false || strpos($msg_lower, 'recommend') !== false || strpos($msg_lower, 'yojana') !== false || strpos($msg_lower, 'pension') !== false || strpos($msg_lower, 'scholarship') !== false || strpos($msg_lower, 'farmer') !== false || strpos($msg_lower, 'kisan') !== false) {
        $response['reply'] = "🌾 <b>Government Schemes Finder</b><br><br>Based on demographics, you may be eligible for:<br><br>🌾 <b>PM-Kisan Samman Nidhi</b> — ₹6000/year for farmers<br>🎓 <b>NSP Scholarship</b> — For students in class 9 onwards<br>👴 <b>Atal Pension Yojana</b> — Retirement pension plan<br>💼 <b>MUDRA Loan</b> — Business startup up to ₹10L<br>🏥 <b>Ayushman Bharat</b> — Free health cover ₹5L<br><br>For personalised suggestions, type your <b>age</b> (e.g. <b>25</b>).";
        $response['chips'] = ['25 (Student)', '40 (Working Adult)', '62 (Senior Citizen)', '🌾 Farmer Schemes'];
    }
    // Age-based schemes
    elseif (strpos($msg_lower, 'age:') === 0 || is_numeric(trim($msg_lower))) {
        $age = is_numeric(trim($msg_lower)) ? (int)trim($msg_lower) : (int)trim(substr($msg_lower, 4));
        if ($age >= 60) {
            $response['reply'] = "👴 For age <b>$age</b>, you qualify for:<br>✅ <b>Senior Citizen Savings Scheme (SCSS)</b> — Up to 8.2% interest<br>✅ <b>Old Age Pension</b> — Monthly state pension<br>✅ <b>Ayushman Bharat</b> — Free health coverage up to ₹5L<br>✅ <b>Senior Rail Concession</b> — 40% off train fare<br><br>Visit your nearest CSC or type <b>Book Appointment</b> to schedule a visit.";
        } elseif ($age <= 25) {
            $response['reply'] = "🎓 For age <b>$age</b>, you qualify for:<br>✅ <b>National Scholarship Portal (NSP)</b> — Merit-based scholarships<br>✅ <b>PM Kaushal Vikas Yojana</b> — Free skill training programs<br>✅ <b>Startup India</b> — Funding & support for entrepreneurs<br>✅ <b>AICTE Scholarship</b> — For technical students<br><br>Apply online at <b>scholarships.gov.in</b>";
        } else {
            $response['reply'] = "💼 For age <b>$age</b>, you qualify for:<br>✅ <b>Atal Pension Yojana</b> — Guaranteed pension plan<br>✅ <b>MUDRA Loan (Shishu/Kishore)</b> — Business loans up to ₹10L<br>✅ <b>Pradhan Mantri Awas Yojana</b> — Affordable home loan subsidy<br>✅ <b>Ayushman Bharat</b> — Free health coverage<br><br>Type a service name for more details.";
        }
        $response['chips'] = ['🌾 Farmer Schemes', '📊 Track Status', '📢 Register Complaint'];
    }
    // 4. GENERAL SERVICE KEYWORD MATCHING
    else {
        $stmt = $pdo->query("SELECT * FROM services");
        $services = $stmt->fetchAll();

        $matched = false;
        foreach ($services as $service) {
            $keywords = explode(',', strtolower($service['keywords']));
            foreach ($keywords as $keyword) {
                if (stripos($msg_lower, trim($keyword)) !== false) {
                    $response['reply'] = "🏛️ <b>" . $service['service_name'] . "</b><br><br>" . $service['description'];
                    $response['type'] = 'interactive';
                    
                    $buttons = [];
                    if (!empty($service['url'])) {
                        $url = (strpos($service['url'], 'http') !== 0) ? 'https://' . $service['url'] : $service['url'];
                        $buttons[] = ['action' => 'link', 'label' => '🌐 Visit Official Website', 'url' => $url];
                    }
                    $buttons[] = ['action' => 'apply', 'label' => '📝 Apply via GovBot', 'service_id' => $service['id']];
                    $buttons[] = ['action' => 'book', 'label' => '📅 Book Appointment', 'service_id' => $service['id']];
                    $buttons[] = ['action' => 'track', 'label' => '🔍 Check My Status'];
                    $response['buttons'] = $buttons;
                    $response['chips'] = ['📢 Complaint', '🌾 Schemes', '📊 All Status'];
                    $matched = true;
                    break 2;
                }
            }
        }
    }

    saveHistory($pdo, $user_id, $user_message, $response['reply'], $response['type'], json_encode($response['buttons']));
    echo json_encode($response);
    exit;
}

// Handle dynamic actions (Apply/Book)
if (isset($_POST['action_type'])) {
    $action = $_POST['action_type'];
    $sid = $_POST['service_id'] ?? 0;
    
    // Get service name for notification
    $s_name = "Government Service";
    if ($sid > 0) {
        $st = $pdo->prepare("SELECT service_name FROM services WHERE id = ?");
        $st->execute([$sid]);
        $s_name = $st->fetchColumn();
    }
    
    require_once 'notifications_engine.php';

    if ($action == 'apply') {
        $stmt = $pdo->prepare("INSERT INTO applications (user_id, service_id, status) VALUES (?, ?, 'Submitted')");
        $stmt->execute([$user_id, $sid]);
        
        createNotification($pdo, $user_id, 'Application Submitted', "Your application for $s_name has been submitted successfully.", 'success');
        
        echo json_encode(['status' => 'success', 'message' => 'Your application has been successfully submitted! Check tracking for updates.']);
    } elseif ($action == 'book') {
        $date = date('Y-m-d', strtotime('+7 days'));
        $time = '10:00:00';
        $stmt = $pdo->prepare("INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $sid, $date, $time]);
        
        createNotification($pdo, $user_id, 'Appointment Confirmed', "Your appointment for $s_name is scheduled on $date at $time.", 'info');
        
        echo json_encode(['status' => 'success', 'message' => "Appointment booked successfully for $date at $time."]);
    }
    exit;
}

// Fetch History
if (isset($_GET['action']) && $_GET['action'] == 'fetch_history') {
    try {
        $stmt = $pdo->prepare("SELECT message, bot_reply, reply_type, meta_data, datetime FROM chat_history WHERE user_id = ? ORDER BY datetime ASC");
        $stmt->execute([$user_id]);
        $history = $stmt->fetchAll();
        
        foreach ($history as &$chat) {
            $chat['time'] = date('h:i A', strtotime($chat['datetime']));
            $chat['buttons'] = $chat['meta_data'] ? json_decode($chat['meta_data'], true) : [];
        }

        echo json_encode(['status' => 'success', 'history' => $history]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
    }
    exit;
}
?>
