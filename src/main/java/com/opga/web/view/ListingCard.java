package com.opga.web.view;

import com.opga.domain.Currency;
import com.opga.domain.Listing;
import com.opga.domain.ListingStatus;
import com.opga.domain.RoomType;

import java.math.BigDecimal;

public record ListingCard(
        Long id,
        String title,
        String area,
        String address,
        RoomType roomType,
        BigDecimal price,
        Currency currency,
        ListingStatus status,
        String photo,
        String description,
        String ownerName,
        RatingSummary ratings) {

    public static ListingCard of(Listing listing, String photo, RatingSummary ratings) {
        return new ListingCard(
                listing.getId(),
                listing.getTitle(),
                listing.getArea(),
                listing.getAddress(),
                listing.getRoomType(),
                listing.getPrice(),
                listing.getCurrency(),
                listing.getStatus(),
                photo,
                listing.getDescription(),
                listing.getOwner().getName(),
                ratings);
    }
}
