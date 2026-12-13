package com.opga.service.map;

import org.springframework.stereotype.Service;

import java.util.Objects;

/**
 * Delegation pattern: forwards map deep-link generation to swappable {@link MapProviderDelegate}
 * implementations via composition rather than inheritance.
 */
@Service
public class MapLinkService {

    private MapProviderDelegate defaultDelegate;
    private final MapProviderDelegate googleDelegate;
    private final MapProviderDelegate appleDelegate;

    public MapLinkService() {
        this.googleDelegate = new GoogleMapsDelegate();
        this.appleDelegate = new AppleMapsDelegate();
        this.defaultDelegate = this.googleDelegate;
    }

    public void setDelegate(MapProviderDelegate delegate) {
        this.defaultDelegate = Objects.requireNonNull(delegate, "delegate");
    }

    public MapProviderDelegate getDelegate() {
        return defaultDelegate;
    }

    public String generateLink(String address) {
        return defaultDelegate.buildUrl(address);
    }

    public String googleUrl(String address) {
        return googleDelegate.buildUrl(address);
    }

    public String appleUrl(String address) {
        return appleDelegate.buildUrl(address);
    }
}
