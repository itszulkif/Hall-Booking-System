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
    <title>Register - Book Venue</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <div class="relative min-h-screen overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_10%_20%,rgba(230,184,32,0.22),transparent_40%),radial-gradient(circle_at_80%_15%,rgba(166,117,8,0.22),transparent_35%),radial-gradient(circle_at_70%_80%,rgba(230,184,32,0.16),transparent_35%)]"></div>
        <main x-data="registerForm('<?php echo htmlspecialchars($next, ENT_QUOTES); ?>')" class="relative z-10 mx-auto grid min-h-screen w-full max-w-6xl items-center gap-8 px-4 py-8 sm:px-6 lg:grid-cols-2 lg:gap-12 lg:px-8">
            <section class="hidden lg:block">
                <div class="rounded-3xl border border-white/10 bg-white/5 p-10 backdrop-blur-xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-amber-200">Book Venue Membership</span>
                    <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-white">Create your account</h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300">Register once and keep your booking history, statuses, and event requests in one secure account.</p>
                    <ul class="mt-7 space-y-3 text-sm text-slate-200">
                        <li class="flex items-start gap-3"><i class="fa-solid fa-user-check mt-0.5 text-amber-300"></i><span>Fast checkout for future bookings.</span></li>
                        <li class="flex items-start gap-3"><i class="fa-solid fa-list-check mt-0.5 text-amber-300"></i><span>Track every booking from pending to confirmed.</span></li>
                        <li class="flex items-start gap-3"><i class="fa-solid fa-envelope-open-text mt-0.5 text-amber-300"></i><span>Receive clear communication updates from the team.</span></li>
                    </ul>
                </div>
            </section>

            <section class="w-full">
                <div class="mx-auto w-full max-w-md rounded-3xl border border-white/10 bg-white/95 p-6 text-slate-800 shadow-2xl shadow-black/25 sm:p-8">
                    <div class="mb-6 text-center">
                        <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Create Account</h2>
                        <p class="mt-1 text-sm text-slate-500">Register to unlock booking access.</p>
                    </div>
                    <p x-show="error" x-text="error" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700"></p>
                    <form @submit.prevent="submit" class="space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Full name</label>
                            <input x-model="full_name" type="text" required placeholder="Jane Smith" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-[#a67508] focus:bg-white focus:ring-2 focus:ring-[#a67508]/20">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
                            <input x-model="email" type="email" required placeholder="you@example.com" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-[#a67508] focus:bg-white focus:ring-2 focus:ring-[#a67508]/20">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Phone (optional)</label>
                            <input x-model="phone" type="text" placeholder="+92 300 0000000" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-[#a67508] focus:bg-white focus:ring-2 focus:ring-[#a67508]/20">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Password</label>
                            <input x-model="password" type="password" required minlength="6" placeholder="Minimum 6 characters" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-[#a67508] focus:bg-white focus:ring-2 focus:ring-[#a67508]/20">
                        </div>
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#a67508] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#7f5906]">
                            <i class="fa-solid fa-user-plus text-xs"></i>
                            Create account
                        </button>
                    </form>
                    <p class="mt-5 text-center text-sm text-slate-500">Already have an account? <a :href="'login.php?next=' + encodeURIComponent(nextUrl)" class="font-bold text-[#a67508] hover:underline">Login</a></p>
                </div>
            </section>
        </main>
    </div>
    <script>
    function registerForm(nextUrl){
        return {
            nextUrl,
            full_name:'',
            email:'',
            phone:'',
            password:'',
            error:'',
            async submit(){
                this.error = '';
                const r = await fetch('../api/user_session.php', {
                    method:'POST',
                    headers:{'Content-Type':'application/json'},
                    body:JSON.stringify({
                        action:'register',
                        full_name:this.full_name,
                        email:this.email,
                        phone:this.phone,
                        password:this.password
                    })
                });
                const d = await r.json().catch(()=>({}));
                if(!r.ok){ this.error = d.error || d.message || 'Registration failed.'; return; }
                window.location.href = this.nextUrl;
            }
        }
    }
    </script>
</body>
</html>
