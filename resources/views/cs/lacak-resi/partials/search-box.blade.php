<!-- Search Box Card (Smart Resi Search) -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs">
    <form action="{{ url()->current() }}" method="GET" class="flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <i data-lucide="search" class="w-5 h-5"></i>
            </span>
            <input type="text"
                   name="resi"
                   value="{{ $search ?? '' }}"
                   placeholder="Cari berdasarkan Nomor Resi ..."
                   class="w-full pl-11 pr-4 py-3 text-sm bg-slate-50 border border-slate-300 rounded-xl text-slate-900 font-bold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 tabular-nums">
        </div>
        <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-xs rounded-xl shadow-sm transition-colors flex items-center justify-center gap-2">
            <i data-lucide="search" class="w-4 h-4"></i>
            <span>Cari Status Resi</span>
        </button>
    </form>
</div>
