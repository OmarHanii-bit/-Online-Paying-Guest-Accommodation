package com.opga.service.observer;

import org.springframework.stereotype.Component;

import java.util.List;
import java.util.concurrent.CopyOnWriteArrayList;

/**
 * Observer Subject: decouples {@link com.opga.service.ListingService} state transitions from
 * downstream audit logging, metrics tracking, and preference-aware notification dispatch.
 */
@Component
public class ListingSubject {

    private final CopyOnWriteArrayList<ListingObserver> observers;

    public ListingSubject(List<ListingObserver> initialObservers) {
        this.observers = new CopyOnWriteArrayList<>(initialObservers == null ? List.of() : initialObservers);
    }

    public void subscribe(ListingObserver observer) {
        if (observer != null) {
            observers.addIfAbsent(observer);
        }
    }

    public void unsubscribe(ListingObserver observer) {
        observers.remove(observer);
    }

    public int observerCount() {
        return observers.size();
    }

    public void notifyObservers(ListingEvent event) {
        for (ListingObserver observer : observers) {
            observer.onListingChanged(event);
        }
    }
}
