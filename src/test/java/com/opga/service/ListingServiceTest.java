package com.opga.service;

import com.opga.domain.Currency;
import com.opga.domain.Listing;
import com.opga.domain.ListingStatus;
import com.opga.domain.RoomType;
import com.opga.domain.User;
import com.opga.domain.UserStatus;
import com.opga.repository.InterestRepository;
import com.opga.repository.ListingRatingRepository;
import com.opga.repository.ListingRepository;
import com.opga.repository.UserRepository;
import com.opga.service.exception.BusinessException;
import com.opga.service.exception.ForbiddenException;
import com.opga.web.form.SearchForm;
import com.opga.web.view.ListingCard;
import com.opga.web.view.ListingDetailView;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.data.domain.Page;
import org.springframework.test.context.ActiveProfiles;
import org.springframework.transaction.annotation.Transactional;

import java.math.BigDecimal;
import java.util.Set;
import java.util.stream.Collectors;

import static org.assertj.core.api.Assertions.assertThat;
import static org.assertj.core.api.Assertions.assertThatThrownBy;

@SpringBootTest
@ActiveProfiles("test")
@Transactional
class ListingServiceTest {

    @Autowired
    private ListingService listingService;
    @Autowired
    private ListingRepository listingRepository;
    @Autowired
    private InterestRepository interestRepository;
    @Autowired
    private ListingRatingRepository ratingRepository;
    @Autowired
    private UserRepository userRepository;

    private User activeOwner;
    private User blockedOwner;
    private User seeker;
    private User admin;
    private Listing sunlit;
    private Listing studio;
    private Listing shared;
    private Listing reserved;

    @BeforeEach
    void setUp() {
        activeOwner = user("Active Owner", "active.owner@test.local", UserStatus.ACTIVE);
        blockedOwner = user("Blocked Owner", "blocked.owner@test.local", UserStatus.BLOCKED);
        seeker = user("Interested Seeker", "seeker@test.local", UserStatus.ACTIVE);
        admin = user("Administrator", "admin@test.local", UserStatus.ACTIVE);
        admin.setRole(com.opga.domain.Role.ADMIN);
        userRepository.saveAndFlush(admin);

        sunlit = listing(activeOwner, "Sunlit private room", "Maadi", "Cairo",
                RoomType.PRIVATE, "8000.00", Currency.EGP, ListingStatus.AVAILABLE);
        studio = listing(activeOwner, "Modern studio", "Zamalek", "Cairo",
                RoomType.STUDIO, "12000.00", Currency.EGP, ListingStatus.AVAILABLE);
        shared = listing(activeOwner, "Shared room", "Zamalek", "Cairo",
                RoomType.SHARED, "500.00", Currency.EUR, ListingStatus.AVAILABLE);
        reserved = listing(activeOwner, "Reserved room", "Nasr City", "Cairo",
                RoomType.PRIVATE, "9000.00", Currency.EGP, ListingStatus.RESERVED);
        listing(blockedOwner, "Hidden room", "Maadi", "Cairo",
                RoomType.PRIVATE, "7000.00", Currency.EGP, ListingStatus.AVAILABLE);
        listing(activeOwner, "Removed room", "Maadi", "Cairo",
                RoomType.PRIVATE, "6000.00", Currency.EGP, ListingStatus.REMOVED);
    }

    @Test
    void searchShowsOnlyAvailableRoomsFromActiveOwners() {
        SearchForm filters = new SearchForm();
        filters.normalise();

        Page<ListingCard> page = listingService.search(filters);

        Set<String> titles = page.getContent().stream().map(ListingCard::title).collect(Collectors.toSet());
        assertThat(titles).containsExactlyInAnyOrder(
                "Sunlit private room", "Modern studio", "Shared room");
        assertThat(page.getTotalElements()).isEqualTo(3);
    }

    @Test
    void searchFiltersByAreaRoomTypeAndCurrencyRange() {
        SearchForm area = form();
        area.setArea("maadi");
        assertThat(titles(listingService.search(area))).containsExactly("Sunlit private room");

        SearchForm roomType = form();
        roomType.setRoomType("studio");
        assertThat(titles(listingService.search(roomType))).containsExactly("Modern studio");

        SearchForm range = form();
        range.setCurrency("EGP");
        range.setMinPrice("9000");
        range.setMaxPrice("13000");
        assertThat(titles(listingService.search(range))).containsExactly("Modern studio");
    }

    @Test
    void priceRangeWithoutCurrencyIsReportedAndIgnored() {
        SearchForm filters = new SearchForm();
        filters.setMinPrice("100");
        filters.setCurrency("");

        assertThat(filters.normalise()).contains("Choose a currency to filter by price.");
        assertThat(listingService.search(filters).getTotalElements()).isEqualTo(3);
    }

    @Test
    void detailRevealsContactOnlyWhenAllowed() {
        ListingDetailView anonymous = listingService.detail(sunlit.getId(), null, false);
        assertThat(anonymous.canSeeContact()).isFalse();
        assertThat(anonymous.interested()).isFalse();

        ListingDetailView seekerBefore = listingService.detail(sunlit.getId(), seeker.getId(), false);
        assertThat(seekerBefore.canSeeContact()).isFalse();

        listingService.addInterest(sunlit.getId(), seeker.getId());
        ListingDetailView seekerAfter = listingService.detail(sunlit.getId(), seeker.getId(), false);
        assertThat(seekerAfter.canSeeContact()).isTrue();
        assertThat(seekerAfter.interested()).isTrue();

        assertThat(listingService.detail(sunlit.getId(), admin.getId(), true).canSeeContact()).isTrue();
        assertThat(listingService.detail(sunlit.getId(), activeOwner.getId(), false).owner()).isTrue();
    }

    @Test
    void interestIsIdempotentAndOwnInterestIsForbidden() {
        listingService.addInterest(sunlit.getId(), seeker.getId());
        listingService.addInterest(sunlit.getId(), seeker.getId());
        assertThat(interestRepository.countByListingId(sunlit.getId())).isEqualTo(1);

        assertThatThrownBy(() -> listingService.addInterest(sunlit.getId(), activeOwner.getId()))
                .isInstanceOf(ForbiddenException.class);
        assertThatThrownBy(() -> listingService.addInterest(reserved.getId(), seeker.getId()))
                .isInstanceOf(BusinessException.class);
    }

    @Test
    void ratingCreatesThenUpdatesOneCommunityScoreAndRejectsOwner() {
        listingService.rate(sunlit.getId(), seeker.getId(), 5, 4);
        listingService.rate(sunlit.getId(), seeker.getId(), 2, 3);

        var ratings = ratingRepository.findByListingIdAndUserId(sunlit.getId(), seeker.getId());
        assertThat(ratings).isPresent();
        assertThat(ratings.get().getListingScore()).isEqualTo(2);
        assertThat(ratings.get().getOwnerScore()).isEqualTo(3);
        assertThat(ratingRepository.count()).isEqualTo(1);

        assertThatThrownBy(() -> listingService.rate(sunlit.getId(), activeOwner.getId(), 5, 5))
                .isInstanceOf(ForbiddenException.class);
    }

    @Test
    void ownerRowsCountInterestAndDashboardCountsAreConsistent() {
        listingService.addInterest(sunlit.getId(), seeker.getId());
        listingService.addInterest(studio.getId(), seeker.getId());

        var rows = listingService.ownerRows(activeOwner.getId());
        assertThat(rows).hasSize(5);
        assertThat(listingService.countInterestsForOwner(activeOwner.getId())).isEqualTo(2);
        assertThat(listingService.availableForOwner(activeOwner.getId())).isEqualTo(3);
        assertThat(listingService.totalListings(activeOwner.getId())).isEqualTo(5);
    }

    private SearchForm form() {
        SearchForm filters = new SearchForm();
        filters.normalise();
        return filters;
    }

    private Set<String> titles(Page<ListingCard> page) {
        return page.getContent().stream().map(ListingCard::title).collect(Collectors.toSet());
    }

    private User user(String name, String email, UserStatus status) {
        User user = new User();
        user.setName(name);
        user.setEmail(email);
        user.setPhone("+20 100 000 0000");
        user.setPasswordHash("$2a$12$abcdefghijklmnopqrstuv");
        user.setStatus(status);
        return userRepository.saveAndFlush(user);
    }

    private Listing listing(User owner, String title, String area, String address, RoomType roomType,
                            String price, Currency currency, ListingStatus status) {
        Listing listing = new Listing();
        listing.setOwner(owner);
        listing.setTitle(title);
        listing.setDescription("A test description for " + title + ".");
        listing.setArea(area);
        listing.setAddress(address);
        listing.setRoomType(roomType);
        listing.setPrice(new BigDecimal(price));
        listing.setCurrency(currency);
        listing.setStatus(status);
        return listingRepository.saveAndFlush(listing);
    }
}
