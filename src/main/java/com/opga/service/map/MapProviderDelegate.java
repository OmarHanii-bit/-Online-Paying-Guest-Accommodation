package com.opga.service.map;

/** Strategy/delegate contract for external map deep-link generation without provider lock-in. */
public interface MapProviderDelegate {

    String providerName();

    String buildUrl(String address);
}
