<!--
<COPYRIGHT>

    Copyright © 2016-2026, Canyon GBS LLC. All rights reserved.

    Canyon GBS Common is licensed under the Elastic License 2.0. For more details,
    see https://github.com/canyongbs/common/blob/main/LICENSE.

    Notice:

    - You may not provide the software to third parties as a hosted or managed
      service, where the service provides users with access to any substantial set of
      the features or functionality of the software.
    - You may not move, change, disable, or circumvent the license key functionality
      in the software, and you may not remove or obscure any functionality in the
      software that is protected by the license key.
    - You may not alter, remove, or obscure any licensing, copyright, or other notices
      of the licensor in the software. Any use of the licensor’s trademarks is subject
      to applicable law.
    - Canyon GBS LLC respects the intellectual property rights of others and expects the
      same in return. Canyon GBS™ and Canyon GBS Common are registered trademarks of
      Canyon GBS LLC, and we are committed to enforcing and protecting our trademarks
      vigorously.
    - The software solution, including services, infrastructure, and code, is offered as a
      Software as a Service (SaaS) by Canyon GBS LLC.
    - Use of this software implies agreement to the license terms and conditions as stated
      in the Elastic License 2.0.

    For more information or inquiries please visit our website at
    https://www.canyongbs.com or contact us via email at legal@canyongbs.com.

</COPYRIGHT>
-->
<script setup>
    import {
        ArrowRightEndOnRectangleIcon,
        ArrowRightStartOnRectangleIcon,
        ChevronDownIcon,
    } from '@heroicons/vue/20/solid';
    import { UserIcon } from '@heroicons/vue/24/outline';
    import { nextTick, onUnmounted, ref, watch } from 'vue';
    import BaseBadge from '../BaseBadge.vue';

    const props = defineProps({
        headerLogo: {
            type: String,
            required: true,
        },
        appName: {
            type: String,
            required: true,
        },
        user: {
            type: Object,
            default: null,
        },
        requiresAuthentication: {
            type: Boolean,
            default: false,
        },
        menuItems: {
            type: Array,
            required: true,
        },
        hideSearch: {
            type: Boolean,
            default: false,
        },
        accountMenu: {
            type: Boolean,
            default: false,
        },
    });

    const emit = defineEmits(['showLogin', 'logout', 'search']);

    const sidebarOpen = ref(false);
    const searchQuery = ref('');

    const onSearch = () => {
        emit('search', searchQuery.value);
    };

    const onSidebarSearch = () => {
        sidebarOpen.value = false;
        onSearch();
    };

    const accountMenuOpen = ref(false);
    const accountMenuRef = ref(null);
    const accountMenuButtonRef = ref(null);
    const signOutButtonRef = ref(null);

    const closeAccountMenuOnOutsidePointerDown = (event) => {
        if (!event.composedPath().includes(accountMenuRef.value)) {
            accountMenuOpen.value = false;
        }
    };

    watch(accountMenuOpen, (isOpen) => {
        if (isOpen) {
            document.addEventListener('pointerdown', closeAccountMenuOnOutsidePointerDown);
            nextTick(() => signOutButtonRef.value?.focus());

            return;
        }

        document.removeEventListener('pointerdown', closeAccountMenuOnOutsidePointerDown);
    });

    onUnmounted(() => document.removeEventListener('pointerdown', closeAccountMenuOnOutsidePointerDown));

    const closeAccountMenu = () => {
        accountMenuOpen.value = false;
        accountMenuButtonRef.value?.focus();
    };

    const closeAccountMenuOnFocusLeave = (event) => {
        if (event.relatedTarget && !accountMenuRef.value?.contains(event.relatedTarget)) {
            accountMenuOpen.value = false;
        }
    };

    const signOut = () => {
        accountMenuOpen.value = false;
        emit('logout');
    };
</script>

<template>
    <!-- Sidebar close overlay -->
    <Transition
        enter-active-class="transition duration-300"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-300"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-gray-950/50 xl:hidden" @click="sidebarOpen = false"></div>
    </Transition>

    <!-- Mobile sidebar -->
    <aside
        class="fixed inset-y-0 start-0 z-30 flex h-dvh w-80 flex-col bg-white shadow-xl ring-1 ring-gray-950/5 transition-all xl:hidden"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        :inert="!sidebarOpen"
    >
        <header class="flex h-16 shrink-0 items-center bg-white px-6 ring-1 ring-gray-950/5 shadow-xs">
            <div class="flex-1">
                <router-link :to="{ name: 'home' }" @click="sidebarOpen = false">
                    <img :src="headerLogo" :alt="appName" class="h-9 block" />
                </router-link>
            </div>
        </header>

        <nav class="flex grow flex-col gap-y-7 overflow-x-hidden overflow-y-auto px-4 py-4">
            <form v-if="accountMenu && !hideSearch" @submit.prevent="onSidebarSearch" class="md:hidden">
                <div
                    class="flex rounded-lg bg-white shadow-sm ring-1 ring-gray-950/10 transition duration-75 focus-within:ring-2 focus-within:ring-brand-600"
                >
                    <div class="flex items-center gap-x-3 ps-3 pe-2">
                        <svg
                            class="size-5 text-gray-400"
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <input
                            v-model="searchQuery"
                            type="search"
                            autocomplete="off"
                            placeholder="Search"
                            class="block w-full appearance-none border-none bg-transparent ps-0 px-3 py-1.5 text-start text-sm leading-6 text-gray-950 placeholder:text-gray-400 focus:ring-0 focus:outline-none"
                        />
                    </div>
                </div>
            </form>

            <slot name="mobile-actions" :close-sidebar="() => (sidebarOpen = false)" />

            <ul class="flex flex-col gap-y-1">
                <li v-for="item in menuItems" :key="item.label">
                    <router-link :to="{ name: item.routeName }" custom v-slot="{ navigate, isActive, isExactActive }">
                        <a
                            @click="
                                navigate();
                                sidebarOpen = false;
                            "
                            class="relative flex items-center gap-x-3 rounded-lg p-2 outline-none transition duration-75 cursor-pointer"
                            :class="
                                isActive || isExactActive || item.activeRoutes?.includes($route.name)
                                    ? 'bg-gray-100'
                                    : 'hover:bg-gray-100 focus-visible:bg-gray-100'
                            "
                        >
                            <component
                                :is="item.icon"
                                class="size-6"
                                :class="
                                    isActive || isExactActive || item.activeRoutes?.includes($route.name)
                                        ? 'text-brand-700'
                                        : 'text-gray-400'
                                "
                            />
                            <span
                                class="flex-1 truncate text-sm font-medium"
                                :class="
                                    isActive || isExactActive || item.activeRoutes?.includes($route.name)
                                        ? 'text-brand-700'
                                        : 'text-gray-700'
                                "
                            >
                                {{ item.label }}
                            </span>
                            <BaseBadge
                                v-if="item.badge !== undefined && item.badge !== null"
                                :color="
                                    isActive || isExactActive || item.activeRoutes?.includes($route.name)
                                        ? 'primary'
                                        : 'gray'
                                "
                                size="sm"
                            >
                                {{ item.badge }}
                            </BaseBadge>
                        </a>
                    </router-link>
                </li>
            </ul>
        </nav>
    </aside>

    <!-- Topbar -->
    <div class="sticky top-0 z-20 overflow-x-clip">
        <nav class="relative flex min-h-16 items-center bg-white px-4 shadow-xs ring-1 ring-gray-950/5">
            <!-- Mobile sidebar toggle -->
            <button
                type="button"
                class="relative flex size-9 items-center justify-center rounded-lg text-gray-500 outline-none transition duration-75 hover:text-gray-600 focus-visible:ring-2 focus-visible:ring-brand-600 xl:hidden"
                @click="sidebarOpen = true"
            >
                <svg
                    class="size-6"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="1.5"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
                    />
                </svg>
            </button>

            <!-- Logo (mobile, centered) -->
            <router-link v-if="accountMenu" :to="{ name: 'home' }" class="absolute left-1/2 -translate-x-1/2 xl:hidden">
                <img :src="headerLogo" :alt="appName" class="h-7.5 block" />
            </router-link>

            <!-- Logo (desktop) -->
            <div class="me-6 hidden items-center xl:flex">
                <router-link :to="{ name: 'home' }" class="ms-3">
                    <img :src="headerLogo" :alt="appName" class="h-9 block" />
                </router-link>
            </div>

            <!-- Nav items (desktop) -->
            <ul class="ms-4 me-4 hidden items-center gap-x-2 xl:my-2 xl:flex xl:flex-wrap xl:gap-y-1">
                <li v-for="item in menuItems" :key="item.label">
                    <router-link :to="{ name: item.routeName }" custom v-slot="{ navigate, isActive, isExactActive }">
                        <a
                            @click="navigate"
                            class="flex items-center justify-center gap-x-2 rounded-lg px-3 py-2 outline-none transition duration-75 hover:bg-gray-50 focus-visible:bg-gray-50 cursor-pointer"
                            :class="
                                (isActive || isExactActive || item.activeRoutes?.includes($route.name)) && 'bg-gray-50'
                            "
                        >
                            <span
                                class="text-sm font-medium"
                                :class="
                                    isActive || isExactActive || item.activeRoutes?.includes($route.name)
                                        ? 'text-brand-600'
                                        : 'text-gray-700'
                                "
                            >
                                {{ item.label }}
                            </span>
                            <BaseBadge
                                v-if="item.badge !== undefined && item.badge !== null"
                                :color="
                                    isActive || isExactActive || item.activeRoutes?.includes($route.name)
                                        ? 'primary'
                                        : 'gray'
                                "
                                size="sm"
                            >
                                {{ item.badge }}
                            </BaseBadge>
                        </a>
                    </router-link>
                </li>
            </ul>

            <!-- End section -->
            <div class="ms-auto flex items-center gap-x-4">
                <!-- Global search -->
                <form
                    v-if="!hideSearch"
                    @submit.prevent="onSearch"
                    class="items-center max-w-[12rem]"
                    :class="accountMenu ? 'hidden md:flex' : 'flex'"
                >
                    <div
                        class="flex rounded-lg bg-white shadow-sm ring-1 ring-gray-950/10 transition duration-75 focus-within:ring-2 focus-within:ring-brand-600"
                    >
                        <div class="flex items-center gap-x-3 ps-3 pe-2">
                            <svg
                                class="size-5 text-gray-400"
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <input
                                v-model="searchQuery"
                                type="search"
                                autocomplete="off"
                                placeholder="Search"
                                class="block w-full appearance-none border-none bg-transparent ps-0 px-3 py-1.5 text-start text-sm leading-6 text-gray-950 placeholder:text-gray-400 focus:ring-0 focus:outline-none"
                            />
                        </div>
                    </div>
                </form>

                <div v-if="accountMenu" class="hidden xl:contents">
                    <slot name="actions" />
                </div>
                <slot v-else name="actions" />

                <!-- Sign in / Sign out -->
                <div v-if="requiresAuthentication">
                    <div
                        v-if="user && accountMenu"
                        ref="accountMenuRef"
                        class="relative"
                        @keydown.escape="closeAccountMenu"
                        @focusout="closeAccountMenuOnFocusLeave"
                    >
                        <button
                            ref="accountMenuButtonRef"
                            type="button"
                            aria-label="Account menu"
                            aria-haspopup="menu"
                            :aria-expanded="accountMenuOpen"
                            @click="accountMenuOpen = !accountMenuOpen"
                            class="flex items-center gap-x-1 rounded-full outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                        >
                            <span
                                class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-brand-600 transition duration-75"
                                :class="accountMenuOpen ? 'ring-2 ring-brand-300' : 'hover:bg-brand-100'"
                            >
                                <UserIcon class="size-6" aria-hidden="true" />
                            </span>
                            <ChevronDownIcon
                                class="size-5 text-gray-500 transition duration-75"
                                :class="accountMenuOpen && 'rotate-180'"
                                aria-hidden="true"
                            />
                        </button>

                        <Transition
                            enter-active-class="transition duration-100 ease-out"
                            enter-from-class="opacity-0 scale-95"
                            enter-to-class="opacity-100 scale-100"
                            leave-active-class="transition duration-75 ease-in"
                            leave-from-class="opacity-100 scale-100"
                            leave-to-class="opacity-0 scale-95"
                        >
                            <div
                                v-if="accountMenuOpen"
                                role="menu"
                                aria-label="Account"
                                class="absolute end-0 top-full z-30 mt-2 w-48 origin-top-right rounded-lg bg-white p-1 shadow-lg ring-1 ring-gray-950/5"
                            >
                                <button
                                    ref="signOutButtonRef"
                                    type="button"
                                    role="menuitem"
                                    tabindex="-1"
                                    @click="signOut"
                                    class="flex w-full items-center gap-x-2 rounded-md px-3 py-2 text-sm font-medium text-gray-700 outline-none transition duration-75 hover:bg-gray-50 focus-visible:bg-gray-50"
                                >
                                    <ArrowRightStartOnRectangleIcon class="size-5 text-gray-400" aria-hidden="true" />
                                    Sign out
                                </button>
                            </div>
                        </Transition>
                    </div>
                    <button
                        v-else-if="user"
                        type="button"
                        @click="emit('logout')"
                        class="relative inline-grid grid-flow-col items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium outline-none transition duration-75 bg-brand-600 text-white hover:bg-brand-500 focus-visible:ring-2 focus-visible:ring-brand-500/50"
                    >
                        <ArrowRightStartOnRectangleIcon class="size-5" />
                        Sign out
                    </button>
                    <button
                        v-else
                        type="button"
                        @click="emit('showLogin')"
                        class="relative inline-grid grid-flow-col items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium outline-none transition duration-75 bg-brand-600 text-white hover:bg-brand-500 focus-visible:ring-2 focus-visible:ring-brand-500/50"
                    >
                        <ArrowRightEndOnRectangleIcon class="size-5" />
                        Sign in
                    </button>
                </div>
            </div>
        </nav>
    </div>
</template>
