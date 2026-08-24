<script setup lang="ts"></script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-stone-50 px-4 py-10">
        <div class="mb-6 flex flex-col items-center gap-2">
            <div class="flex size-12 items-center justify-center rounded-xl bg-primary-600 text-xl font-bold text-white">
                S
            </div>
            <div class="text-center">
                <p class="text-lg font-bold text-stone-900">SimpleFun</p>
                <p class="text-xs text-stone-500">Restaurant OS</p>
            </div>
        </div>
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-200 sm:p-8">
            <slot />
        </div>
    </div>
</template>
