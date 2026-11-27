<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'PT Dinamik Transindo Solusi (DTS) | Freight Forwarding & Logistics Batam')</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Play CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        slate: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        [x-cloak] { display: none !important; }
        .tabular-nums { font-variant-numeric: tabular-nums; }

        /* Architectural Crisp Grid Lines (40px x 40px, tegas & rapi) */
        .architectural-grid {
            background-size: 40px 40px;
            background-image: 
                linear-gradient(to right, rgba(148, 163, 184, 0.45) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(148, 163, 184, 0.45) 1px, transparent 1px);
        }

        .architectural-grid-subtle {
            background-size: 40px 40px;
            background-image: 
                linear-gradient(to right, rgba(203, 213, 225, 0.5) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(203, 213, 225, 0.5) 1px, transparent 1px);
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased selection:bg-blue-100 selection:text-blue-900 min-h-screen flex flex-col justify-between"
      x-data="{ mobileNav: false, enteredKeys: '' }"
      @keyup.window="handleSecretKey($event)">

    <!-- Navbar Sticky Multi-Page -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200 transition-all duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                
                <!-- Logo & Brand PT DTS -->
                <a href="{{ route('public.home') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/logo-dts.png') }}" alt="Logo DTS" class="w-11 h-11 object-contain group-hover:scale-105 transition-transform">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xl font-bold tracking-tight text-slate-900">DTS <span class="text-blue-600 font-extrabold">LOGISTICS</span></span>
                            <span class="px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider bg-slate-100 text-slate-600 rounded border border-slate-200">Batam FTZ</span>
                        </div>
                        <p class="text-xs text-slate-500 font-medium">PT Dinamik Transindo Solusi</p>
                    </div>
                </a>

                <!-- Desktop Multi-Page Navigation -->
                <nav class="hidden lg:flex items-center gap-1 xl:gap-2">
                    <!-- 1. Beranda -->
                    <a href="{{ route('public.home') }}" 
                       class="px-3.5 py-2 text-sm font-semibold rounded-lg transition-colors {{ request()->routeIs('public.home') ? 'bg-slate-100 text-blue-700 font-bold border border-slate-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Beranda
                    </a>

                    <!-- 2. Tentang Kami -->
                    <a href="{{ route('public.about') }}" 
                       class="px-3.5 py-2 text-sm font-semibold rounded-lg transition-colors {{ request()->routeIs('public.about') ? 'bg-slate-100 text-blue-700 font-bold border border-slate-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Tentang Kami
                    </a>

                    <!-- 3. Layanan -->
                    <a href="{{ route('public.services') }}" 
                       class="px-3.5 py-2 text-sm font-semibold rounded-lg transition-colors {{ request()->routeIs('public.services') ? 'bg-slate-100 text-blue-700 font-bold border border-slate-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Layanan
                    </a>

                    <!-- 4. Cek Tarif -->
                    <a href="{{ route('public.rates') }}" 
                       class="px-3.5 py-2 text-sm font-semibold rounded-lg transition-colors {{ request()->routeIs('public.rates') ? 'bg-slate-100 text-blue-700 font-bold border border-slate-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Cek Tarif
                    </a>

                    <!-- 5. Kontak -->
                    <a href="{{ route('public.contact') }}" 
                       class="px-3.5 py-2 text-sm font-semibold rounded-lg transition-colors {{ request()->routeIs('public.contact') ? 'bg-slate-100 text-blue-700 font-bold border border-slate-200' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Kontak
                    </a>
                </nav>

                <!-- Right Action: Tombol CTA Lacak Resi -->
                <div class="hidden sm:flex items-center gap-3">
                    <a href="{{ route('public.tracking') }}" 
                       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold rounded-lg shadow-sm transition-all {{ request()->routeIs('public.tracking') ? 'bg-slate-900 text-white ring-2 ring-slate-900/20' : 'bg-blue-600 hover:bg-blue-700 text-white border border-blue-700' }}">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        <span>Lacak Resi</span>
                    </a>
                </div>

                <!-- Mobile Hamburger Button -->
                <div class="flex lg:hidden">
                    <button @click="mobileNav = !mobileNav" type="button" class="p-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200">
                        <i data-lucide="menu" class="w-6 h-6" x-show="!mobileNav"></i>
                        <i data-lucide="x" class="w-6 h-6" x-show="mobileNav" x-cloak></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Drawer Multi-Page -->
        <div x-show="mobileNav" x-cloak class="lg:hidden border-b border-slate-200 bg-white px-4 pt-2 pb-5 space-y-1 shadow-lg">
            <a @click="mobileNav = false" href="{{ route('public.home') }}" 
               class="block px-3 py-2 rounded-md text-base font-semibold {{ request()->routeIs('public.home') ? 'bg-slate-100 text-blue-700 font-bold' : 'text-slate-700 hover:bg-slate-100' }}">
                Beranda
            </a>
            <a @click="mobileNav = false" href="{{ route('public.about') }}" 
               class="block px-3 py-2 rounded-md text-base font-semibold {{ request()->routeIs('public.about') ? 'bg-slate-100 text-blue-700 font-bold' : 'text-slate-700 hover:bg-slate-100' }}">
                Tentang Kami
            </a>
            <a @click="mobileNav = false" href="{{ route('public.services') }}" 
               class="block px-3 py-2 rounded-md text-base font-semibold {{ request()->routeIs('public.services') ? 'bg-slate-100 text-blue-700 font-bold' : 'text-slate-700 hover:bg-slate-100' }}">
                Layanan Multimoda
            </a>
            <a @click="mobileNav = false" href="{{ route('public.rates') }}" 
               class="block px-3 py-2 rounded-md text-base font-semibold {{ request()->routeIs('public.rates') ? 'bg-slate-100 text-blue-700 font-bold' : 'text-slate-700 hover:bg-slate-100' }}">
                Cek Tarif Kargo
            </a>
            <a @click="mobileNav = false" href="{{ route('public.contact') }}" 
               class="block px-3 py-2 rounded-md text-base font-semibold {{ request()->routeIs('public.contact') ? 'bg-slate-100 text-blue-700 font-bold' : 'text-slate-700 hover:bg-slate-100' }}">
                Kontak & Lokasi Hub
            </a>
            <div class="pt-3">
                <a @click="mobileNav = false" href="{{ route('public.tracking') }}" 
                   class="flex items-center justify-center gap-2 w-full px-4 py-2.5 text-sm font-bold text-white bg-blue-600 rounded-lg shadow-sm">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span>Portal Lacak Resi / Kontainer</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-grow">
        @yield('content')
    </main>

    <!-- Footer Multi-Page Clean Light Enterprise -->
    <footer class="bg-white border-t border-slate-200 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 lg:gap-12">
                <!-- Col 1: Profil Perusahaan -->
                <div class="lg:col-span-2 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center text-white">
                            <i data-lucide="ship" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <span class="text-lg font-bold text-slate-900">PT DINAMIK TRANSINDO SOLUSI</span>
                            <p class="text-xs text-slate-500 font-medium">Freight Forwarding & Batam FTZ Customs Clearance</p>
                        </div>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed max-w-md">
                        Penyedia jasa logistik multimoda, ekspedisi laut & udara, pergudangan modern 10.000+ m², serta spesialis kepabeanan Kawasan Perdagangan Bebas (Free Trade Zone) Batam dengan sertifikasi ISO 9001:2015.
                    </p>
                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold bg-slate-100 text-slate-700 rounded-md border border-slate-200">
                            <i data-lucide="award" class="w-3.5 h-3.5 text-blue-600"></i> ISO 9001:2015
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold bg-slate-100 text-slate-700 rounded-md border border-slate-200">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i> PPFTZ-03 Certified
                        </span>
                    </div>
                </div>

                <!-- Col 2: Navigasi Halaman -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">Halaman Website</h4>
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li><a href="{{ route('public.home') }}" class="hover:text-blue-600 transition-colors">Beranda</a></li>
                        <li><a href="{{ route('public.about') }}" class="hover:text-blue-600 transition-colors">Tentang Kami</a></li>
                        <li><a href="{{ route('public.services') }}" class="hover:text-blue-600 transition-colors">Layanan Multimoda</a></li>
                        <li><a href="{{ route('public.rates') }}" class="hover:text-blue-600 transition-colors">Kalkulator Cek Tarif</a></li>
                        <li><a href="{{ route('public.tracking') }}" class="hover:text-blue-600 transition-colors">Pelacakan Resi</a></li>
                        <li><a href="{{ route('public.contact') }}" class="hover:text-blue-600 transition-colors">Kontak & Lokasi Hub</a></li>
                    </ul>
                </div>

                <!-- Col 3: Layanan Multimoda -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">Layanan Logistik</h4>
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li><a href="{{ route('public.services') }}#sea-freight" class="hover:text-blue-600 transition-colors">Sea Freight FCL & LCL</a></li>
                        <li><a href="{{ route('public.services') }}#air-cargo" class="hover:text-blue-600 transition-colors">Priority Air Cargo</a></li>
                        <li><a href="{{ route('public.services') }}#land-trucking" class="hover:text-blue-600 transition-colors">Intermodal Truk Ro-Ro</a></li>
                        <li><a href="{{ route('public.services') }}#warehousing" class="hover:text-blue-600 transition-colors">Pergudangan 10.000m² WMS</a></li>
                        <li><a href="{{ route('public.services') }}#customs-brokerage" class="hover:text-blue-600 transition-colors">PPFTZ-03 Customs Broker</a></li>
                    </ul>
                </div>

                <!-- Col 4: Kantor Pusat Batam -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">Kantor Pusat Batam</h4>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Kawasan Industri Batu Ampar Blok C No. 12-14, Kota Batam, Kepri 29432.
                    </p>
                    <div class="text-sm text-slate-600 space-y-1 pt-1">
                        <p><span class="font-medium text-slate-900">Telp:</span> (0778) 458-9900</p>
                        <p><span class="font-medium text-slate-900">WhatsApp:</span> 0811-7700-889</p>
                        <p><span class="font-medium text-slate-900">Email:</span> ops@dtslogistics.co.id</p>
                    </div>
                </div>
            </div>

            <!-- Bottom Copyright & Internal Link -->
            <div class="mt-12 pt-8 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
                <p>&copy; {{ date('Y') }} PT Dinamik Transindo Solusi (DTS). Seluruh hak cipta dilindungi.</p>
                <div class="flex items-center gap-6">
                    <span class="text-slate-400">Enterprise Edition v2.0 (Multi-Page)</span>
                    <a href="{{ route('public.tracking') }}" class="hover:text-slate-800">Lacak Resi</a>
                    <a href="{{ route('public.rates') }}" class="hover:text-slate-800">Kalkulator Tarif</a>
                    <!-- Hidden subtle link (keyboard listener 'dtsadmin' also available) -->
                    <a href="{{ route('login') }}" class="opacity-20 hover:opacity-100 transition-opacity text-[11px] text-slate-400 hover:text-slate-700">Internal Portal</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp Button (Pojok Kanan Bawah) -->
    <a href="https://wa.me/628117700889?text=Halo%20PT%20DTS%20Batam,%20saya%20ingin%20konsultasi%20pengiriman%20kargo%20logistik"
       target="_blank"
       rel="noopener noreferrer"
       class="fixed bottom-6 right-6 z-40 flex items-center gap-2.5 px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-full shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all text-sm font-semibold border border-emerald-500/50 group">
        <i data-lucide="message-circle" class="w-5 h-5"></i>
        <span class="hidden sm:inline">Konsultasi WhatsApp</span>
    </a>

    <!-- Keyboard Listener 'dtsadmin' Script -->
    <script>
        let enteredKeys = '';
        function handleSecretKey(e) {
            // Hindari menangkap saat input form sedang fokus
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
                return;
            }
            if (e.key && e.key.length === 1) {
                enteredKeys += e.key.toLowerCase();
                if (enteredKeys.length > 20) {
                    enteredKeys = enteredKeys.substring(enteredKeys.length - 20);
                }
                if (enteredKeys.includes('dtsadmin')) {
                    enteredKeys = '';
                    window.location.href = "{{ route('login') }}";
                }
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>

    <!-- Interactive Particle Network (HTML5 Canvas / Vanilla JS) -->
    <script>
        function initParticleNetwork(canvasId, containerId) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            const container = document.getElementById(containerId) || canvas.parentElement;
            const ctx = canvas.getContext('2d');

            let width, height;
            let particles = [];
            const particleCount = 45; // Jumlah simpul pas agar ringan & clean
            const maxDistance = 140;   // Jarak maksimum terbentuknya garis konstelasi
            let mouse = { x: null, y: null, radius: 160 };

            function resize() {
                width = canvas.width = container.offsetWidth;
                height = canvas.height = container.offsetHeight;
            }

            resize();
            window.addEventListener('resize', resize);

            container.addEventListener('mousemove', (e) => {
                const rect = container.getBoundingClientRect();
                mouse.x = e.clientX - rect.left;
                mouse.y = e.clientY - rect.top;
            });

            container.addEventListener('mouseleave', () => {
                mouse.x = null;
                mouse.y = null;
            });

            class Particle {
                constructor() {
                    this.x = Math.random() * width;
                    this.y = Math.random() * height;
                    this.vx = (Math.random() - 0.5) * 0.7;
                    this.vy = (Math.random() - 0.5) * 0.7;
                    this.radius = Math.random() * 2.5 + 1.5;
                    // Warna simpul: Biru Korporat (#2563EB) atau Slate Gray (#64748B)
                    this.color = Math.random() > 0.4 ? '#2563eb' : '#64748b';
                }

                update() {
                    this.x += this.vx;
                    this.y += this.vy;

                    if (this.x < 0 || this.x > width) this.vx *= -1;
                    if (this.y < 0 || this.y > height) this.vy *= -1;

                    // Interaktivitas responsif terhadap mouse kursor
                    if (mouse.x !== null && mouse.y !== null) {
                        const dx = mouse.x - this.x;
                        const dy = mouse.y - this.y;
                        const dist = Math.sqrt(dx * dx + dy * dy);
                        if (dist < mouse.radius) {
                            const force = (mouse.radius - dist) / mouse.radius;
                            const angle = Math.atan2(dy, dx);
                            // Tarikan halus ke arah kursor menciptakan jaring kargo logistik
                            this.x += Math.cos(angle) * force * 0.8;
                            this.y += Math.sin(angle) * force * 0.8;
                        }
                    }
                }

                draw() {
                    ctx.beginPath();
                    ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
                    ctx.fillStyle = this.color;
                    ctx.fill();
                }
            }

            // Inisialisasi partikel
            particles = [];
            for (let i = 0; i < particleCount; i++) {
                particles.push(new Particle());
            }

            function animate() {
                ctx.clearRect(0, 0, width, height);

                // Hubungkan partikel dengan garis tipis (*constellation network lines*)
                for (let i = 0; i < particles.length; i++) {
                    for (let j = i + 1; j < particles.length; j++) {
                        const dx = particles[i].x - particles[j].x;
                        const dy = particles[i].y - particles[j].y;
                        const dist = Math.sqrt(dx * dx + dy * dy);

                        if (dist < maxDistance) {
                            ctx.beginPath();
                            ctx.moveTo(particles[i].x, particles[i].y);
                            ctx.lineTo(particles[j].x, particles[j].y);
                            const alpha = (1 - dist / maxDistance) * 0.35;
                            ctx.strokeStyle = `rgba(37, 99, 235, ${alpha})`;
                            ctx.lineWidth = 1;
                            ctx.stroke();
                        }
                    }

                    // Hubungkan juga ke posisi kursor jika aktif
                    if (mouse.x !== null && mouse.y !== null) {
                        const mdx = particles[i].x - mouse.x;
                        const mdy = particles[i].y - mouse.y;
                        const mdist = Math.sqrt(mdx * mdx + mdy * mdy);
                        if (mdist < mouse.radius) {
                            ctx.beginPath();
                            ctx.moveTo(particles[i].x, particles[i].y);
                            ctx.lineTo(mouse.x, mouse.y);
                            const malpha = (1 - mdist / mouse.radius) * 0.45;
                            ctx.strokeStyle = `rgba(37, 99, 235, ${malpha})`;
                            ctx.lineWidth = 1.2;
                            ctx.stroke();
                        }
                    }
                }

                // Render partikel
                for (let i = 0; i < particles.length; i++) {
                    particles[i].update();
                    particles[i].draw();
                }

                requestAnimationFrame(animate);
            }

            animate();
        }
    </script>
    @stack('scripts')
</body>
</html>
