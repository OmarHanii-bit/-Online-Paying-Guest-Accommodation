package com.opga.repository;

import com.opga.domain.ListingRating;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

import java.util.Collection;
import java.util.List;
import java.util.Optional;

public interface ListingRatingRepository extends JpaRepository<ListingRating, Long> {

    Optional<ListingRating> findByListingIdAndUserId(Long listingId, Long userId);

    List<ListingRating> findByListingIdIn(Collection<Long> listingIds);

    @Query("""
            select
              avg(case when r.demo = false then r.listingScore end) as communityListingAverage,
              avg(case when r.demo = false then r.ownerScore end) as communityOwnerAverage,
              sum(case when r.demo = false then 1 else 0 end) as communityCount,
              avg(case when r.demo = true then r.listingScore end) as demoListingAverage,
              avg(case when r.demo = true then r.ownerScore end) as demoOwnerAverage,
              sum(case when r.demo = true then 1 else 0 end) as demoCount
            from ListingRating r
            where r.listing.id = :listingId
            """)
    RatingAggregate aggregateForListing(@Param("listingId") Long listingId);

    interface RatingAggregate {
        Double getCommunityListingAverage();

        Double getCommunityOwnerAverage();

        Long getCommunityCount();

        Double getDemoListingAverage();

        Double getDemoOwnerAverage();

        Long getDemoCount();
    }
}
