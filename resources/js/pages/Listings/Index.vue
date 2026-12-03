<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AppLayout from '../../components/AppLayout.vue';
import ListingCard from '../../components/ListingCard.vue';
import ListingFilters from '../../components/ListingFilters.vue';
import Pagination from '../../components/Pagination.vue';

const props = defineProps({
    listings: { type: Object, required: true },
    branches: { type: Array, required: true },
    propertyTypes: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const processing = ref(false);

// Seeded from the server so the filter form survives a refresh, a shared link
// or the back button — the query string is the single source of truth.
const form = ref({
    property_type: props.filters.property_type ?? '',
    region: props.filters.region ?? '',
    min_bedrooms: props.filters.min_bedrooms ?? '',
    max_price: props.filters.max_price ?? '',
});

// A search needs an area; only the unfiltered page loads without one. The
// server enforces this too (ListingIndexRequest). Checking here as well saves a
// round trip and keeps the form's other fields as the user left them.
const areaMissing = ref(false);

function search() {
    // Blank fields are dropped rather than sent empty, so the URL stays clean.
    const query = Object.fromEntries(
        Object.entries(form.value).filter(([, value]) => value !== '' && value !== null),
    );

    areaMissing.value = Object.keys(query).length > 0 && !query.region;

    if (areaMissing.value) {
        return;
    }

    router.get('/', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        // Inertia cancels the in-flight visit when a new one starts, so rapid
        // searches can't land out of order.
        onStart: () => (processing.value = true),
        onFinish: () => (processing.value = false),
    });
}

function reset() {
    form.value = { property_type: '', region: '', min_bedrooms: '', max_price: '' };
    search();
}

// A saved search is made from the filters that are applied (the query string),
// not from edits still sitting in the form, so it always matches the results
// the user is looking at.
const appliedFilters = computed(() =>
    Object.fromEntries(
        Object.entries(props.filters).filter(([, value]) => value !== '' && value !== null),
    ),
);

// A saved search must have an area: without one it would match new listings
// everywhere and flood the user with alerts.
const canSaveSearch = computed(() => Boolean(appliedFilters.value.region));

const saving = ref(false);

// The local area check first, then anything the server rejected.
const errors = computed(() => [
    ...(areaMissing.value ? ['Choose an area to search listings.'] : []),
    ...Object.values(usePage().props.errors ?? {}),
]);

function saveSearch() {
    router.post('/saved-searches', appliedFilters.value, {
        preserveScroll: true,
        onStart: () => (saving.value = true),
        onFinish: () => (saving.value = false),
    });
}
</script>

<template>
    <Head title="Properties for sale" />

    <AppLayout heading="Properties for sale" subheading="Across our branches.">
        <ListingFilters
            v-model="form"
            :branches="branches"
            :property-types="propertyTypes"
            :processing="processing"
            @submit="search"
            @reset="reset"
        />

        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-500" aria-live="polite">
                <span v-if="processing">Loading…</span>
                <span v-else>{{ listings.meta.total }} listing(s) found</span>
            </p>

            <button
                type="button"
                :disabled="!canSaveSearch || saving"
                :title="canSaveSearch ? null : 'Search an area to save it'"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-900 transition hover:border-slate-900 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:border-slate-300"
                @click="saveSearch"
            >
                Save this search
            </button>
        </div>

        <p v-if="errors.length" class="mb-4 text-sm text-red-600" role="alert">
            {{ errors[0] }}
        </p>

        <div
            v-if="listings.data.length"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
            :class="processing && 'opacity-50 transition'"
        >
            <ListingCard
                v-for="listing in listings.data"
                :key="listing.id"
                :listing="listing"
            />
        </div>

        <p
            v-else
            class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500"
        >
            No listings match those filters.
        </p>

        <Pagination :meta="listings.meta" :links="listings.links" />
    </AppLayout>
</template>
