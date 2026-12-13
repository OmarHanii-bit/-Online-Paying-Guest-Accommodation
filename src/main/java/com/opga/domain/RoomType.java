package com.opga.domain;

public enum RoomType implements PersistableEnum {
    PRIVATE("private"), SHARED("shared"), STUDIO("studio");

    private final String dbValue;

    RoomType(String dbValue) {
        this.dbValue = dbValue;
    }

    @Override
    public String dbValue() {
        return dbValue;
    }
}
