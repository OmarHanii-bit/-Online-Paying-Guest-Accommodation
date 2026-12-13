package com.opga.repository;

import com.opga.domain.Listing;
import com.opga.domain.ListingStatus;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.Pageable;
import org.springframework.data.jpa.repository.EntityGraph;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.JpaSpecificationExecutor;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

import java.util.List;
import java.util.Optional;

public interface ListingRepository extends JpaRepository<Listing, Long>, JpaSpecificationExecutor<Listing> {

    @Query("select distinct l from Listing l join fetch l.owner left join fetch l.photos where l.id = :id")
    Optional<Listing> findDetailedById(@Param("id") Long id);

    @Override
    @EntityGraph(attributePaths = {"owner"})
    Page<Listing> findAll(org.springframework.data.jpa.domain.Specification<Listing> spec,
                          Pageable pageable);

    @EntityGraph(attributePaths = {"photos"})
    List<Listing> findAllByOwnerIdOrderByCreatedAtDesc(Long ownerId);

    @org.springframework.data.jpa.repository.Lock(jakarta.persistence.LockModeType.PESSIMISTIC_WRITE)
    @Query("select l from Listing l where l.id = :id")
    Optional<Listing> findByIdForUpdate(@Param("id") Long id);

    @EntityGraph(attributePaths = {"owner", "photos"})
    List<Listing> findAllByOrderByCreatedAtDesc();

    Optional<Listing> findByIdAndOwnerId(Long id, Long ownerId);

    boolean existsByIdAndOwnerId(Long id, Long ownerId);

    long countByStatusNot(ListingStatus status);

    long countByStatus(ListingStatus status);

    long countByOwnerId(Long ownerId);

    long countByOwnerIdAndStatus(Long ownerId, ListingStatus status);
}
