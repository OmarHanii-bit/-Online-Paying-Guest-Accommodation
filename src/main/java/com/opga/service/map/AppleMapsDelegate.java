package com.opga.service.map;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;

public class AppleMapsDelegate implements MapProviderDelegate {

    @Override
    public String providerName() {
        return "Apple Maps";
    }

    @Override
    public String buildUrl(String address) {
        String encoded = URLEncoder.encode(address == null ? "" : address, StandardCharsets.UTF_8);
        return "https://maps.apple.com/?q=" + encoded;
    }
}
