package com.opga.service.observer;

/** Observer contract for reacting to listing lifecycle, interest, and rating transitions. */
public interface ListingObserver {

    void onListingChanged(ListingEvent event);
}
