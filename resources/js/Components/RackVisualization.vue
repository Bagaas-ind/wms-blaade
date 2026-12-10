<script setup>
import { onMounted, ref } from 'vue';

const bins = ref([]);
const loading = ref(true);
const error = ref('');

onMounted(async () => {
    try {
        const response = await fetch('/api/racks', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error(response.status === 401 || response.status === 403
                ? 'Sesi tidak valid. Silakan masuk kembali.'
                : 'Status lokasi belum dapat dimuat.');
        }

        const payload = await response.json();
        bins.value = Array.isArray(payload.data) ? payload.data : [];
    } catch (cause) {
        error.value = cause instanceof Error ? cause.message : 'Terjadi kesalahan saat memuat lokasi.';
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="mb-5 flex items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-gray-900 dark:text-white">Kapasitas lokasi penyimpanan</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Ringkasan isi bin berdasarkan penempatan stok</p>
            </div>
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ bins.length }} lokasi</span>
        </div>

        <div v-if="loading" class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
            <div v-for="n in 6" :key="n" class="h-24 animate-pulse rounded-xl bg-gray-100 dark:bg-gray-700"></div>
        </div>

        <p v-else-if="error" role="alert" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-900/20 dark:text-amber-200">{{ error }}</p>

        <div v-else-if="bins.length" class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
            <article v-for="bin in bins" :key="bin.id" class="rounded-xl border p-3" :class="bin.status === 'Full' ? 'border-red-200 bg-red-50 dark:border-red-900/60 dark:bg-red-950/20' : bin.status === 'Partial' ? 'border-amber-200 bg-amber-50 dark:border-amber-900/60 dark:bg-amber-950/20' : 'border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/40'">
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate text-sm font-bold text-gray-900 dark:text-white">{{ bin.code }}</span>
                    <span class="h-2 w-2 shrink-0 rounded-full" :class="bin.status === 'Full' ? 'bg-red-500' : bin.status === 'Partial' ? 'bg-amber-500' : 'bg-gray-400'"></span>
                </div>
                <p class="mt-2 text-xs text-gray-600 dark:text-gray-300">{{ bin.current_stock }} / {{ bin.capacity }} unit</p>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                    <div class="h-full rounded-full" :class="bin.status === 'Full' ? 'bg-red-500' : bin.status === 'Partial' ? 'bg-amber-500' : 'bg-gray-400'" :style="{ width: Math.min(100, Math.max(0, bin.percentage)) + '%' }"></div>
                </div>
                <p class="mt-2 text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ bin.percentage }}% terisi</p>
            </article>
        </div>

        <div v-else class="rounded-xl border border-dashed border-gray-300 px-4 py-8 text-center dark:border-gray-700">
            <p class="text-sm font-medium text-gray-700 dark:text-gray-200">Belum ada lokasi penyimpanan</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Tambahkan gudang, zona, rak, dan bin untuk melihat kapasitas.</p>
        </div>
    </section>
</template>
