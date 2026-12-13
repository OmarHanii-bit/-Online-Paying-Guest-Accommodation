package com.opga.repository.specification;

import com.opga.domain.Currency;
import com.opga.domain.Listing;
import com.opga.domain.ListingStatus;
import com.opga.domain.RoomType;
import com.opga.domain.UserStatus;
import com.opga.web.form.SearchForm;
import jakarta.persistence.criteria.Join;
import jakarta.persistence.criteria.Predicate;
import org.springframework.data.jpa.domain.Specification;

import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

/** Strategy objects for the dynamic listing query; each filter is an independent predicate. */
public final class ListingSpecifications {

    private ListingSpecifications() {
    }

    public static Specification<Listing> publicSearch(SearchForm filters) {
        return (root, query, criteriaBuilder) -> {
            List<Predicate> predicates = new ArrayList<>();
            Join<Listing, ?> owner = root.join("owner");
            predicates.add(criteriaBuilder.equal(root.get("status"), ListingStatus.AVAILABLE));
            predicates.add(criteriaBuilder.equal(owner.get("status"), UserStatus.ACTIVE));

            if (!filters.getArea().isBlank()) {
                predicates.add(criteriaBuilder.like(
                        criteriaBuilder.lower(root.get("area")),
                        "%" + filters.getArea().toLowerCase(Locale.ROOT) + "%"));
            }
            RoomType roomType = filters.roomTypeValue();
            if (roomType != null) {
                predicates.add(criteriaBuilder.equal(root.get("roomType"), roomType));
            }
            Currency currency = filters.currencyValue();
            if (currency != null) {
                predicates.add(criteriaBuilder.equal(root.get("currency"), currency));
                if (filters.minPriceValue() != null) {
                    predicates.add(criteriaBuilder.greaterThanOrEqualTo(
                            root.get("price"), filters.minPriceValue()));
                }
                if (filters.maxPriceValue() != null) {
                    predicates.add(criteriaBuilder.lessThanOrEqualTo(
                            root.get("price"), filters.maxPriceValue()));
                }
            }
            return criteriaBuilder.and(predicates.toArray(new Predicate[0]));
        };
    }
}
