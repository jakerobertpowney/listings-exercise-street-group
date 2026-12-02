<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../components/AppLayout.vue';
import { describeSavedSearch, formatDate } from '../../format';

defineProps({
    savedSearches: { type: Array, required: true },
});

// The same query string the listings filter form produces, so "View listings"
// lands on the listings page with this search applied.
function listingsQuery(savedSearch) {
    const { property_type, region, min_bedrooms, max_price } = savedSearch;

    return Object.fromEntries(
        Object.entries({ property_type, region, min_bedrooms, max_price }).filter(
            ([, value]) => value !== null,
        ),
    );
}

function remove(savedSearch) {
    router.delete(`/saved-searches/${savedSearch.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Saved searches" />

    <AppLayout
        heading="Saved searches"
        subheading="We'll alert you when a new listing matches one of these."
    >
        <ul v-if="savedSearches.length" class="flex flex-col gap-3">
            <li
                v-for="savedSearch in savedSearches"
                :key="savedSearch.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4"
            >
                <div class="flex flex-col gap-1">
                    <span class="font-medium text-slate-900">
                        {{ describeSavedSearch(savedSearch) }}
                    </span>
                    <span class="text-xs text-slate-400">
                        Saved {{ formatDate(savedSearch.created_at) }}
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        href="/"
                        :data="listingsQuery(savedSearch)"
                        class="rounded-lg px-3 py-2 text-sm text-slate-600 underline-offset-2 hover:underline"
                    >
                        View listings
                    </Link>
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:border-red-600 hover:text-red-600"
                        @click="remove(savedSearch)"
                    >
                        Delete
                    </button>
                </div>
            </li>
        </ul>

        <p
            v-else
            class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500"
        >
            You have no saved searches yet. Filter the
            <Link href="/" class="font-medium text-slate-900 underline underline-offset-2">listings</Link>
            and choose "Save this search".
        </p>
    </AppLayout>
</template>
