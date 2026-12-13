package com.opga.repository;

import com.opga.domain.Interest;
import com.opga.domain.UserStatus;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

import java.util.List;

public interface InterestRepository extends JpaRepository<Interest, Long> {

    boolean existsByListingIdAndUserId(Long listingId, Long userId);

    long countByListingId(Long listingId);

    @Query("""
            select i from Interest i
            join fetch i.user u
            where i.listing.id = :listingId and u.status = :status
            order by i.createdAt desc
            """)
    List<Interest> findInterestsForListingByUserStatus(@Param("listingId") Long listingId,
                                                       @Param("status") UserStatus status);

    @Query("select count(i) from Interest i where i.listing.owner.id = :ownerId")
    long countForOwner(@Param("ownerId") Long ownerId);

    @Query("""
            select i.listing.id, count(i)
            from Interest i
            where i.listing.owner.id = :ownerId
            group by i.listing.id
            """)
    List<Object[]> countsByOwner(@Param("ownerId") Long ownerId);

    @Query("""
            select i.listing.id, count(i)
            from Interest i
            where i.listing.id in :listingIds
            group by i.listing.id
            """)
    List<Object[]> countsByListingIds(@Param("listingIds") java.util.Collection<Long> listingIds);
}
