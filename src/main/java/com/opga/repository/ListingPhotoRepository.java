package com.opga.repository;

import com.opga.domain.ListingPhoto;
import org.springframework.data.jpa.repository.JpaRepository;

import java.util.Collection;
import java.util.List;

public interface ListingPhotoRepository extends JpaRepository<ListingPhoto, Long> {

    List<ListingPhoto> findByListingIdInOrderByIdAsc(Collection<Long> listingIds);

    List<ListingPhoto> findByListingIdOrderByIdAsc(Long listingId);
}
