package com.opga.service.map;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;

public class GoogleMapsDelegate implements MapProviderDelegate {

    @Override
    public String providerName() {
        return "Google Maps";
    }

    @Override
    public String buildUrl(String address) {
        String encoded = URLEncoder.encode(address == null ? "" : address, StandardCharsets.UTF_8);
        return "https://www.google.com/maps/search/?api=1&query=" + encoded;
    }
}
