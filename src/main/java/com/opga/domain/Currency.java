package com.opga.domain;

public enum Currency implements PersistableEnum {
    EGP("EGP"), EUR("EUR"), USD("USD");

    private final String dbValue;

    Currency(String dbValue) {
        this.dbValue = dbValue;
    }

    @Override
    public String dbValue() {
        return dbValue;
    }
}
