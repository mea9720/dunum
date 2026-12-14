<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>نحن نطور دُنُم للأفضل | وضع الصيانة</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;800;900&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Cairo', 'sans-serif'] },
                }
            }
        }
    </script>

    <style>
        @keyframes glow {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.1); opacity: 0.5; }
        }
        .animate-glow { animation: glow 6s ease-in-out infinite; }
        
        @keyframes spin-slow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin-slow { animation: spin-slow 12s linear infinite; }
    </style>
</head>
<body class="bg-[#0f172a] text-white flex items-center justify-center min-h-screen overflow-hidden antialiased selection:bg-emerald-500 selection:text-white">

    <!-- Ambient Dynamic Background -->
    <div class="fixed inset-0 z-0 overflow-hidden pointer-events-none">
        <!-- Large blurred ambient orbs -->
        <div class="absolute -top-48 -left-48 w-[600px] h-[600px] bg-emerald-500/20 rounded-full blur-[120px] animate-glow"></div>
        <div class="absolute -bottom-48 -right-48 w-[600px] h-[600px] bg-teal-600/20 rounded-full blur-[120px] animate-glow" style="animation-delay: 3s"></div>
        
        <!-- Geometric mesh pattern -->
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.07] invert"></div>
    </div>

    <!-- Central Content Box -->
    <main class="relative z-10 w-full max-w-2xl mx-auto px-6 text-center flex flex-col items-center">
        
        <!-- Animated Branding Construction Icon -->
        <div class="relative mb-10">
            <!-- Rotating Background Gear/Circle -->
            <div class="absolute inset-0 scale-150 opacity-20 animate-spin-slow border-4 border-dashed border-emerald-500/60 rounded-full blur-[1px]"></div>
            
            <!-- Core Diamond Shield (The Dunum Logo Structure) -->
            <div class="w-24 h-24 mx-auto rounded-[2rem] bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-[0_0_50px_-10px_rgba(16,185,129,0.4)] border border-emerald-400/50 backdrop-blur-md relative group">
                <div class="absolute inset-0 rounded-[2rem] bg-white/10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                <svg class="w-10 h-10 text-white drop-shadow-[0_2px_4px_rgba(0,0,0,0.3)]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path>
                </svg>
            </div>
        </div>

        <!-- Text Container -->
        <div class="backdrop-blur-2xl bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12 shadow-2xl shadow-black/50 relative">
            <!-- Top Glowing accent -->
            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-32 h-[2px] bg-gradient-to-r from-transparent via-emerald-400 to-transparent"></div>
            
            <span class="inline-block px-4 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm font-black tracking-wide mb-6 uppercase animate-pulse">
                وضع التحديث المستمر
            </span>
            
            <h1 class="text-4xl md:text-5xl font-black tracking-tight text-white mb-4 leading-tight">
                نعمل على تحسين <span class="bg-clip-text text-transparent bg-gradient-to-r from-emerald-400 to-teal-300">منصة دُنُم</span>
            </h1>
            
            <p class="text-slate-400 text-lg md:text-xl font-semibold leading-relaxed max-w-lg mx-auto mb-8">
                نحن نقوم ببعض التحديثات الدورية لضمان تجربة عقارية استثنائية لكم. سنعود للعمل فوراً خلال دقائق معدودة.
            </p>
            
            <!-- Progress Simulator -->
            <div class="w-full max-w-xs mx-auto bg-slate-800/50 rounded-full h-2.5 overflow-hidden border border-slate-700/30">
                <div class="h-full bg-gradient-to-r from-emerald-600 via-teal-500 to-emerald-400 animate-[shimmer_2s_infinite]" style="width: 75%; background-size: 200% auto;"></div>
            </div>
            <p class="mt-3 text-xs text-slate-500 font-bold tracking-widest">جاري رفع الترقيات (75%)</p>
        </div>

        <!-- Footer / Contact -->
        <div class="mt-12 flex flex-col md:flex-row items-center gap-4 text-slate-500 font-semibold text-sm">
            <span>&copy; {{ date('Y') }} Dunum Team.</span>
            <span class="hidden md:inline opacity-30">|</span>
            <div class="flex gap-3">
                <a href="#" class="hover:text-emerald-400 transition">للدعم الفني</a>
                <span class="opacity-30">•</span>
                <a href="/login" class="hover:text-white underline underline-offset-4 transition">تسجيل دخول الإدارة</a>
            </div>
        </div>

    </main>

    <style>
        @keyframes shimmer {
            0% { background-position: 100% center; }
            100% { background-position: -100% center; }
        }
    </style>
</body>
</html>
