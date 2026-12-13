package com.opga.config;

import java.util.List;

/**
 * Thread-safe Initialization-on-Demand Holder Singleton centralising immutable application
 * validation limits and allowed domain enumerations.
 */
public final class AppConfig {

    public static final int PAGE_SIZE = 9;
    public static final int MAX_PHOTOS_PER_LISTING = 5;
    public static final long MAX_PHOTO_BYTES = 5L * 1024 * 1024;
    public static final int MIN_PASSWORD_LENGTH = 8;
    public static final int MAX_SAVED_SEARCH_LABEL_LENGTH = 80;

    private static final List<String> ROOM_TYPES = List.of("private", "shared", "studio");
    private static final List<String> CURRENCIES = List.of("EGP", "EUR", "USD");
    private static final List<String> SORTS = List.of("newest", "price-asc", "price-desc", "area");

    private AppConfig() {
    }

    private static final class Holder {
        private static final AppConfig INSTANCE = new AppConfig();
    }

    public static AppConfig getInstance() {
        return Holder.INSTANCE;
    }

    public int pageSize() {
        return PAGE_SIZE;
    }

    public int maxPhotosPerListing() {
        return MAX_PHOTOS_PER_LISTING;
    }

    public long maxPhotoBytes() {
        return MAX_PHOTO_BYTES;
    }

    public List<String> supportedRoomTypes() {
        return ROOM_TYPES;
    }

    public List<String> supportedCurrencies() {
        return CURRENCIES;
    }

    public List<String> supportedSorts() {
        return SORTS;
    }
}
