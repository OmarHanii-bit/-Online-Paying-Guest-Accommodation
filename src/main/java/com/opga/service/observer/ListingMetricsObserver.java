package com.opga.service.observer;

import org.springframework.stereotype.Component;

import java.util.EnumMap;
import java.util.Map;
import java.util.concurrent.atomic.AtomicLong;

/** Maintains lightweight in-memory event counters across listing domain transitions. */
@Component
public class ListingMetricsObserver implements ListingObserver {

    private final Map<ListingEvent.EventType, AtomicLong> counts = new EnumMap<>(ListingEvent.EventType.class);

    public ListingMetricsObserver() {
        for (ListingEvent.EventType type : ListingEvent.EventType.values()) {
            counts.put(type, new AtomicLong());
        }
    }

    @Override
    public void onListingChanged(ListingEvent event) {
        counts.get(event.type()).incrementAndGet();
    }

    public long countOf(ListingEvent.EventType type) {
        return counts.get(type).get();
    }
}
