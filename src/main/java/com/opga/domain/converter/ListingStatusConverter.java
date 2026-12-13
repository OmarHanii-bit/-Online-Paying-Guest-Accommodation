package com.opga.domain.converter;

import com.opga.domain.ListingStatus;
import jakarta.persistence.Converter;

@Converter(autoApply = true)
public class ListingStatusConverter extends AbstractEnumConverter<ListingStatus> {
    public ListingStatusConverter() {
        super(ListingStatus.class);
    }
}
