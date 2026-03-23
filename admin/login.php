<?php
require_once '../php/config.php';

// Handle Admin Login
if (isset($_POST['admin_login'])) {
    $admin_user = $_POST['username'];
    $admin_pass = $_POST['password'];

    // For demonstration, using simple hardcoded admin credentials
    if ($admin_user === 'admin' && $admin_pass === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid admin credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - GovBot</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-900 flex items-center justify-center min-h-screen p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-blue-900 p-8 text-center text-white">
            <h1 class="text-3xl font-bold">Admin Portal</h1>
            <p class="mt-2 text-blue-200">Manage GovBot Services</p>
        </div>
        <div class="p-8">
            <?php if(isset($error)): ?>
                <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm text-center font-medium"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" required class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                </div>
                <button type="submit" name="admin_login" class="w-full bg-blue-900 text-white font-bold py-3 rounded-lg hover:bg-blue-800 transition-colors">
                    Login as Admin
                </button>
            </form>
            <div class="mt-6 text-center">
                <a href="../login.html" class="text-gray-500 hover:text-blue-600 text-sm">Back to User Login</a>
            </div>
        </div>
    </div>
</body>
</html>
