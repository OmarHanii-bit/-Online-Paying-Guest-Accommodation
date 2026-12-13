package com.opga.domain;

import java.util.Arrays;
import java.util.List;

public enum LanguageCode implements PersistableEnum {
    EN("en", "English", "English", false),
    AR("ar", "العربية", "Arabic", true),
    FR("fr", "Français", "French", false),
    IT("it", "Italiano", "Italian", false),
    DE("de", "Deutsch", "German", false),
    ES("es", "Español", "Spanish", false);

    private final String dbValue;
    private final String endonym;
    private final String englishName;
    private final boolean rtl;

    LanguageCode(String dbValue, String endonym, String englishName, boolean rtl) {
        this.dbValue = dbValue;
        this.endonym = endonym;
        this.englishName = englishName;
        this.rtl = rtl;
    }

    @Override
    public String dbValue() {
        return dbValue;
    }

    public String endonym() {
        return endonym;
    }

    public String englishName() {
        return englishName;
    }

    public boolean rtl() {
        return rtl;
    }

    public static List<LanguageCode> supported() {
        return Arrays.asList(values());
    }
}
