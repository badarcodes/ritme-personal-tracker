import Alpine from 'alpinejs';
import {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    BarChart3,
    BookOpen,
    Calendar,
    CheckCircle2,
    CheckSquare,
    ChevronDown,
    Compass,
    Eye,
    EyeOff,
    Flame,
    Info,
    KeyRound,
    LayoutDashboard,
    LayoutGrid,
    Lock,
    LogOut,
    Mail,
    Menu,
    Save,
    Settings,
    ShieldCheck,
    Target,
    User,
    UserCog,
    X,
    createIcons,
} from 'lucide';

const ritmeIcons = {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    BarChart3,
    BookOpen,
    Calendar,
    CheckCircle2,
    CheckSquare,
    ChevronDown,
    Compass,
    Eye,
    EyeOff,
    Flame,
    Info,
    KeyRound,
    LayoutDashboard,
    LayoutGrid,
    Lock,
    LogOut,
    Mail,
    Menu,
    Save,
    Settings,
    ShieldCheck,
    Target,
    User,
    UserCog,
    X,
};

window.Alpine = Alpine;
window.refreshLucideIcons = () => {
    createIcons({
        icons: ritmeIcons,
        attrs: {
            'stroke-width': 1.75,
        },
    });
};

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
});
