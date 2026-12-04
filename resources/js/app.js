import Alpine from 'alpinejs';
import {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    Award,
    BarChart3,
    Boxes,
    Building,
    Building2,
    Camera,
    Check,
    CheckCheck,
    CheckCircle,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    ClipboardList,
    Clock,
    Database,
    DollarSign,
    Download,
    Edit3,
    ExternalLink,
    Eye,
    FileCheck,
    FileCheck2,
    FilePlus,
    Files,
    FileSpreadsheet,
    FileText,
    Filter,
    FolderOpen,
    GitPullRequest,
    Hammer,
    Headset,
    History,
    Inbox,
    Info,
    KeyRound,
    LayoutDashboard,
    Lock,
    LogOut,
    Mail,
    Map,
    MapPin,
    Maximize2,
    Menu,
    Minimize2,
    Minus,
    Navigation,
    Package,
    Paperclip,
    Plane,
    Plus,
    PlusCircle,
    Printer,
    Receipt,
    RefreshCw,
    RotateCcw,
    Search,
    Shield,
    ShieldCheck,
    Ship,
    Sparkles,
    Trash2,
    TrendingUp,
    Truck,
    Upload,
    User,
    UserCheck,
    UserCog,
    UserPlus,
    Users,
    X,
    createIcons,
} from 'lucide';

const usedLucideIcons = {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    Award,
    BarChart3,
    Boxes,
    Building,
    Building2,
    Camera,
    Check,
    CheckCheck,
    CheckCircle,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    ClipboardList,
    Clock,
    Database,
    DollarSign,
    Download,
    Edit3,
    ExternalLink,
    Eye,
    FileCheck,
    FileCheck2,
    FilePlus,
    Files,
    FileSpreadsheet,
    FileText,
    Filter,
    FolderOpen,
    GitPullRequest,
    Hammer,
    Headset,
    History,
    Inbox,
    Info,
    KeyRound,
    LayoutDashboard,
    Lock,
    LogOut,
    Mail,
    Map,
    MapPin,
    Maximize2,
    Menu,
    Minimize2,
    Minus,
    Navigation,
    Package,
    Paperclip,
    Plane,
    Plus,
    PlusCircle,
    Printer,
    Receipt,
    RefreshCw,
    RotateCcw,
    Search,
    Shield,
    ShieldCheck,
    Ship,
    Sparkles,
    Trash2,
    TrendingUp,
    Truck,
    Upload,
    User,
    UserCheck,
    UserCog,
    UserPlus,
    Users,
    X,
};

window.Alpine = Alpine;

// Bungkus createIcons dengan ikon yang dipakai saja (tree-shaking)
window.lucide = {
    createIcons: (options = {}) => createIcons({ icons: usedLucideIcons, ...options }),
    icons: usedLucideIcons,
};

// Helper lazy-load Leaflet & Chart.js hanya di halaman yang membutuhkan
window.loadLeaflet = async () => {
    if (!window.L) {
        await import('leaflet/dist/leaflet.css');
        const mod = await import('leaflet');
        window.L = mod.default || mod;
    }
    return window.L;
};

window.loadChartJs = async () => {
    if (!window.Chart) {
        const mod = await import('chart.js/auto');
        window.Chart = mod.default || mod;
    }
    return window.Chart;
};

// Jalankan Alpine setelah semua module JS halaman selesai teregistrasi sebelum DOMContentLoaded
window.addEventListener('DOMContentLoaded', async () => {
    const needsLeaflet = Boolean(document.querySelector('#tracking-map, #cs-route-map, #public-tracking-map, #input-booking-map, [id*="map"]'));
    const needsChart = Boolean(document.querySelector('canvas'));

    if (needsLeaflet) {
        await window.loadLeaflet();
    }
    if (needsChart) {
        await window.loadChartJs();
    }

    if (!window.__dtsAlpineStarted) {
        window.__dtsAlpineStarted = true;
        Alpine.start();
    }
    window.lucide.createIcons();
});
