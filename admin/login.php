<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_once '../api/db.php';
        $db = (new Database())->getConnection();
        
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if ($username && $password) {
            $hasRoleCol = (bool) $db->query("SHOW COLUMNS FROM admins WHERE Field = 'role'")->fetch(PDO::FETCH_ASSOC);
            $hasVenueCol = (bool) $db->query("SHOW COLUMNS FROM admins WHERE Field = 'venue_id'")->fetch(PDO::FETCH_ASSOC);
            $select = "SELECT id, password_hash";
            if ($hasRoleCol) $select .= ", role";
            if ($hasVenueCol) $select .= ", venue_id";
            $stmt = $db->prepare($select . " FROM admins WHERE username = :username LIMIT 1");
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['username'] = $username;
                $_SESSION['admin_role'] = $hasRoleCol ? (($admin['role'] ?? '') ?: 'super_admin') : 'super_admin';
                $_SESSION['partner_venue_id'] = ($hasVenueCol && isset($admin['venue_id'])) ? (int) $admin['venue_id'] : null;
                header("Location: index.php");
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Please fill in all fields.';
        }
    } catch (Throwable $e) {
        $error = 'Login failed due to server error.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Admin Login — Book Venue Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .login-mesh {
            background-color: #f1f5f9;
            background-image:
                radial-gradient(at 0% 0%, rgba(166, 117, 8, 0.14) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(230, 184, 32, 0.12) 0px, transparent 45%);
        }
    </style>
</head>
<body class="login-mesh flex min-h-[100dvh] items-center justify-center p-4 antialiased text-slate-800">
    <div class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-[0_0_0_1px_rgba(166,117,8,0.08),0_24px_48px_-12px_rgba(15,23,42,0.12)]">
        <div class="flex flex-col items-center border-b border-slate-100 p-8 pb-6">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-[#a67508] to-[#e6b820] shadow-lg shadow-[#a67508]/30">
                <i class="fa-solid fa-user-lock text-xl text-white"></i>
            </div>
            <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Book Venue Admin</h2>
            <p class="mt-1 text-sm text-slate-500">Sign in to manage Book Venue</p>
        </div>
        
        <div class="p-8">
            <?php if ($error): ?>
                <div class="mb-6 flex items-center gap-2 rounded-xl border border-red-100 bg-red-50 p-4 text-sm font-semibold text-red-700">
                    <i class="fa-solid fa-circle-exclamation shrink-0"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php" class="space-y-5">
                <div>
                    <label class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-500">Username</label>
                    <div class="relative">
                        <i class="fa-regular fa-user pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                        <input type="text" name="username" required autocomplete="username"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/80 py-3.5 pl-11 pr-4 text-sm font-medium outline-none transition focus:border-[#a67508] focus:bg-white focus:ring-2 focus:ring-[#a67508]/20">
                    </div>
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-500">Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                        <input type="password" name="password" required autocomplete="current-password"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/80 py-3.5 pl-11 pr-4 text-sm font-medium outline-none transition focus:border-[#a67508] focus:bg-white focus:ring-2 focus:ring-[#a67508]/20">
                    </div>
                </div>
                
                <button type="submit" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-[#a67508] py-4 text-sm font-bold text-white shadow-md shadow-[#a67508]/25 transition hover:bg-[#7f5906]">
                    Sign in <i class="fa-solid fa-arrow-right-to-bracket text-xs opacity-90"></i>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
