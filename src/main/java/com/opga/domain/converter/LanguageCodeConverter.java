package com.opga.domain.converter;

import com.opga.domain.LanguageCode;
import jakarta.persistence.Converter;

@Converter(autoApply = true)
public class LanguageCodeConverter extends AbstractEnumConverter<LanguageCode> {
    public LanguageCodeConverter() {
        super(LanguageCode.class);
    }
}
