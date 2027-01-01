<!--
<COPYRIGHT>

    Copyright © 2016-2027, Canyon GBS LLC. All rights reserved.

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
    import BaseBadge from '../BaseBadge.vue';

    const props = defineProps({
        tabs: {
            type: Array,
            required: true,
        },
        modelValue: {
            type: String,
            required: true,
        },
        contained: {
            type: Boolean,
            default: false,
        },
        variant: {
            type: String,
            default: 'pills',
            validator: (value) => ['pills', 'underline'].includes(value),
        },
        label: {
            type: String,
            default: null,
        },
        idPrefix: {
            type: String,
            default: null,
        },
    });

    const emit = defineEmits(['update:modelValue']);

    const navClasses = computed(() => {
        if (props.variant === 'underline') {
            return 'gap-x-8';
        }

        return [
            'gap-x-1',
            props.contained
                ? 'border-b border-gray-200 px-3 py-2.5'
                : 'rounded-lg bg-white p-2 shadow-sm ring-1 ring-gray-950/5',
        ];
    });

    function tabClasses(tab) {
        const isSelected = props.modelValue === tab.value;

        if (props.variant === 'underline') {
            return [
                'border-b-2 py-4 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-600',
                isSelected ? 'border-brand-600' : 'border-transparent hover:border-gray-300',
            ];
        }

        return ['rounded-md px-3 py-2', isSelected ? 'bg-gray-50' : 'hover:bg-gray-50 focus-visible:bg-gray-50'];
    }

    const tabElements = [];

    // Only the selected tab (or the first, when none is selected) is in the Tab sequence; arrow keys move between tabs.
    const tabbableIndex = computed(() =>
        Math.max(
            props.tabs.findIndex((tab) => tab.value === props.modelValue),
            0,
        ),
    );

    function focusTab(index) {
        tabElements[(index + props.tabs.length) % props.tabs.length]?.focus();
    }

    function onKeydown(event, index) {
        const targets = {
            ArrowRight: index + 1,
            ArrowLeft: index - 1,
            Home: 0,
            End: props.tabs.length - 1,
        };

        if (!(event.key in targets)) {
            return;
        }

        event.preventDefault();
        focusTab(targets[event.key]);
    }
</script>

<template>
    <nav class="flex max-w-full overflow-x-auto" :class="navClasses" role="tablist" :aria-label="label ?? undefined">
        <button
            v-for="(tab, index) in tabs"
            :key="tab.value"
            :ref="(element) => (tabElements[index] = element)"
            type="button"
            role="tab"
            :tabindex="index === tabbableIndex ? 0 : -1"
            :id="idPrefix ? `${idPrefix}-tab-${tab.value}` : undefined"
            :aria-selected="modelValue === tab.value"
            :aria-controls="idPrefix ? `${idPrefix}-panel-${tab.value}` : undefined"
            @click="emit('update:modelValue', tab.value)"
            @keydown="onKeydown($event, index)"
            class="flex items-center justify-center gap-x-2 text-sm font-medium whitespace-nowrap transition duration-75 outline-none"
            :class="tabClasses(tab)"
        >
            <component
                v-if="tab.icon"
                :is="tab.icon"
                class="size-5 shrink-0 transition duration-75"
                :class="modelValue === tab.value ? 'text-brand-600' : 'text-gray-400'"
            />
            <span
                class="transition duration-75"
                :class="modelValue === tab.value ? 'text-brand-700' : 'text-gray-500'"
                >{{ tab.label }}</span
            >
            <BaseBadge
                v-if="tab.badge !== undefined && tab.badge !== null"
                :color="modelValue === tab.value ? 'primary' : 'gray'"
                size="sm"
            >
                {{ tab.badge }}
            </BaseBadge>
        </button>
    </nav>
</template>
