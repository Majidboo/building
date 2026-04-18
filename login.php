<?php
include 'config.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['user'];
    $password = $_POST['pass'];

    // 1. Prepare SQL to find the user in the database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // 2. Verify password (using the hash stored in DB)
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['active_user'] = $user;
        header("Location: index.php");
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <title>Login - CB System</title>
</head>
<body class="bg-[#0f172a] flex items-center justify-center min-h-screen p-4 antialiased">

    <div class="fixed top-0 left-0 w-full h-full overflow-hidden -z-10">
        <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-blue-900/20 blur-[120px]"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] rounded-full bg-indigo-900/20 blur-[120px]"></div>
    </div>

    <div class="bg-white/95 backdrop-blur-md p-8 rounded-[2rem] shadow-[0_20px_50px_rgba(0,0,0,0.3)] w-full max-w-md border border-slate-100">
        
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-2xl shadow-lg shadow-blue-200 mb-4 text-white">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Welcome Back</h1>
            <p class="text-slate-500 mt-2 font-medium">Please enter your details to sign in</p>
        </div>
        
        <?php if ($error): ?>
            <div class="bg-rose-50 text-rose-600 p-4 rounded-2xl text-sm mb-6 flex items-center border border-rose-100 animate-pulse">
                <i data-lucide="alert-circle" class="w-4 h-4 mr-2"></i>
                <span class="font-bold"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div class="space-y-2">
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Username</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-500 transition-colors">
                        <i data-lucide="user" class="w-5 h-5"></i>
                    </div>
                    <input type="text" name="user" placeholder="Your username" required 
                           class="w-full pl-12 pr-4 py-4 rounded-2xl border border-slate-200 bg-slate-50/50 outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white transition-all">
                </div>
            </div>
            
            <div class="space-y-2">
                <div class="flex justify-between items-center px-1">
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest">Password</label>
                    <a href="#" class="text-[11px] font-bold text-blue-600 hover:text-blue-700 uppercase tracking-widest">Forgot?</a>
                </div>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-500 transition-colors">
                        <i data-lucide="lock" class="w-5 h-5"></i>
                    </div>
                    <input type="password" id="passwordField" name="pass" placeholder="••••••••" required 
                           class="w-full pl-12 pr-12 py-4 rounded-2xl border border-slate-200 bg-slate-50/50 outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white transition-all">
                    
                    <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-blue-600 transition-colors">
                        <i id="eyeIcon" data-lucide="eye" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full bg-slate-900 hover:bg-blue-600 text-white font-black py-4 rounded-2xl transition-all shadow-xl hover:shadow-blue-500/25 active:scale-[0.98] uppercase tracking-widest text-sm">
                Sign In
            </button>
        </form>

        <div class="text-center mt-8 pt-6 border-t border-slate-100">
            <p class="text-sm text-slate-500 font-medium">
                Don't have an account? 
                <a href="register.php" class="text-blue-600 font-bold hover:underline ml-1">Create one now</a>
            </p>
        </div>
    </div>

    <script>
        // Initialize Icons
        lucide.createIcons();

        function togglePassword() {
            const passwordField = document.getElementById('passwordField');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                passwordField.type = 'password';
                eyeIcon.setAttribute('data-lucide', 'eye');
            }
            // Re-render the specific icon
            lucide.createIcons();
        }
    </script>
</body>
</html>