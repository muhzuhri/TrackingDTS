{{-- Reusable Clean Module Placeholder Component --}}
@props([
    'title' => 'Modul Dalam Pengembangan',
    'subtitle' => 'Fitur ini sedang dalam antrian siklus rilis berikutnya dari tim IT & Logistik PT DTS.',
    'backRoute' => route('dashboard.cs'),
    'moduleName' => 'Modul'
])

<div class="max-w-4xl mx-auto py-12">
    <div class="bg-white rounded-xl border border-slate-200 p-8 sm:p-12 text-center shadow-xs">
        <div class="w-16 h-16 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mx-auto mb-5 text-slate-500">
            <i data-lucide="hammer" class="w-8 h-8 text-blue-600"></i>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 mb-3">
            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
            Tahap Pengembangan (Roadmap v1.2)
        </span>

        <h2 class="text-xl sm:text-2xl font-bold text-slate-900 mb-2">
            {{ $title }}
        </h2>

        <p class="text-sm text-slate-600 max-w-md mx-auto mb-8 leading-relaxed">
            {{ $subtitle }}
        </p>

        <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 max-w-lg mx-auto text-left mb-8 space-y-2 text-xs text-slate-600">
            <div class="flex items-center justify-between font-semibold text-slate-800 border-b border-slate-200 pb-2">
                <span>Rencana Spesifikasi Teknis:</span>
                <span class="text-blue-600">{{ $moduleName }}</span>
            </div>
            <p>• Integrasi REST API Bea Cukai CEISA 4.0 & PPFTZ Batam</p>
            <p>• Validasi digital signature manifes kargo & B/L (Bill of Lading)</p>
            <p>• Otomatisasi notifikasi WhatsApp Gateway ke shipper & consignee</p>
        </div>

        <div class="flex items-center justify-center gap-3">
            <a href="{{ $backRoute }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg shadow-2xs transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Dashboard Utama</span>
            </a>
        </div>
    </div>
</div>
