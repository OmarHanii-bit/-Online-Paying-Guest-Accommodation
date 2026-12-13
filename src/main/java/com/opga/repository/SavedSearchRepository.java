package com.opga.repository;

import com.opga.domain.SavedSearch;
import org.springframework.data.jpa.repository.JpaRepository;

import java.util.List;
import java.util.Optional;

public interface SavedSearchRepository extends JpaRepository<SavedSearch, Long> {

    List<SavedSearch> findByUserIdOrderByLabelAsc(Long userId);

    Optional<SavedSearch> findByIdAndUserId(Long id, Long userId);

    Optional<SavedSearch> findByUserIdAndLabel(Long userId, String label);

    boolean existsByUserIdAndLabel(Long userId, String label);

    void deleteByIdAndUserId(Long id, Long userId);

    void deleteByUserId(Long userId);
}
