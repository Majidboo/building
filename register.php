<?php
include 'config.php';

$message = ""; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = htmlspecialchars($_POST['user']);
    // password_hash creates a secure string
    $pass = password_hash($_POST['pass'], PASSWORD_DEFAULT); 
    $type = $_POST['type'];

    try {
        // 1. Check if username already exists
        $check = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $check->execute([$user]);

        if ($check->rowCount() > 0) {
            $message = "<div class='bg-rose-50 text-rose-600 p-4 rounded-2xl text-sm mb-6 flex items-center border border-rose-100 animate-pulse'>
                            <i data-lucide='alert-circle' class='w-4 h-4 mr-2'></i>
                            <span class='font-bold'>Username already taken!</span>
                        </div>";
        } else {
            // 2. Insert into Database
            $stmt = $pdo->prepare("INSERT INTO users (username, password, user_type) VALUES (?, ?, ?)");
            
            if ($stmt->execute([$user, $pass, $type])) {
                $message = "<div class='bg-emerald-50 text-emerald-600 p-4 rounded-2xl text-sm mb-6 border border-emerald-100 text-center'>
                                <p class='font-bold'>Registration successful!</p>
                                <a href='login.php' class='text-xs underline mt-1 block uppercase tracking-widest font-black'>Login here</a>
                            </div>";
            }
        }
    } catch (PDOException $e) {
        $message = "<div class='bg-rose-50 text-rose-600 p-4 rounded-2xl text-sm mb-6 border border-rose-100 text-center'>Error: " . $e->getMessage() . "</div>";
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
    <title>Create Account - CB System</title>
</head>
<body class="bg-[#0f172a] flex items-center justify-center min-h-screen p-4 antialiased">

    <div class="fixed top-0 left-0 w-full h-full overflow-hidden -z-10">
        <div class="absolute top-[-10%] right-[-10%] w-[40%] h-[40%] rounded-full bg-blue-900/20 blur-[120px]"></div>
        <div class="absolute bottom-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-indigo-900/20 blur-[120px]"></div>
    </div>

    <div class="bg-white/95 backdrop-blur-md p-8 rounded-[2rem] shadow-[0_20px_50px_rgba(0,0,0,0.3)] w-full max-w-md border border-slate-100">
        
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-2xl shadow-lg shadow-blue-200 mb-4 text-white">
                <i data-lucide="user-plus" class="w-8 h-8"></i>
            </div>
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Create Account</h1>
            <p class="text-slate-500 mt-2 font-medium">Join the Community Scheduling System</p>
        </div>
        
        <?= $message ?>

        <form method="POST" class="space-y-5">
            <div class="space-y-2">
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Choose Username</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-500 transition-colors">
                        <i data-lucide="user" class="w-5 h-5"></i>
                    </div>
                    <input type="text" name="user" placeholder="Enter username" required 
                           class="w-full pl-12 pr-4 py-4 rounded-2xl border border-slate-200 bg-slate-50/50 outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white transition-all">
                </div>
            </div>
            
            <div class="space-y-2">
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Password</label>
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

            <div class="space-y-2">
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Account Type</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-500 transition-colors">
                        <i data-lucide="users" class="w-5 h-5"></i>
                    </div>
                    <select name="type" class="w-full pl-12 pr-4 py-4 rounded-2xl border border-slate-200 bg-slate-50/50 outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white transition-all appearance-none">
                        <option value="Student">Student</option>
                        <option value="Faculty">Faculty</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full bg-slate-900 hover:bg-blue-600 text-white font-black py-4 rounded-2xl transition-all shadow-xl hover:shadow-blue-500/25 active:scale-[0.98] uppercase tracking-widest text-sm">
                Complete Registration
            </button>
        </form>

        <div class="text-center mt-8 pt-6 border-t border-slate-100">
            <p class="text-sm text-slate-500 font-medium">
                Already have an account? 
                <a href="login.php" class="text-blue-600 font-bold hover:underline ml-1">Sign in</a>
            </p>
        </div>
    </div>

    <script>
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
            lucide.createIcons();
        }
    </script>
</body>
</html>