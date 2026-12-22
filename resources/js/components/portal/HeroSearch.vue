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
    import { CheckIcon, ChevronDownIcon, MagnifyingGlassIcon, TagIcon, XMarkIcon } from '@heroicons/vue/20/solid';
    import {
        MagnifyingGlassIcon as MagnifyingGlassOutlineIcon,
        TagIcon as TagOutlineIcon,
    } from '@heroicons/vue/24/outline';
    import { nextTick, onUnmounted, ref, watch } from 'vue';
    import BaseBadge from '../BaseBadge.vue';

    defineProps({
        modelValue: {
            type: String,
            default: '',
        },
        tags: {
            type: Object,
            required: true,
        },
        selectedTags: {
            type: Array,
            required: true,
        },
        solid: {
            type: Boolean,
            default: false,
        },
        placeholder: {
            type: String,
            default: 'Search for articles and categories',
        },
    });

    const emit = defineEmits(['update:modelValue', 'toggle-tag', 'search']);

    const inputRef = ref(null);
    const tagsMode = ref('selected');

    const tagMenuOpen = ref(false);
    const tagMenuRef = ref(null);
    const tagMenuButtonRef = ref(null);

    const closeTagMenuOnOutsidePointerDown = (event) => {
        if (!event.composedPath().includes(tagMenuRef.value)) {
            tagMenuOpen.value = false;
        }
    };

    watch(tagMenuOpen, (isOpen) => {
        if (isOpen) {
            document.addEventListener('pointerdown', closeTagMenuOnOutsidePointerDown);
            nextTick(() => tagMenuRef.value?.querySelector('[role="menuitemcheckbox"]')?.focus());

            return;
        }

        document.removeEventListener('pointerdown', closeTagMenuOnOutsidePointerDown);
    });

    onUnmounted(() => document.removeEventListener('pointerdown', closeTagMenuOnOutsidePointerDown));

    const closeTagMenu = () => {
        tagMenuOpen.value = false;
        tagMenuButtonRef.value?.focus();
    };

    const closeTagMenuOnFocusLeave = (event) => {
        if (event.relatedTarget && !tagMenuRef.value?.contains(event.relatedTarget)) {
            tagMenuOpen.value = false;
        }
    };

    const moveTagMenuFocus = (event) => {
        const items = [...event.currentTarget.querySelectorAll('[role="menuitemcheckbox"]')];
        const currentIndex = items.indexOf(event.target);

        const nextIndex = {
            ArrowDown: (currentIndex + 1) % items.length,
            ArrowUp: currentIndex <= 0 ? items.length - 1 : currentIndex - 1,
            Home: 0,
            End: items.length - 1,
        }[event.key];

        if (nextIndex === undefined) {
            return;
        }

        event.preventDefault();
        items[nextIndex]?.focus();
    };

    defineExpose({
        focus: () => inputRef.value?.focus(),
    });
</script>

<template>
    <label for="search" class="sr-only">Search</label>
    <form v-if="solid" role="search" class="flex flex-col gap-y-3" @submit.prevent="emit('search')">
        <div
            class="flex items-center gap-x-1 rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-gray-950/5 transition duration-75 focus-within:ring-2 focus-within:ring-brand-500 sm:gap-x-2 sm:p-2"
        >
            <MagnifyingGlassOutlineIcon class="ms-2 hidden size-6 shrink-0 text-gray-400 sm:block" aria-hidden="true" />

            <input
                ref="inputRef"
                type="search"
                :value="modelValue"
                @input="emit('update:modelValue', $event.target.value)"
                id="search"
                autocomplete="off"
                :placeholder="placeholder"
                class="block min-w-0 flex-1 appearance-none border-none bg-transparent py-2 ps-2 pe-0 text-start text-base text-gray-950 placeholder:text-gray-500 focus:ring-0 focus:outline-none sm:pe-2 sm:text-lg"
            />

            <div
                v-if="tags.length > 0"
                ref="tagMenuRef"
                class="relative flex shrink-0 items-center border-s border-gray-200 ps-1 sm:ps-2"
                @keydown.escape="closeTagMenu"
                @focusout="closeTagMenuOnFocusLeave"
            >
                <button
                    ref="tagMenuButtonRef"
                    type="button"
                    aria-label="Filter by tag"
                    aria-haspopup="menu"
                    :aria-expanded="tagMenuOpen"
                    @click="tagMenuOpen = !tagMenuOpen"
                    class="flex items-center gap-x-1.5 rounded-lg px-2 py-2 text-sm font-medium text-gray-700 outline-none transition duration-75 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-brand-500"
                >
                    <TagOutlineIcon class="size-6 text-brand-600 sm:size-5" aria-hidden="true" />
                    <span class="hidden sm:inline">Filter by tag</span>
                    <BaseBadge v-if="selectedTags.length > 0" size="sm">{{ selectedTags.length }}</BaseBadge>
                    <ChevronDownIcon
                        class="hidden size-4 text-gray-400 transition duration-75 sm:block"
                        :class="tagMenuOpen && 'rotate-180'"
                        aria-hidden="true"
                    />
                </button>

                <div
                    v-if="tagMenuOpen"
                    role="menu"
                    aria-label="Filter by tag"
                    class="absolute end-0 top-full z-20 mt-3 max-h-72 w-64 overflow-y-auto rounded-lg bg-white p-1 shadow-lg ring-1 ring-gray-950/5"
                    @keydown="moveTagMenuFocus"
                >
                    <button
                        v-for="tag in tags"
                        :key="tag.id"
                        type="button"
                        role="menuitemcheckbox"
                        tabindex="-1"
                        :aria-checked="selectedTags.includes(tag.id)"
                        @click="emit('toggle-tag', tag.id)"
                        class="flex w-full items-center justify-between gap-x-2 rounded-md px-3 py-2 text-start text-sm text-gray-700 outline-none transition duration-75 hover:bg-gray-50 focus-visible:bg-gray-50"
                    >
                        <span class="min-w-0 truncate">{{ tag.name }}</span>
                        <CheckIcon
                            v-if="selectedTags.includes(tag.id)"
                            class="size-5 shrink-0 text-brand-600"
                            aria-hidden="true"
                        />
                    </button>
                </div>
            </div>

            <button
                type="submit"
                aria-label="Search"
                class="flex shrink-0 items-center justify-center rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white outline-none transition duration-75 hover:bg-brand-500 focus-visible:ring-2 focus-visible:ring-brand-500/50 sm:px-6 sm:py-3 sm:text-base"
            >
                <MagnifyingGlassOutlineIcon class="size-6 sm:hidden" aria-hidden="true" />
                <span class="hidden sm:inline">Search</span>
            </button>
        </div>

        <div v-if="selectedTags.length > 0" class="flex flex-wrap items-center gap-2">
            <BaseBadge
                v-for="tag in tags.filter((t) => selectedTags.includes(t.id))"
                :key="tag.id"
                tag="button"
                color="transparent-white"
                :icon="XMarkIcon"
                icon-position="after"
                :aria-label="`Remove ${tag.name} filter`"
                @click="emit('toggle-tag', tag.id)"
            >
                {{ tag.name }}
            </BaseBadge>
        </div>
    </form>
    <div
        v-else
        class="rounded-lg bg-white/10 ring-1 ring-white/20 transition duration-75 focus-within:bg-white/15 focus-within:ring-2 focus-within:ring-white/40"
    >
        <div class="flex">
            <div class="flex items-center gap-x-3 ps-3 pe-2">
                <MagnifyingGlassIcon class="size-5 text-white/70" aria-hidden="true" />
            </div>
            <div class="min-w-0 flex-1">
                <input
                    ref="inputRef"
                    type="search"
                    :value="modelValue"
                    @input="emit('update:modelValue', $event.target.value)"
                    id="search"
                    autocomplete="off"
                    :placeholder="placeholder"
                    class="block w-full appearance-none border-none bg-transparent ps-0 px-3 py-2 text-start text-sm leading-6 text-white placeholder:text-white/50 focus:placeholder:text-white/75 focus:ring-0 focus:outline-none [&::-webkit-search-cancel-button]:invert [&::-webkit-search-cancel-button]:brightness-0 [&::-webkit-search-cancel-button]:opacity-70 [&::-webkit-search-cancel-button]:hover:opacity-100"
                />
            </div>
        </div>

        <div v-if="tags.length > 0" class="flex flex-wrap items-center gap-2 border-t border-white/15 px-3 py-2">
            <button
                type="button"
                @click="tagsMode = tagsMode === 'selected' ? 'all' : 'selected'"
                class="inline-flex shrink-0 items-center gap-x-1.5 rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset transition duration-75"
                :class="
                    tagsMode === 'all'
                        ? 'bg-white/20 text-white ring-white/40'
                        : 'bg-white/10 text-white/70 ring-white/20 hover:bg-white/15 hover:text-white/90'
                "
            >
                <TagIcon class="size-3" aria-hidden="true" />
                <template v-if="tagsMode === 'selected' && selectedTags.length > 0">
                    Filter by tag · {{ selectedTags.length }}
                </template>
                <template v-else>Filter by tag</template>
            </button>

            <template v-if="tagsMode === 'selected'">
                <BaseBadge
                    v-for="tag in tags.filter((t) => selectedTags.includes(t.id))"
                    :key="tag.id"
                    tag="button"
                    color="transparent-white"
                    @click="emit('toggle-tag', tag.id)"
                >
                    {{ tag.name }}
                </BaseBadge>
            </template>

            <template v-else>
                <BaseBadge
                    v-for="tag in tags"
                    :key="tag.id"
                    tag="button"
                    color="transparent-white"
                    :class="selectedTags.includes(tag.id) ? '' : 'opacity-60 hover:opacity-90'"
                    @click="emit('toggle-tag', tag.id)"
                >
                    {{ tag.name }}
                </BaseBadge>
            </template>
        </div>
    </div>
</template>
