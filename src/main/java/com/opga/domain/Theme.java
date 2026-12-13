package com.opga.domain;

public enum Theme implements PersistableEnum {
    LIGHT("light"), DARK("dark");

    private final String dbValue;

    Theme(String dbValue) {
        this.dbValue = dbValue;
    }

    @Override
    public String dbValue() {
        return dbValue;
    }
}
