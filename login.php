<?php
session_start();

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

include 'classes/Database.php';
include 'classes/Auth.php';

// Check if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'doctor') {
        header('Location: doctor/dashboard.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required';
    } else {
        $db = new Database();
        $auth = new Auth($db);
        $result = $auth->login($username, $password);
        
        if ($result['success']) {
            if ($result['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: doctor/dashboard.php');
            }
            exit;
        } else {
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital System - Admin & Doctor Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-md">
        <!-- Logo Section -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-full mb-4 shadow-lg">
                <i class="fas fa-hospital text-indigo-600 text-3xl"></i>
            </div>
            <h1 class="text-4xl font-bold text-white mb-2">Smart Hospital Appointment System</h1>
            <p class="text-indigo-100 text-lg">Admin & Doctor Portal</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
            <!-- Card Header -->
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-8 py-8">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-sign-in-alt mr-3"></i>Sign In
                </h2>
                <p class="text-indigo-100 mt-2">Enter your credentials to continue</p>
            </div>

            <!-- Card Body -->
            <div class="px-8 py-8">
                <?php if (!empty($error)): ?>
                    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-circle text-red-600 mr-3 mt-0.5 text-xl"></i>
                            <div>
                                <h3 class="font-semibold text-red-800">Login Failed</h3>
                                <p class="text-red-700 text-sm mt-1"><?php echo htmlspecialchars($error); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-6">
                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-3">
                            <i class="fas fa-user text-indigo-600 mr-2"></i>Username
                        </label>
                        <input type="text" id="username" name="username" 
                               class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 transition"
                               placeholder="Enter your username" required autofocus>
                    </div>

                    <div class="mb-6">
                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-3">
                            <i class="fas fa-lock text-indigo-600 mr-2"></i>Password
                        </label>
                        <input type="password" id="password" name="password" 
                               class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 transition"
                               placeholder="Enter your password" required>
                    </div>

                    <button type="submit" class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold py-3 px-6 rounded-lg transition transform hover:scale-105">
                        <i class="fas fa-arrow-right mr-2"></i>Sign In
                    </button>
                </form>

                <!-- Demo Credentials -->
                <div class="mt-8 p-4 bg-blue-50 border-l-4 border-blue-500 rounded-lg">
                    <h3 class="font-bold text-blue-900 mb-3 flex items-center">
                        <i class="fas fa-info-circle mr-2"></i>Demo Credentials
                    </h3>
                    <div class="space-y-2 text-sm text-blue-800">
                        <p>
                            <span class="font-semibold">Admin Username:</span> 
                            <code class="bg-white px-2 py-1 rounded border border-blue-300">admin</code>
                        </p>
                        <p>
                            <span class="font-semibold">Admin Password:</span> 
                            <code class="bg-white px-2 py-1 rounded border border-blue-300">admin123</code>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Back to Home -->
            <div class="bg-gray-50 px-8 py-4 text-center border-t border-gray-200">
                <a href="index.php" class="text-indigo-600 hover:text-indigo-800 font-semibold flex items-center justify-center">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Home
                </a>
            </div>
        </div>

        <!-- Footer Info -->
        <div class="text-center mt-8 text-indigo-100">
            <p class="text-sm">🏥 Hospital Appointment Management System</p>
            <p class="text-xs mt-2">© 2026 All rights reserved</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
