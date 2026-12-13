package com.opga.service.notification;

import org.springframework.stereotype.Service;

import java.util.Objects;

/**
 * Delegation pattern: routes notification dispatches to a swappable {@link NotificationChannel}
 * via composition so an SMTP/push provider can replace {@link IntentNotificationChannel} cleanly.
 */
@Service
public class NotificationService {

    private NotificationChannel channel;

    public NotificationService(NotificationChannel channel) {
        this.channel = Objects.requireNonNull(channel, "channel");
    }

    public void setChannel(NotificationChannel channel) {
        this.channel = Objects.requireNonNull(channel, "channel");
    }

    public NotificationChannel getChannel() {
        return channel;
    }

    public void notifyUser(Long recipientUserId, String eventType, String summary) {
        if (recipientUserId != null) {
            channel.dispatch(recipientUserId, eventType, summary);
        }
    }
}
