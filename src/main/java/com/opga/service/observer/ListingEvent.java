package com.opga.service.observer;

/** Immutable domain event emitted on listing lifecycle, interest, or rating changes. */
public record ListingEvent(long listingId, long actorId, long ownerId, EventType type) {

    public enum EventType {
        CREATED,
        UPDATED,
        STATUS_CHANGED,
        DELETED,
        INTEREST_ADDED,
        RATED
    }
}
