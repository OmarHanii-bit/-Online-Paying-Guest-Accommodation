package com.opga.service.notification;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.stereotype.Component;

/**
 * Default channel that records notification intent in application logs without requiring an
 * external SMTP/SMS gateway in the academic deployment scope.
 */
@Component
public class IntentNotificationChannel implements NotificationChannel {

    private static final Logger log = LoggerFactory.getLogger(IntentNotificationChannel.class);

    @Override
    public String channelName() {
        return "intent-log";
    }

    @Override
    public void dispatch(Long recipientUserId, String eventType, String summary) {
        log.info("Notification intent [recipientUserId={}, event={}, summary={}]",
                recipientUserId, eventType, summary);
    }
}
