package com.opga.service;

import com.opga.domain.Currency;
import com.opga.domain.Listing;
import com.opga.domain.ListingStatus;
import com.opga.domain.Role;
import com.opga.domain.RoomType;
import com.opga.domain.User;
import com.opga.domain.UserStatus;
import com.opga.repository.InterestRepository;
import com.opga.repository.ListingRatingRepository;
import com.opga.repository.ListingRepository;
import com.opga.repository.SavedSearchRepository;
import com.opga.repository.UserRepository;
import com.opga.service.exception.BusinessException;
import com.opga.web.form.SavedSearchForm;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.test.context.ActiveProfiles;
import org.springframework.transaction.annotation.Transactional;

import java.math.BigDecimal;

import static org.assertj.core.api.Assertions.assertThat;
import static org.assertj.core.api.Assertions.assertThatThrownBy;

@SpringBootTest
@ActiveProfiles("test")
@Transactional
class SavedSearchAndAdminServiceTest {

    @Autowired
    private SavedSearchService savedSearchService;
    @Autowired
    private AdminService adminService;
    @Autowired
    private SavedSearchRepository savedSearchRepository;
    @Autowired
    private UserRepository userRepository;
    @Autowired
    private ListingRepository listingRepository;
    @Autowired
    private InterestRepository interestRepository;
    @Autowired
    private ListingRatingRepository ratingRepository;

    private User owner;
    private User seeker;
    private User admin;

    @BeforeEach
    void setUp() {
        owner = user("Owner", "owner@test.local", UserStatus.ACTIVE, Role.USER);
        seeker = user("Seeker", "seeker@test.local", UserStatus.ACTIVE, Role.USER);
        admin = user("Admin", "admin@test.local", UserStatus.ACTIVE, Role.ADMIN);
    }

    @Test
    void savedSearchCreatesAndThenUpdatesTheSameLabel() {
        SavedSearchForm first = search("Maadi private", "Maadi", "private", "EGP", "1000", "9000");
        var saved = savedSearchService.save(seeker.getId(), first);

        assertThat(savedSearchRepository.findByUserIdOrderByLabelAsc(seeker.getId())).hasSize(1);
        assertThat(saved.getMinPrice()).isEqualByComparingTo("1000.00");
        assertThat(saved.getMaxPrice()).isEqualByComparingTo("9000.00");

        SavedSearchForm second = search("Maadi private", "Zamalek", "studio", "EUR", "200", "800");
        savedSearchService.save(seeker.getId(), second);

        assertThat(savedSearchRepository.findByUserIdOrderByLabelAsc(seeker.getId())).hasSize(1);
        var updated = savedSearchRepository.findByUserIdAndLabel(seeker.getId(), "Maadi private").orElseThrow();
        assertThat(updated.getArea()).isEqualTo("Zamalek");
        assertThat(updated.getRoomType()).isEqualTo("studio");
        assertThat(updated.getCurrency()).isEqualTo("EUR");
    }

    @Test
    void savedSearchRejectsBlankLabelAndInvalidFilters() {
        assertThatThrownBy(() -> savedSearchService.save(seeker.getId(), search(" ", "Maadi", "", "", "", "")))
                .isInstanceOf(BusinessException.class)
                .hasMessageContaining("80 characters");

        assertThatThrownBy(() -> savedSearchService.save(seeker.getId(), search("Bad range", "", "", "", "10", "")))
                .isInstanceOf(BusinessException.class)
                .hasMessageContaining("Choose a currency");
    }

    @Test
    void savedSearchCanOnlyBeRemovedByItsOwner() {
        var saved = savedSearchService.save(seeker.getId(), search("Mine", "Maadi", "", "", "", ""));

        assertThat(savedSearchService.remove(saved.getId(), owner.getId())).isFalse();
        assertThat(savedSearchRepository.findById(saved.getId())).isPresent();
        assertThat(savedSearchService.remove(saved.getId(), seeker.getId())).isTrue();
        assertThat(savedSearchRepository.findById(saved.getId())).isEmpty();
    }

    @Test
    void adminBlocksAndUnblocksWithoutChangingOwnAccount() {
        adminService.moderateUser(admin.getId(), owner.getId(), "block");
        assertThat(userRepository.findById(owner.getId()).orElseThrow().getStatus())
                .isEqualTo(UserStatus.BLOCKED);

        adminService.moderateUser(admin.getId(), owner.getId(), "unblock");
        assertThat(userRepository.findById(owner.getId()).orElseThrow().getStatus())
                .isEqualTo(UserStatus.ACTIVE);

        assertThatThrownBy(() -> adminService.moderateUser(admin.getId(), admin.getId(), "block"))
                .isInstanceOf(BusinessException.class)
                .hasMessageContaining("your own");
        assertThatThrownBy(() -> adminService.moderateUser(admin.getId(), owner.getId(), "explode"))
                .isInstanceOf(BusinessException.class)
                .hasMessageContaining("Invalid user operation");
    }

    @Test
    void deletingUserCascadesListingsInterestsAndRatings() {
        Listing listing = listing(owner, "Owner room");
        listingServiceInterest(listing, seeker);
        listingServiceRating(listing, seeker);

        assertThat(listingRepository.findAllByOwnerIdOrderByCreatedAtDesc(owner.getId())).hasSize(1);
        assertThat(interestRepository.count()).isEqualTo(1);
        assertThat(ratingRepository.count()).isEqualTo(1);

        adminService.moderateUser(admin.getId(), owner.getId(), "delete");

        assertThat(userRepository.findById(owner.getId())).isEmpty();
        assertThat(listingRepository.findAllByOwnerIdOrderByCreatedAtDesc(owner.getId())).isEmpty();
        assertThat(interestRepository.count()).isZero();
        assertThat(ratingRepository.count()).isZero();
    }

    @Test
    void dashboardCountsExcludeRemovedListings() {
        listing(owner, "Available room");
        Listing removed = listing(owner, "Removed room");
        removed.setStatus(ListingStatus.REMOVED);
        listingRepository.saveAndFlush(removed);

        var counts = adminService.counts();
        assertThat(counts.users()).isEqualTo(3);
        assertThat(counts.listings()).isEqualTo(1);
        assertThat(counts.interests()).isZero();
    }

    private void listingServiceInterest(Listing listing, User user) {
        com.opga.domain.Interest interest = new com.opga.domain.Interest();
        interest.setListing(listing);
        interest.setUser(user);
        interestRepository.saveAndFlush(interest);
    }

    private void listingServiceRating(Listing listing, User user) {
        com.opga.domain.ListingRating rating = new com.opga.domain.ListingRating();
        rating.setListing(listing);
        rating.setUser(user);
        rating.setListingScore(5);
        rating.setOwnerScore(4);
        ratingRepository.saveAndFlush(rating);
    }

    private User user(String name, String email, UserStatus status, Role role) {
        User user = new User();
        user.setName(name);
        user.setEmail(email);
        user.setPhone("+20 100 000 0000");
        user.setPasswordHash("$2a$12$abcdefghijklmnopqrstuv");
        user.setStatus(status);
        user.setRole(role);
        return userRepository.saveAndFlush(user);
    }

    private Listing listing(User owner, String title) {
        Listing listing = new Listing();
        listing.setOwner(owner);
        listing.setTitle(title);
        listing.setDescription("A test description.");
        listing.setArea("Maadi");
        listing.setAddress("Cairo");
        listing.setRoomType(RoomType.PRIVATE);
        listing.setPrice(new BigDecimal("8000.00"));
        listing.setCurrency(Currency.EGP);
        listing.setStatus(ListingStatus.AVAILABLE);
        return listingRepository.saveAndFlush(listing);
    }

    private SavedSearchForm search(String label, String area, String roomType, String currency,
                                   String min, String max) {
        SavedSearchForm form = new SavedSearchForm();
        form.setLabel(label);
        form.setArea(area);
        form.setRoomType(roomType);
        form.setCurrency(currency);
        form.setMinPrice(min);
        form.setMaxPrice(max);
        return form;
    }
}
