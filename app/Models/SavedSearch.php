<?php

namespace App\Models;

use App\Enums\PropertyType;
use Database\Factories\SavedSearchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A set of listing criteria a user wants to be alerted about.
 *
 * @property int $id
 * @property int $user_id
 * @property PropertyType|null $property_type
 * @property string|null $region
 * @property int|null $min_bedrooms
 * @property int|null $max_price
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 */
class SavedSearch extends Model
{
    /** @use HasFactory<SavedSearchFactory> */
    use HasFactory;

    protected $fillable = [
        'property_type',
        'region',
        'min_bedrooms',
        'max_price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'property_type' => PropertyType::class,
            'min_bedrooms' => 'integer',
            'max_price' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Saved searches whose criteria the given listing satisfies. The area must
     * be the listing's own; the other criteria are optional, and a null one
     * matches any listing.
     *
     * A saved search with no area never matches. The request has always
     * required one since the rule came in, so this only applies to rows saved
     * before it.
     *
     * This is the listings index filter (ListingController@index) run in the
     * other direction: there, criteria select listings; here, a listing selects
     * criteria. The two must agree, which SavedSearchMatchingTest checks.
     *
     * @param  Builder<SavedSearch>  $query
     */
    public function scopeMatchingListing(Builder $query, Listing $listing): void
    {
        $query
            ->where('region', $listing->branch->region)
            ->where(fn (Builder $q) => $q
                ->whereNull('property_type')
                ->orWhere('property_type', $listing->property_type))
            ->where(fn (Builder $q) => $q
                ->whereNull('min_bedrooms')
                ->orWhere('min_bedrooms', '<=', $listing->bedrooms))
            ->where(fn (Builder $q) => $q
                ->whereNull('max_price')
                ->orWhere('max_price', '>=', $listing->price));
    }
}
