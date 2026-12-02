const priceFormatter = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
    maximumFractionDigits: 0,
});

export function formatPrice(price) {
    return priceFormatter.format(price);
}

export function formatDate(iso) {
    if (!iso) {
        return null;
    }

    return new Intl.DateTimeFormat('en-GB', { dateStyle: 'long' }).format(new Date(iso));
}

// The criteria a saved search has set, as short labels. A null criterion means
// "any", so it is left out.
export function describeSavedSearch(savedSearch) {
    return [
        savedSearch.property_type_label,
        savedSearch.region,
        savedSearch.min_bedrooms && `${savedSearch.min_bedrooms}+ beds`,
        savedSearch.max_price && `Up to ${formatPrice(savedSearch.max_price)}`,
    ]
        .filter(Boolean)
        .join(' · ');
}
