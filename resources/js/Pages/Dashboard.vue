<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RackVisualization from '@/Components/RackVisualization.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    totalProducts: { type: Number, default: 0 },
    totalCategories: { type: Number, default: 0 },
    totalSuppliers: { type: Number, default: 0 },
    totalTransactions: { type: Number, default: 0 },
    lowStockProducts: { type: Array, default: () => [] },
    weeklyTransactions: { type: Array, default: () => [] },
    recentTransactions: { type: Array, default: () => [] },
});

const stats = computed(() => [
    { title: 'Total Produk', value: props.totalProducts, hint: 'SKU terdaftar', icon: 'box' },
    { title: 'Kategori', value: props.totalCategories, hint: 'Kelompok produk', icon: 'tag' },
    { title: 'Supplier', value: props.totalSuppliers, hint: 'Mitra pemasok', icon: 'truck' },
    { title: 'Transaksi', value: props.totalTransactions, hint: 'Pergerakan stok', icon: 'activity' },
]);
const maxWeekly = computed(() => Math.max(1, ...props.weeklyTransactions.map((day) => Number(day.total) || 0)));
const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value) || 0);
const formatDate = (value) => value ? new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value)) : '-';
</script>

<template>
    <Head title="Dashboard Gudang" />
    <AuthenticatedLayout>
        <template #header>
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-red-600 dark:text-red-400">Warehouse overview</p>
                <h2 class="mt-1 text-xl font-bold text-gray-900 dark:text-white">Dashboard Operasional</h2>
            </div>
        </template>

        <div class="min-h-screen bg-gray-50 py-7 dark:bg-gray-900">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="rounded-2xl border border-gray-200 bg-gradient-to-r from-red-50 via-white to-white p-6 shadow-sm dark:border-gray-700 dark:from-red-950/30 dark:via-gray-800 dark:to-gray-800 sm:p-8">
                    <p class="text-sm font-bold tracking-wide text-red-700 dark:text-red-300">WMS BLAADE</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Ringkasan gudang dalam satu tempat.</h1>
                    <p class="mt-2 max-w-2xl text-sm text-gray-600 dark:text-gray-300">Pantau master data, pergerakan stok, kapasitas lokasi, dan produk yang membutuhkan perhatian.</p>
                </section>

                <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <article v-for="(stat, index) in stats" :key="stat.title" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ stat.title }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ formatNumber(stat.value) }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ stat.hint }}</p>
                    </article>
                </section>

                <section class="grid grid-cols-1 gap-6 xl:grid-cols-5">
                    <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 xl:col-span-3">
                        <div class="flex items-center justify-between">
                            <div><h3 class="font-semibold text-gray-900 dark:text-white">Aktivitas transaksi</h3><p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Jumlah transaksi dalam tujuh hari terakhir</p></div>
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">7 hari</span>
                        </div>
                        <div v-if="weeklyTransactions.length" class="mt-7 flex h-52 items-end gap-3 sm:gap-5">
                            <div v-for="day in weeklyTransactions" :key="day.label" class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                                <span class="text-xs font-semibold text-gray-600 dark:text-gray-300">{{ formatNumber(day.total) }}</span>
                                <div class="flex h-36 w-full items-end overflow-hidden rounded-t-lg bg-gray-100 dark:bg-gray-700">
                                    <div class="w-full rounded-t-lg bg-red-500 transition-all" :style="{ height: (Number(day.total) ? Math.max(5, Number(day.total) / maxWeekly * 100) : 0) + '%' }"></div>
                                </div>
                                <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ day.label }}</span>
                            </div>
                        </div>
                        <p v-else class="mt-8 rounded-xl bg-gray-50 p-6 text-center text-sm text-gray-500 dark:bg-gray-900">Belum ada aktivitas transaksi dalam periode ini.</p>
                    </article>

                    <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 xl:col-span-2">
                        <div class="flex items-center justify-between">
                            <div><h3 class="font-semibold text-gray-900 dark:text-white">Perlu perhatian</h3><p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Produk pada atau di bawah stok minimum</p></div>
                            <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">{{ lowStockProducts.length }} item</span>
                        </div>
                        <div v-if="lowStockProducts.length" class="mt-4 divide-y divide-gray-100 dark:divide-gray-700">
                            <div v-for="product in lowStockProducts" :key="product.id" class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0"><p class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100">{{ product.name }}</p><p class="mt-1 text-xs text-gray-500">{{ product.sku }}</p></div>
                                <div class="shrink-0 text-right"><p class="text-sm font-bold text-red-600 dark:text-red-400">{{ formatNumber(product.stock) }} tersisa</p><p class="text-[11px] text-gray-500">Min. {{ formatNumber(product.min_stock) }}</p></div>
                            </div>
                        </div>
                        <div v-else class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300">Semua produk berada di atas batas stok minimum.</div>
                    </article>
                </section>

                <RackVisualization />

                <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-700"><h3 class="font-semibold text-gray-900 dark:text-white">Transaksi terbaru</h3><p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Aktivitas stok terakhir yang tercatat</p></div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50"><tr class="text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500"><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Produk</th><th class="px-5 py-3">Jenis</th><th class="px-5 py-3 text-right">Jumlah</th></tr></thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                <tr v-for="item in recentTransactions" :key="item.id">
                                    <td class="whitespace-nowrap px-5 py-3 text-sm text-gray-500 dark:text-gray-400">{{ formatDate(item.date) }}</td>
                                    <td class="px-5 py-3"><p class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ item.product?.name || 'Produk tidak tersedia' }}</p><p class="text-xs text-gray-500">{{ item.product?.sku || '-' }}</p></td>
                                    <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="item.type === 'in' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300'">{{ item.type === 'in' ? 'Barang masuk' : 'Barang keluar' }}</span></td>
                                    <td class="px-5 py-3 text-right text-sm font-bold text-gray-800 dark:text-gray-100">{{ formatNumber(item.quantity) }}</td>
                                </tr>
                                <tr v-if="recentTransactions.length === 0"><td colspan="4" class="px-5 py-10 text-center text-sm text-gray-500">Belum ada transaksi. Aktivitas stok akan muncul di sini.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
