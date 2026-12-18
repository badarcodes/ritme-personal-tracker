import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';
import {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    ArrowUpDown,
    Award,
    BarChart3,
    Bell,
    BookOpen,
    Brain,
    Calendar,
    CalendarDays,
    Check,
    CheckCircle2,
    CheckSquare,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Circle,
    Clock,
    Code2,
    Coins,
    Compass,
    Download,
    Droplets,
    Dumbbell,
    Eye,
    EyeOff,
    FileText,
    Filter,
    Flag,
    Flame,
    FolderKanban,
    Footprints,
    Gift,
    HeartPulse,
    Image,
    Info,
    KeyRound,
    LayoutDashboard,
    LayoutGrid,
    ListChecks,
    Lock,
    LogOut,
    Mail,
    Menu,
    Moon,
    Pencil,
    Plus,
    Printer,
    RefreshCw,
    Save,
    Search,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    StickyNote,
    Sun,
    Tag,
    Target,
    Trash2,
    TrendingUp,
    Trophy,
    User,
    UserCog,
    Wallet,
    X,
    createIcons,
} from 'lucide';

const ritmeIcons = {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    ArrowUpDown,
    Award,
    BarChart3,
    Bell,
    BookOpen,
    Brain,
    Calendar,
    CalendarDays,
    Check,
    CheckCircle2,
    CheckSquare,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Circle,
    Clock,
    Code2,
    Coins,
    Compass,
    Download,
    Droplets,
    Dumbbell,
    Eye,
    EyeOff,
    FileText,
    Filter,
    Flag,
    Flame,
    FolderKanban,
    Footprints,
    Gift,
    HeartPulse,
    Image,
    Info,
    KeyRound,
    LayoutDashboard,
    LayoutGrid,
    ListChecks,
    Lock,
    LogOut,
    Mail,
    Menu,
    Moon,
    Pencil,
    Plus,
    Printer,
    RefreshCw,
    Save,
    Search,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    StickyNote,
    Sun,
    Tag,
    Target,
    Trash2,
    TrendingUp,
    Trophy,
    User,
    UserCog,
    Wallet,
    X,
};

window.Alpine = Alpine;
window.Chart = Chart;
window.Swal = Swal;

window.refreshLucideIcons = () => {
    createIcons({
        icons: ritmeIcons,
        attrs: {
            'stroke-width': 1.75,
        },
    });
};

window.ritmeToast = (type, message) => {
    if (!message) {
        return;
    }

    const validIcons = ['success', 'warning', 'info', 'error'];
    const icon = validIcons.includes(type) ? type : 'info';

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon,
        title: message,
        showConfirmButton: false,
        timer: 3800,
        timerProgressBar: true,
        background: '#ffffff',
        color: '#0f172a',
        customClass: {
            popup: 'rounded-2xl border border-slate-200 shadow-lg text-sm',
        },
    });
};

window.confirmDeleteForm = (formElement, options = {}) => {
    const title = options.title || 'Hapus data ini?';
    const text = options.text || 'Tindakan ini tidak dapat dibatalkan.';
    const confirmText = options.confirmText || 'Ya, Hapus';

    Swal.fire({
        title,
        text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: confirmText,
        cancelButtonText: 'Batal',
        reverseButtons: true,
        background: '#ffffff',
        color: '#0f172a',
        customClass: {
            popup: 'rounded-2xl border border-slate-200 shadow-xl',
            confirmButton: 'rounded-xl px-4 py-2.5 text-sm font-semibold',
            cancelButton: 'rounded-xl px-4 py-2.5 text-sm font-medium',
        },
    }).then((result) => {
        if (result.isConfirmed && formElement) {
            formElement.submit();
        }
    });
};

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();

    document.querySelectorAll('form[data-confirm-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            window.confirmDeleteForm(form, {
                title: form.dataset.confirmTitle,
                text: form.dataset.confirmText,
                confirmText: form.dataset.confirmButton,
            });
        });
    });

    const flashEl = document.getElementById('ritme-flash-data');
    if (flashEl && flashEl.dataset.message) {
        window.ritmeToast(flashEl.dataset.type || 'info', flashEl.dataset.message);
    }
});
