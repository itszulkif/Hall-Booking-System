<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: bookings.php');
    exit;
}
$next = $_GET['next'] ?? '../index.html';
if (!is_string($next) || $next === '' || preg_match('/^https?:\/\//i', $next)) {
    $next = '../index.html';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Book Venue</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <div class="relative min-h-screen overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(166,117,8,0.24),transparent_45%),radial-gradient(circle_at_80%_0%,rgba(230,184,32,0.18),transparent_35%),radial-gradient(circle_at_80%_80%,rgba(166,117,8,0.14),transparent_40%)]"></div>
        <main x-data="loginForm('<?php echo htmlspecialchars($next, ENT_QUOTES); ?>')" class="relative z-10 mx-auto grid min-h-screen w-full max-w-6xl items-center gap-8 px-4 py-8 sm:px-6 lg:grid-cols-2 lg:gap-12 lg:px-8">
            <section class="hidden lg:block">
                <div class="rounded-3xl border border-white/10 bg-white/5 p-10 backdrop-blur-xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-amber-200">Book Venue Account</span>
                    <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-white">Welcome back</h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300">Sign in to continue your booking, track statuses, and manage your events from one place.</p>
                    <ul class="mt-7 space-y-3 text-sm text-slate-200">
                        <li class="flex items-start gap-3"><i class="fa-solid fa-shield-halved mt-0.5 text-amber-300"></i><span>Secure login and booking protection.</span></li>
                        <li class="flex items-start gap-3"><i class="fa-solid fa-clock-rotate-left mt-0.5 text-amber-300"></i><span>View complete booking history anytime.</span></li>
                        <li class="flex items-start gap-3"><i class="fa-solid fa-bell-concierge mt-0.5 text-amber-300"></i><span>Track pending and confirmed status updates.</span></li>
                    </ul>
                </div>
            </section>

            <section class="w-full">
                <div class="mx-auto w-full max-w-md rounded-3xl border border-white/10 bg-white/95 p-6 text-slate-800 shadow-2xl shadow-black/25 sm:p-8">
                    <div class="mb-6 text-center">
                        <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">User Login</h2>
                        <p class="mt-1 text-sm text-slate-500">Login to proceed with bookings.</p>
                    </div>
                    <p x-show="error" x-text="error" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700"></p>
                    <form @submit.prevent="submit" class="space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
                            <div class="relative">
                                <i class="fa-regular fa-envelope pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                                <input x-model="email" type="email" required placeholder="you@example.com" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-4 text-sm outline-none transition focus:border-[#a67508] focus:bg-white focus:ring-2 focus:ring-[#a67508]/20">
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Password</label>
                            <div class="relative">
                                <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                                <input x-model="password" type="password" required placeholder="Your password" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-4 text-sm outline-none transition focus:border-[#a67508] focus:bg-white focus:ring-2 focus:ring-[#a67508]/20">
                            </div>
                        </div>
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#a67508] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#7f5906]">
                            <i class="fa-solid fa-arrow-right-to-bracket text-xs"></i>
                            Login
                        </button>
                    </form>
                    <p class="mt-5 text-center text-sm text-slate-500">New here? <a :href="'register.php?next=' + encodeURIComponent(nextUrl)" class="font-bold text-[#a67508] hover:underline">Create an account</a></p>
                </div>
            </section>
        </main>
    </div>
    <script>
    function loginForm(nextUrl){
        return {
            nextUrl,
            email:'',
            password:'',
            error:'',
            async submit(){
                this.error = '';
                const r = await fetch('../api/user_session.php', {
                    method:'POST',
                    headers:{'Content-Type':'application/json'},
                    body:JSON.stringify({ action:'login', email:this.email, password:this.password })
                });
                const d = await r.json().catch(()=>({}));
                if(!r.ok){ this.error = d.error || d.message || 'Login failed.'; return; }
                window.location.href = this.nextUrl;
            }
        }
    }
    </script>
</body>
</html>
