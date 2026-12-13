package com.opga.service.observer;

import com.opga.domain.UserPreference;
import com.opga.service.PreferenceService;
import com.opga.service.notification.NotificationService;
import org.springframework.stereotype.Component;

/**
 * Dispatches notification intent via {@link NotificationService} when a seeker expresses interest
 * or submits a rating and the listing owner has not opted out in {@link UserPreference}.
 */
@Component
public class InterestNotificationObserver implements ListingObserver {

    private final PreferenceService preferenceService;
    private final NotificationService notificationService;

    public InterestNotificationObserver(PreferenceService preferenceService,
                                        NotificationService notificationService) {
        this.preferenceService = preferenceService;
        this.notificationService = notificationService;
    }

    @Override
    public void onListingChanged(ListingEvent event) {
        if (event.type() != ListingEvent.EventType.INTEREST_ADDED
                && event.type() != ListingEvent.EventType.RATED) {
            return;
        }
        UserPreference pref = preferenceService.find(event.ownerId()).orElse(null);
        boolean enabled = switch (event.type()) {
            case INTEREST_ADDED -> pref == null || pref.isNotifyInterest();
            case RATED -> pref == null || pref.isNotifyRating();
            default -> false;
        };
        if (enabled) {
            notificationService.notifyUser(
                    event.ownerId(),
                    event.type().name(),
                    "Listing #" + event.listingId() + " updated by user #" + event.actorId());
        }
    }
}
