package com.opga.domain;

public enum UserStatus implements PersistableEnum {
    ACTIVE("active"), BLOCKED("blocked");

    private final String dbValue;

    UserStatus(String dbValue) {
        this.dbValue = dbValue;
    }

    @Override
    public String dbValue() {
        return dbValue;
    }
}
