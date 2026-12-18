import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    LayoutDashboard,
    Briefcase,
    Code2,
    MessageSquare,
    Star,
    Mail,
    Settings,
    AlertTriangle,
    Home,
    ShieldCheck,
    FileText,
} from 'lucide-vue-next';

/**
 * Build the dashboard navigation from a translator.
 *
 * `t` resolves labels at call time, so wrapping this in a computed (see
 * `useDashboardNavigation`) re-renders the sidebar when the locale changes
 * instead of keeping the labels from the initial setup.
 */
export function buildDashboardNavigation(t, unreadMessages = 0) {
    return [
        { name: t('dashboard'), href: 'dashboard', icon: LayoutDashboard },
        { name: t('dashboard_panel.projects.title'), href: 'projects.index', icon: Briefcase },
        { name: t('technologies.title'), href: 'technologies.index', icon: Code2 },
        { name: t('messages.title'), href: 'messages.index', icon: MessageSquare, badge: unreadMessages },
        { name: t('nav.testimonials'), href: 'testimonials.index', icon: Star },
        { name: t('nav.subscribers'), href: 'subscribers.index', icon: Mail },
        { name: t('settings.title'), href: 'dashboard.settings.index', icon: Settings },
        { name: t('nav.logs'), href: 'logs.index', icon: AlertTriangle },
    ];
}

export function useDashboardNavigation(unreadMessages) {
    const { t } = useI18n();

    const navigation = computed(() => buildDashboardNavigation(t, unreadMessages.value));

    const secondaryNavigation = computed(() => [
        { name: t('home'), href: '/', icon: Home, isExternal: true },
        { name: t('footer.privacy'), href: '/privacidad', icon: ShieldCheck },
        { name: t('footer.terms'), href: '/terminos', icon: FileText },
    ]);

    return { navigation, secondaryNavigation };
}
