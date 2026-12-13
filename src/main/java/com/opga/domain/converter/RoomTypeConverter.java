package com.opga.domain.converter;

import com.opga.domain.RoomType;
import jakarta.persistence.Converter;

@Converter(autoApply = true)
public class RoomTypeConverter extends AbstractEnumConverter<RoomType> {
    public RoomTypeConverter() {
        super(RoomType.class);
    }
}
