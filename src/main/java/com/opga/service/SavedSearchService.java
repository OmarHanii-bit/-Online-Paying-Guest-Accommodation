package com.opga.service;

import com.opga.domain.SavedSearch;
import com.opga.repository.SavedSearchRepository;
import com.opga.service.exception.BusinessException;
import com.opga.web.form.SavedSearchForm;
import com.opga.web.form.SearchForm;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.List;
import java.util.Optional;

@Service
@Transactional
public class SavedSearchService {

    private final SavedSearchRepository repository;

    public SavedSearchService(SavedSearchRepository repository) {
        this.repository = repository;
    }

    /** FR-15: re-saving an existing label updates that row instead of adding a clone. */
    public SavedSearch save(Long userId, SavedSearchForm form) {
        String label = form.getLabel() == null ? "" : form.getLabel().trim();
        if (label.isEmpty() || label.length() > 80) {
            throw new BusinessException("Name the search with at most 80 characters.");
        }
        SearchForm search = form.toSearchForm();
        List<String> errors = search.normalise();
        if (!errors.isEmpty()) {
            throw new BusinessException(errors.get(0));
        }
        SavedSearch saved = repository.findByUserIdAndLabel(userId, label)
                .orElseGet(() -> {
                    SavedSearch created = new SavedSearch();
                    created.setUserId(userId);
                    created.setLabel(label);
                    return created;
                });
        saved.setArea(search.getArea());
        saved.setRoomType(search.getRoomType());
        saved.setCurrency(search.getCurrency());
        saved.setMinPrice(search.minPriceValue());
        saved.setMaxPrice(search.maxPriceValue());
        return repository.save(saved);
    }

    @Transactional(readOnly = true)
    public List<SavedSearch> list(Long userId) {
        return repository.findByUserIdOrderByLabelAsc(userId);
    }

    @Transactional(readOnly = true)
    public Optional<SavedSearch> find(Long id, Long userId) {
        return repository.findByIdAndUserId(id, userId);
    }

    public boolean remove(Long id, Long userId) {
        Optional<SavedSearch> owned = repository.findByIdAndUserId(id, userId);
        if (owned.isEmpty()) {
            return false;
        }
        repository.delete(owned.get());
        return true;
    }
}
