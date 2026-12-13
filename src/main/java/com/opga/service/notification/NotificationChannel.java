package com.opga.service.notification;

/** Delegate target for delivering or recording user notification intent. */
public interface NotificationChannel {

    String channelName();

    void dispatch(Long recipientUserId, String eventType, String summary);
}
