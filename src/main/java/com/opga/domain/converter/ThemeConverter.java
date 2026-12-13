package com.opga.domain.converter;

import com.opga.domain.Theme;
import jakarta.persistence.Converter;

@Converter(autoApply = true)
public class ThemeConverter extends AbstractEnumConverter<Theme> {
    public ThemeConverter() {
        super(Theme.class);
    }
}
