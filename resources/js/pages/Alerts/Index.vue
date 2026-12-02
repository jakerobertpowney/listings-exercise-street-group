<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../../components/AppLayout.vue';
import ListingCard from '../../components/ListingCard.vue';
import Pagination from '../../components/Pagination.vue';
import { describeSavedSearch, formatDate } from '../../format';

defineProps({
    alerts: { type: Object, required: true },
});
</script>

<template>
    <Head title="Alerts" />

    <AppLayout heading="Alerts" subheading="New listings that match your saved searches.">
        <ul v-if="alerts.data.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="alert in alerts.data" :key="alert.id" class="flex flex-col gap-2">
                <ListingCard :listing="alert.listing" />

                <p class="px-1 text-xs text-slate-500">
                    Alerted {{ formatDate(alert.created_at) }}
                    <!-- Empty when every search that matched has since been deleted. -->
                    <template v-if="alert.saved_searches.length">
                        &middot; matched
                        {{ alert.saved_searches.map(describeSavedSearch).join('; ') }}
                    </template>
                </p>
            </li>
        </ul>

        <p
            v-else
            class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500"
        >
            No alerts yet. We'll add one here when a new listing matches one of your
            <Link
                href="/saved-searches"
                class="font-medium text-slate-900 underline underline-offset-2"
            >saved searches</Link>.
        </p>

        <Pagination :meta="alerts.meta" :links="alerts.links" />
    </AppLayout>
</template>
