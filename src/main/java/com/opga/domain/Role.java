package com.opga.domain;

public enum Role implements PersistableEnum {
    USER("user"), ADMIN("admin");

    private final String dbValue;

    Role(String dbValue) {
        this.dbValue = dbValue;
    }

    @Override
    public String dbValue() {
        return dbValue;
    }
}
