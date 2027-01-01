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
    import { ref, watch } from 'vue';

    const props = defineProps({
        hero: {
            type: Boolean,
            default: false,
        },
        heroImage: {
            type: String,
            default: null,
        },
        heroGradient: {
            type: Boolean,
            default: false,
        },
    });

    const heroImageFailed = ref(false);

    watch(
        () => props.heroImage,
        () => (heroImageFailed.value = false),
    );
</script>

<template>
    <div class="flex-1 bg-gray-50">
        <div
            :class="[
                hero && 'relative',
                hero || heroGradient
                    ? 'bg-[linear-gradient(to_right,rgba(var(--primary-950),1),rgba(var(--primary-800),1)_55%,rgba(var(--primary-600),1))]'
                    : 'bg-[linear-gradient(to_right_bottom,rgba(var(--primary-500),1),rgba(var(--primary-800),1))]',
            ]"
        >
            <div
                v-if="hero && heroImage && !heroImageFailed"
                class="absolute inset-0 overflow-hidden"
                aria-hidden="true"
            >
                <img
                    :src="heroImage"
                    alt=""
                    class="size-full object-cover object-right sm:object-center"
                    @error="heroImageFailed = true"
                />
                <div
                    class="absolute inset-0 bg-[linear-gradient(to_right,rgba(var(--primary-950),0.95),rgba(var(--primary-950),0.8)_55%,rgba(var(--primary-950),0.5))] sm:bg-[linear-gradient(to_right,rgba(var(--primary-950),0.95),rgba(var(--primary-950),0.85)_45%,rgba(var(--primary-950),0.45)_65%,rgba(var(--primary-950),0.15))]"
                ></div>
            </div>

            <div
                class="max-w-(--breakpoint-xl) flex flex-col mx-auto"
                :class="
                    hero
                        ? [
                              'relative gap-y-3 px-3 pt-10 sm:gap-y-8 sm:px-6 sm:pt-24',
                              $slots.overlap ? 'pb-15 sm:pb-32' : 'pb-10 sm:pb-20',
                          ]
                        : ['gap-y-6', $slots.overlap ? 'px-4 pt-12 pb-18 sm:px-6' : 'px-6 py-12']
                "
            >
                <div class="flex flex-col gap-y-3 text-left">
                    <slot name="breadcrumbs" />

                    <div class="flex flex-col" :class="hero ? 'max-w-2xl gap-y-3 px-2 sm:px-0' : 'gap-y-2'">
                        <div :class="$slots.headingBadge && 'flex flex-wrap items-center gap-x-4 gap-y-2'">
                            <h1
                                class="font-bold text-white"
                                :class="
                                    hero
                                        ? 'text-[1.75rem] leading-[1.1] tracking-tight text-balance sm:text-[2.75rem]'
                                        : 'text-3xl'
                                "
                            >
                                <slot name="heading" />
                            </h1>

                            <slot name="headingBadge" />
                        </div>
                        <div
                            v-if="$slots.description"
                            :class="hero ? 'hidden text-lg text-white/90 sm:block' : 'text-sm text-white/75'"
                        >
                            <slot name="description" />
                        </div>
                    </div>
                </div>

                <div v-if="$slots.belowHeaderContent" :class="hero && 'max-w-3xl'">
                    <slot name="belowHeaderContent" />
                </div>
            </div>
        </div>

        <div
            v-if="$slots.overlap"
            class="relative max-w-(--breakpoint-xl) mx-auto"
            :class="hero ? '-mt-12 px-3 sm:px-6' : '-mt-10 px-4 sm:px-6'"
        >
            <slot name="overlap" />
        </div>

        <div
            class="max-w-(--breakpoint-xl) mx-auto flex flex-col gap-y-6"
            :class="hero ? ['px-3 pb-8 sm:px-6', $slots.overlap ? 'pt-5 sm:pt-15' : 'pt-8'] : 'px-6 py-8'"
        >
            <slot />
        </div>
    </div>
</template>
