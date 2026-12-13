package com.opga.web.view;

/** A listing plus access decisions and delegated map links kept out of templates. */
public record ListingDetailView(
        com.opga.domain.Listing listing,
        RatingSummary ratings,
        boolean canSeeContact,
        boolean interested,
        boolean owner,
        Integer viewerListingScore,
        Integer viewerOwnerScore,
        String googleMapUrl,
        String appleMapUrl) {
}
