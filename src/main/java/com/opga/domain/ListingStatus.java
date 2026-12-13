package com.opga.domain;

public enum ListingStatus implements PersistableEnum {
    AVAILABLE("available"), RESERVED("reserved"), RENTED("rented"), REMOVED("removed");

    private final String dbValue;

    ListingStatus(String dbValue) {
        this.dbValue = dbValue;
    }

    @Override
    public String dbValue() {
        return dbValue;
    }
}
