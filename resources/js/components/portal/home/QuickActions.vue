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
    import { computed } from 'vue';

    const props = defineProps({
        actions: {
            type: Array,
            required: true,
        },
    });

    const desktopColumnClasses = {
        1: 'lg:grid-cols-1',
        2: 'lg:grid-cols-2',
        3: 'lg:grid-cols-3',
        4: 'lg:grid-cols-4',
    };

    const gridClasses = computed(() => [
        props.actions.length > 1 ? 'grid-cols-2' : 'grid-cols-1',
        desktopColumnClasses[props.actions.length],
    ]);

    const dividerClasses = {
        vertical: 'before:absolute before:inset-y-4 before:start-0 before:w-px before:bg-gray-200',
        desktopVertical:
            'lg:before:absolute lg:before:inset-y-4 lg:before:start-0 lg:before:w-px lg:before:bg-gray-200',
        mobileHorizontal: 'after:absolute after:inset-x-4 after:top-0 after:h-px after:bg-gray-200 lg:after:hidden',
    };

    const tileClasses = (index) => {
        const isOddLastTile =
            props.actions.length > 1 && props.actions.length % 2 === 1 && index === props.actions.length - 1;

        return [
            index % 2 === 1 && dividerClasses.vertical,
            index % 2 === 0 && index > 0 && dividerClasses.desktopVertical,
            index > 1 && dividerClasses.mobileHorizontal,
            isOddLastTile && 'col-span-2 lg:col-span-1',
        ];
    };
</script>

<template>
    <nav aria-label="Quick actions" class="rounded-xl bg-white p-2 shadow-lg ring-1 ring-gray-950/5">
        <ul class="grid" :class="gridClasses">
            <li v-for="(action, index) in actions" :key="action.key" class="relative" :class="tileClasses(index)">
                <router-link
                    :to="action.to"
                    class="group flex h-full flex-col items-center gap-3 rounded-lg p-4 text-center outline-none transition duration-75 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-brand-600 lg:flex-row lg:gap-4 lg:p-5 lg:text-start"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg"
                        :class="action.tone === 'warning' ? 'bg-amber-50 text-amber-600' : 'bg-brand-50 text-brand-600'"
                    >
                        <component :is="action.icon" class="size-6" aria-hidden="true" />
                    </span>

                    <span class="flex min-w-0 flex-col gap-0.5">
                        <span class="text-base font-semibold text-gray-950">{{ action.label }}</span>
                        <span
                            class="text-sm"
                            :class="action.tone === 'warning' ? 'font-medium text-amber-800' : 'text-gray-500'"
                        >
                            {{ action.description }}
                        </span>
                    </span>
                </router-link>
            </li>
        </ul>
    </nav>
</template>
