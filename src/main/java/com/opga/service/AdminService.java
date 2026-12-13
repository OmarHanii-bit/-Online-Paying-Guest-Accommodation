package com.opga.service;

import com.opga.domain.Listing;
import com.opga.domain.ListingPhoto;
import com.opga.domain.ListingStatus;
import com.opga.domain.User;
import com.opga.domain.UserStatus;
import com.opga.repository.InterestRepository;
import com.opga.repository.ListingRepository;
import com.opga.repository.SavedSearchRepository;
import com.opga.repository.UserRepository;
import com.opga.service.exception.BusinessException;
import com.opga.service.exception.NotFoundException;
import org.springframework.data.domain.Sort;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.ArrayList;
import java.util.List;

@Service
@Transactional
public class AdminService {

    private final UserRepository userRepository;
    private final ListingRepository listingRepository;
    private final InterestRepository interestRepository;
    private final SavedSearchRepository savedSearchRepository;
    private final StorageService storageService;

    public AdminService(UserRepository userRepository,
                        ListingRepository listingRepository,
                        InterestRepository interestRepository,
                        SavedSearchRepository savedSearchRepository,
                        StorageService storageService) {
        this.userRepository = userRepository;
        this.listingRepository = listingRepository;
        this.interestRepository = interestRepository;
        this.savedSearchRepository = savedSearchRepository;
        this.storageService = storageService;
    }

    public record DashboardCounts(long users, long listings, long interests) {
    }

    @Transactional(readOnly = true)
    public DashboardCounts counts() {
        return new DashboardCounts(
                userRepository.count(),
                listingRepository.countByStatusNot(ListingStatus.REMOVED),
                interestRepository.count());
    }

    @Transactional(readOnly = true)
    public List<User> users() {
        return userRepository.findAll(Sort.by(Sort.Direction.DESC, "createdAt"));
    }

    public void moderateUser(Long actorId, Long targetId, String operation) {
        if (actorId.equals(targetId)) {
            throw new BusinessException("You cannot change your own administrator account here.");
        }
        User user = userRepository.findById(targetId)
                .orElseThrow(() -> new NotFoundException("Account not found."));
        switch (operation == null ? "" : operation) {
            case "block" -> {
                user.setStatus(UserStatus.BLOCKED);
                userRepository.save(user);
            }
            case "unblock" -> {
                user.setStatus(UserStatus.ACTIVE);
                userRepository.save(user);
            }
            case "delete" -> deleteUser(user);
            default -> throw new BusinessException("Invalid user operation.");
        }
    }

    private void deleteUser(User user) {
        // Collect file names before the cascade removes the rows that carry them.
        List<String> files = new ArrayList<>();
        for (Listing listing : listingRepository.findAllByOwnerIdOrderByCreatedAtDesc(user.getId())) {
            files.addAll(listing.getPhotos().stream().map(ListingPhoto::getFileName).toList());
        }
        savedSearchRepository.deleteByUserId(user.getId());
        userRepository.delete(user);
        userRepository.flush();
        storageService.deleteAll(files);
    }
}
