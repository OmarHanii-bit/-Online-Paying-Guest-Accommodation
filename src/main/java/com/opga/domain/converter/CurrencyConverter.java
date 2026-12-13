package com.opga.domain.converter;

import com.opga.domain.Currency;
import jakarta.persistence.Converter;

@Converter(autoApply = true)
public class CurrencyConverter extends AbstractEnumConverter<Currency> {
    public CurrencyConverter() {
        super(Currency.class);
    }
}
