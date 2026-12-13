package com.opga.service.observer;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.stereotype.Component;

/** Logs listing lifecycle, interest, and rating transitions without exposing personal contact data. */
@Component
public class AuditLogObserver implements ListingObserver {

    private static final Logger log = LoggerFactory.getLogger(AuditLogObserver.class);

    @Override
    public void onListingChanged(ListingEvent event) {
        log.info("Listing event [type={}, listingId={}, ownerId={}, actorId={}]",
                event.type(), event.listingId(), event.ownerId(), event.actorId());
    }
}
