package com.opga.domain.converter;

import com.opga.domain.PersistableEnum;
import jakarta.persistence.AttributeConverter;

import java.util.Arrays;

/** Base class for the lower-case database enum representations used by the existing schema. */
public abstract class AbstractEnumConverter<E extends Enum<E> & PersistableEnum>
        implements AttributeConverter<E, String> {

    private final Class<E> type;

    protected AbstractEnumConverter(Class<E> type) {
        this.type = type;
    }

    @Override
    public String convertToDatabaseColumn(E attribute) {
        return attribute == null ? null : attribute.dbValue();
    }

    @Override
    public E convertToEntityAttribute(String dbData) {
        if (dbData == null) {
            return null;
        }
        return Arrays.stream(type.getEnumConstants())
                .filter(value -> value.dbValue().equalsIgnoreCase(dbData))
                .findFirst()
                .orElseThrow(() -> new IllegalArgumentException(
                        "Unknown " + type.getSimpleName() + " value: " + dbData));
    }
}
