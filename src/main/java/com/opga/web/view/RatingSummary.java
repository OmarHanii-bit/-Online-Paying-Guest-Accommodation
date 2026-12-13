package com.opga.web.view;

import com.opga.domain.ListingRating;

import java.util.Collection;

/** Community and demo scores always travel separately, never merged (NFR-07). */
public record RatingSummary(
        Double communityListingAverage,
        Double communityOwnerAverage,
        long communityCount,
        Double demoListingAverage,
        Double demoOwnerAverage,
        long demoCount) {

    public static RatingSummary empty() {
        return new RatingSummary(null, null, 0, null, null, 0);
    }

    public static RatingSummary from(Collection<ListingRating> ratings) {
        double communityListing = 0;
        double communityOwner = 0;
        long communityCount = 0;
        double demoListing = 0;
        double demoOwner = 0;
        long demoCount = 0;
        for (ListingRating rating : ratings) {
            if (rating.isDemo()) {
                demoListing += rating.getListingScore();
                demoOwner += rating.getOwnerScore();
                demoCount++;
            } else {
                communityListing += rating.getListingScore();
                communityOwner += rating.getOwnerScore();
                communityCount++;
            }
        }
        return new RatingSummary(
                communityCount == 0 ? null : communityListing / communityCount,
                communityCount == 0 ? null : communityOwner / communityCount,
                communityCount,
                demoCount == 0 ? null : demoListing / demoCount,
                demoCount == 0 ? null : demoOwner / demoCount,
                demoCount);
    }

    public boolean hasCommunity() {
        return communityCount > 0;
    }

    public boolean hasDemo() {
        return demoCount > 0;
    }
}
