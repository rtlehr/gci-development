import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Package, Settings, Users, BriefcaseBusiness, FileText, LayoutDashboard, BarChart3, ClipboardList } from 'lucide-vue-next';

const icons = { Package, Settings, Users, BriefcaseBusiness, FileText, LayoutDashboard, BarChart3, ClipboardList };
type Entry = { id: string; label: string; href: string; placement: 'portal' | 'admin'; icon: keyof typeof icons; order: number };

export function useModuleNavigation(placement: Entry['placement']) {
    const page = usePage();
    return computed(() => ((page.props.moduleNavigation as Entry[] | undefined) ?? [])
        .filter((entry) => entry.placement === placement)
        .map((entry) => ({ ...entry, component: icons[entry.icon] ?? Package })));
}
