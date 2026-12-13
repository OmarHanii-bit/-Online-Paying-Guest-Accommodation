package com.opga.service;

import com.opga.config.AppConfig;
import com.opga.domain.*;
import com.opga.domain.Currency;
import com.opga.repository.*;
import com.opga.repository.specification.ListingSpecifications;
import com.opga.service.exception.BusinessException;
import com.opga.service.exception.ForbiddenException;
import com.opga.service.exception.NotFoundException;
import com.opga.service.map.MapLinkService;
import com.opga.service.observer.ListingEvent;
import com.opga.service.observer.ListingSubject;
import com.opga.web.form.ListingForm;
import com.opga.web.form.SearchForm;
import com.opga.web.view.*;
import org.springframework.dao.DataIntegrityViolationException;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.PageRequest;
import org.springframework.data.domain.Pageable;
import org.springframework.data.domain.Sort;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.*;
import java.util.stream.Collectors;

@Service
@Transactional
public class ListingService {

    public static final int PAGE_SIZE = AppConfig.getInstance().pageSize();

    private final ListingRepository listingRepository;
    private final ListingPhotoRepository photoRepository;
    private final ListingRatingRepository ratingRepository;
    private final InterestRepository interestRepository;
    private final UserRepository userRepository;
    private final StorageService storageService;
    private final ListingSubject listingSubject;
    private final MapLinkService mapLinkService;

    public ListingService(ListingRepository listingRepository,
                          ListingPhotoRepository photoRepository,
                          ListingRatingRepository ratingRepository,
                          InterestRepository interestRepository,
                          UserRepository userRepository,
                          StorageService storageService,
                          ListingSubject listingSubject,
                          MapLinkService mapLinkService) {
        this.listingRepository = listingRepository;
        this.photoRepository = photoRepository;
        this.ratingRepository = ratingRepository;
        this.interestRepository = interestRepository;
        this.userRepository = userRepository;
        this.storageService = storageService;
        this.listingSubject = listingSubject;
        this.mapLinkService = mapLinkService;
    }

    // ------------------------------------------------------------------ search

    @Transactional(readOnly = true)
    public Page<ListingCard> search(SearchForm filters) {
        Pageable pageable = PageRequest.of(filters.getPage(), PAGE_SIZE, sortOf(filters.getSort()));
        Page<Listing> page = listingRepository.findAll(ListingSpecifications.publicSearch(filters), pageable);
        Map<Long, String> photos = firstPhotos(page.getContent());
        Map<Long, RatingSummary> ratings = summaries(page.getContent());
        return page.map(listing -> ListingCard.of(listing, photos.get(listing.getId()),
                ratings.getOrDefault(listing.getId(), RatingSummary.empty())));
    }

    private Sort sortOf(String sort) {
        return switch (sort == null ? "newest" : sort) {
            case "price-asc" -> Sort.by(Sort.Direction.ASC, "price").and(Sort.by(Sort.Direction.DESC, "createdAt"));
            case "price-desc" -> Sort.by(Sort.Direction.DESC, "price").and(Sort.by(Sort.Direction.DESC, "createdAt"));
            case "area" -> Sort.by(Sort.Direction.ASC, "area").and(Sort.by(Sort.Direction.DESC, "createdAt"));
            default -> Sort.by(Sort.Direction.DESC, "createdAt");
        };
    }

    private Map<Long, String> firstPhotos(List<Listing> listings) {
        if (listings.isEmpty()) {
            return Map.of();
        }
        List<Long> ids = listings.stream().map(Listing::getId).toList();
        Map<Long, String> result = new HashMap<>();
        for (ListingPhoto photo : photoRepository.findByListingIdInOrderByIdAsc(ids)) {
            result.putIfAbsent(photo.getListing().getId(), photo.getFileName());
        }
        return result;
    }

    private Map<Long, RatingSummary> summaries(List<Listing> listings) {
        if (listings.isEmpty()) {
            return Map.of();
        }
        List<Long> ids = listings.stream().map(Listing::getId).toList();
        Map<Long, List<ListingRating>> grouped = ratingRepository.findByListingIdIn(ids).stream()
                .collect(Collectors.groupingBy(rating -> rating.getListing().getId()));
        Map<Long, RatingSummary> result = new HashMap<>();
        grouped.forEach((id, ratings) -> result.put(id, RatingSummary.from(ratings)));
        return result;
    }

    // ------------------------------------------------------------------ detail

    @Transactional(readOnly = true)
    public ListingDetailView detail(Long id, Long viewerId, boolean admin) {
        Listing listing = listingRepository.findDetailedById(id)
                .filter(Listing::isVisible)
                .orElseThrow(() -> new NotFoundException("Accommodation not found."));
        RatingSummary ratings = RatingSummary.from(ratingRepository.findByListingIdIn(List.of(id)));
        boolean owner = viewerId != null && listing.getOwner().getId().equals(viewerId);
        boolean interested = viewerId != null && interestRepository.existsByListingIdAndUserId(id, viewerId);
        boolean canSeeContact = viewerId != null && (owner || admin || interested);
        Integer listingScore = null;
        Integer ownerScore = null;
        if (viewerId != null && !owner) {
            Optional<ListingRating> own = ratingRepository.findByListingIdAndUserId(id, viewerId);
            if (own.isPresent()) {
                listingScore = own.get().getListingScore();
                ownerScore = own.get().getOwnerScore();
            }
        }
        return new ListingDetailView(listing, ratings, canSeeContact, interested, owner,
                listingScore, ownerScore,
                mapLinkService.googleUrl(listing.getAddress()),
                mapLinkService.appleUrl(listing.getAddress()));
    }

    @Transactional(readOnly = true)
    public Listing findVisible(Long id) {
        return listingRepository.findDetailedById(id)
                .filter(Listing::isVisible)
                .orElseThrow(() -> new NotFoundException("Accommodation not found."));
    }

    // ------------------------------------------------------------------ owner

    @Transactional(readOnly = true)
    public List<OwnerListingRow> ownerRows(Long ownerId) {
        List<Listing> listings = listingRepository.findAllByOwnerIdOrderByCreatedAtDesc(ownerId);
        Map<Long, Long> counts = new HashMap<>();
        for (Object[] row : interestRepository.countsByOwner(ownerId)) {
            counts.put(((Number) row[0]).longValue(), ((Number) row[1]).longValue());
        }
        return listings.stream()
                .map(listing -> new OwnerListingRow(listing, counts.getOrDefault(listing.getId(), 0L)))
                .toList();
    }

    public Listing create(Long ownerId, ListingForm form) {
        User owner = userRepository.findById(ownerId)
                .orElseThrow(() -> new NotFoundException("Account not found."));
        Listing listing = new Listing();
        listing.setOwner(owner);
        apply(listing, form);
        listing.setStatus(ListingStatus.AVAILABLE);
        listingRepository.saveAndFlush(listing);

        List<String> stored = List.of();
        try {
            stored = storageService.storeAll(form.getPhotos(), 0);
            for (String fileName : stored) {
                ListingPhoto photo = new ListingPhoto();
                photo.setFileName(fileName);
                listing.addPhoto(photo);
            }
            Listing saved = listingRepository.saveAndFlush(listing);
            listingSubject.notifyObservers(new ListingEvent(
                    saved.getId(), ownerId, ownerId, ListingEvent.EventType.CREATED));
            return saved;
        } catch (RuntimeException exception) {
            storageService.deleteAll(stored);
            throw exception;
        }
    }

    public Listing update(Long listingId, Long ownerId, ListingForm form) {
        Listing listing = listingRepository.findDetailedById(listingId)
                .filter(item -> item.getOwner().getId().equals(ownerId))
                .orElseThrow(() -> new NotFoundException("Accommodation not found."));
        apply(listing, form);
        List<String> stored = List.of();
        try {
            stored = storageService.storeAll(form.getPhotos(), listing.getPhotos().size());
            for (String fileName : stored) {
                ListingPhoto photo = new ListingPhoto();
                photo.setFileName(fileName);
                listing.addPhoto(photo);
            }
            Listing saved = listingRepository.saveAndFlush(listing);
            listingSubject.notifyObservers(new ListingEvent(
                    saved.getId(), ownerId, ownerId, ListingEvent.EventType.UPDATED));
            return saved;
        } catch (RuntimeException exception) {
            storageService.deleteAll(stored);
            throw exception;
        }
    }

    public void changeStatus(Long listingId, Long ownerId, String requested) {
        ListingStatus status;
        try {
            status = ListingStatus.valueOf(requested == null ? "" : requested.toUpperCase(Locale.ROOT));
        } catch (IllegalArgumentException exception) {
            throw new BusinessException("Select a valid listing status.");
        }
        if (status == ListingStatus.REMOVED) {
            throw new BusinessException("Select a valid listing status.");
        }
        Listing listing = listingRepository.findByIdAndOwnerId(listingId, ownerId)
                .orElseThrow(() -> new NotFoundException("Accommodation not found."));
        listing.setStatus(status);
        listingRepository.save(listing);
        listingSubject.notifyObservers(new ListingEvent(
                listing.getId(), ownerId, ownerId, ListingEvent.EventType.STATUS_CHANGED));
    }

    public void deleteOwned(Long listingId, Long ownerId) {
        Listing listing = listingRepository.findDetailedById(listingId)
                .filter(item -> item.getOwner().getId().equals(ownerId))
                .orElseThrow(() -> new NotFoundException("Accommodation not found."));
        deleteListing(listing, ownerId);
    }

    public void deleteByAdministrator(Long listingId) {
        Listing listing = listingRepository.findDetailedById(listingId)
                .orElseThrow(() -> new NotFoundException("Accommodation not found."));
        deleteListing(listing, listing.getOwner().getId());
    }

    private void deleteListing(Listing listing, Long actorId) {
        long listingId = listing.getId();
        long ownerId = listing.getOwner().getId();
        List<String> files = listing.getPhotos().stream().map(ListingPhoto::getFileName).toList();
        listingRepository.delete(listing);
        listingRepository.flush();
        storageService.deleteAll(files);
        listingSubject.notifyObservers(new ListingEvent(
                listingId, actorId, ownerId, ListingEvent.EventType.DELETED));
    }

    private void apply(Listing listing, ListingForm form) {
        Currency currency;
        RoomType roomType;
        try {
            currency = Currency.valueOf(form.getCurrency().toUpperCase(Locale.ROOT));
        } catch (IllegalArgumentException exception) {
            throw new BusinessException("Select a valid currency.");
        }
        try {
            roomType = RoomType.valueOf(form.getRoomType().toUpperCase(Locale.ROOT));
        } catch (IllegalArgumentException exception) {
            throw new BusinessException("Select a valid room type.");
        }
        listing.setTitle(form.getTitle().trim());
        listing.setDescription(form.getDescription().trim());
        listing.setPrice(form.getPrice());
        listing.setCurrency(currency);
        listing.setArea(form.getArea().trim());
        listing.setAddress(form.getAddress().trim());
        listing.setRoomType(roomType);
    }

    // ------------------------------------------------------------------ interest

    public void addInterest(Long listingId, Long userId) {
        Listing listing = listingRepository.findByIdForUpdate(listingId)
                .orElseThrow(() -> new NotFoundException("Accommodation not found."));
        if (listing.getStatus() != ListingStatus.AVAILABLE || !listing.getOwner().isActive()) {
            throw new BusinessException("This accommodation is not available.");
        }
        if (listing.getOwner().getId().equals(userId)) {
            throw new ForbiddenException("You cannot express interest in your own listing.");
        }
        if (interestRepository.existsByListingIdAndUserId(listingId, userId)) {
            return;
        }
        User user = userRepository.findById(userId)
                .orElseThrow(() -> new NotFoundException("Account not found."));
        Interest interest = new Interest();
        interest.setListing(listing);
        interest.setUser(user);
        try {
            interestRepository.saveAndFlush(interest);
            listingSubject.notifyObservers(new ListingEvent(
                    listingId, userId, listing.getOwner().getId(), ListingEvent.EventType.INTEREST_ADDED));
        } catch (DataIntegrityViolationException ignored) {
            // A double submit is absorbed by UNIQUE(listing_id, user_id); one row is enough.
        }
    }

    @Transactional(readOnly = true)
    public List<InterestView> interestsForOwner(Long listingId, Long ownerId) {
        if (!listingRepository.existsByIdAndOwnerId(listingId, ownerId)) {
            throw new ForbiddenException("That accommodation is not yours.");
        }
        return interestRepository.findInterestsForListingByUserStatus(listingId, UserStatus.ACTIVE)
                .stream()
                .map(interest -> new InterestView(
                        interest.getId(),
                        interest.getUser().getName(),
                        interest.getUser().getEmail(),
                        interest.getUser().getPhone(),
                        interest.getCreatedAt()))
                .toList();
    }

    @Transactional(readOnly = true)
    public long countInterestsForOwner(Long ownerId) {
        return interestRepository.countForOwner(ownerId);
    }

    // ------------------------------------------------------------------ rating

    public void rate(Long listingId, Long userId, int listingScore, int ownerScore) {
        if (listingScore < 1 || listingScore > 5 || ownerScore < 1 || ownerScore > 5) {
            throw new BusinessException("Choose a rating from 1 to 5 stars for both the listing and owner.");
        }
        Listing listing = listingRepository.findDetailedById(listingId)
                .filter(Listing::isVisible)
                .orElseThrow(() -> new NotFoundException("Accommodation not found."));
        if (listing.getOwner().getId().equals(userId)) {
            throw new ForbiddenException("You cannot rate your own listing.");
        }
        ListingRating rating = ratingRepository.findByListingIdAndUserId(listingId, userId)
                .orElseGet(() -> {
                    ListingRating created = new ListingRating();
                    created.setListing(listing);
                    created.setUser(userRepository.getReferenceById(userId));
                    created.setDemo(false);
                    return created;
                });
        rating.setListingScore(listingScore);
        rating.setOwnerScore(ownerScore);
        ratingRepository.saveAndFlush(rating);
        listingSubject.notifyObservers(new ListingEvent(
                listingId, userId, listing.getOwner().getId(), ListingEvent.EventType.RATED));
    }

    // ------------------------------------------------------------------ admin

    @Transactional(readOnly = true)
    public List<Listing> allForAdmin() {
        return listingRepository.findAllByOrderByCreatedAtDesc();
    }

    @Transactional(readOnly = true)
    public Map<Long, RatingSummary> ratingSummaries(Collection<Listing> listings) {
        return summaries(new ArrayList<>(listings));
    }

    @Transactional(readOnly = true)
    public Map<Long, Long> interestCounts(Collection<Listing> listings) {
        if (listings == null || listings.isEmpty()) {
            return Map.of();
        }
        List<Long> ids = listings.stream().map(Listing::getId).toList();
        Map<Long, Long> result = new HashMap<>();
        for (Object[] row : interestRepository.countsByListingIds(ids)) {
            result.put(((Number) row[0]).longValue(), ((Number) row[1]).longValue());
        }
        for (Long id : ids) {
            result.putIfAbsent(id, 0L);
        }
        return result;
    }

    @Transactional(readOnly = true)
    public List<ListingCard> latestCards(int limit) {
        SearchForm filters = new SearchForm();
        Pageable pageable = PageRequest.of(0, limit, Sort.by(Sort.Direction.DESC, "createdAt"));
        List<Listing> listings = listingRepository.findAll(ListingSpecifications.publicSearch(filters), pageable)
                .getContent();
        Map<Long, String> photos = firstPhotos(listings);
        Map<Long, RatingSummary> ratings = summaries(listings);
        return listings.stream()
                .map(listing -> ListingCard.of(listing, photos.get(listing.getId()),
                        ratings.getOrDefault(listing.getId(), RatingSummary.empty())))
                .toList();
    }

    @Transactional(readOnly = true)
    public long totalListings(Long ownerId) {
        return listingRepository.countByOwnerId(ownerId);
    }

    @Transactional(readOnly = true)
    public long activeListings() {
        return listingRepository.countByStatus(ListingStatus.AVAILABLE);
    }

    @Transactional(readOnly = true)
    public long availableForOwner(Long ownerId) {
        return listingRepository.countByOwnerIdAndStatus(ownerId, ListingStatus.AVAILABLE);
    }
}
