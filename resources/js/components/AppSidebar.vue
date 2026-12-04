<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Coins,
    CreditCard,
    FolderGit2,
    FolderTree,
    LayoutGrid,
    MapPin,
    Package,
    Percent,
    ReceiptText,
    ShoppingCart,
    Truck,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
// The Teams feature is currently disabled. Restore this import and the
// <TeamSwitcher /> usage below to re-enable it.
// import TeamSwitcher from '@/components/TeamSwitcher.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as carriersIndex } from '@/routes/admin/carriers';
import { index as cartsIndex } from '@/routes/admin/carts';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index as currenciesIndex } from '@/routes/admin/currencies';
import { index as ordersIndex } from '@/routes/admin/orders';
import { index as paymentMethodsIndex } from '@/routes/admin/payment-methods';
import { index as placesIndex } from '@/routes/admin/places';
import { index as productsIndex } from '@/routes/admin/products';
import { index as taxesIndex } from '@/routes/admin/taxes';
import type { NavItem } from '@/types';

const page = usePage();
const dashboardUrl = computed(() => dashboard().url);

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: 'Dashboard',
        href: dashboardUrl.value,
        icon: LayoutGrid,
    },
    {
        title: 'Orders',
        href: ordersIndex().url,
        icon: ReceiptText,
        badge: page.props.ordersAwaitingFulfilment,
    },
    {
        title: 'Carts',
        href: cartsIndex().url,
        icon: ShoppingCart,
    },
    {
        title: 'Products',
        href: productsIndex().url,
        icon: Package,
    },
    {
        title: 'Categories',
        href: categoriesIndex().url,
        icon: FolderTree,
    },
    {
        title: 'Currencies',
        href: currenciesIndex().url,
        icon: Coins,
    },
    {
        title: 'Taxes',
        href: taxesIndex().url,
        icon: Percent,
    },
    {
        title: 'Places',
        href: placesIndex().url,
        icon: MapPin,
    },
    {
        title: 'Payment methods',
        href: paymentMethodsIndex().url,
        icon: CreditCard,
    },
    {
        title: 'Carriers',
        href: carriersIndex().url,
        icon: Truck,
    },
]);

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboardUrl">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <!-- The Teams feature is currently disabled. Restore the
                 <TeamSwitcher /> usage below to re-enable it. -->
            <!--
            <SidebarMenu>
                <SidebarMenuItem>
                    <TeamSwitcher />
                </SidebarMenuItem>
            </SidebarMenu>
            -->
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
