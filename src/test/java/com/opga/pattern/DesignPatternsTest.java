package com.opga.pattern;

import com.opga.config.AppConfig;
import com.opga.domain.Currency;
import com.opga.domain.Listing;
import com.opga.domain.ListingStatus;
import com.opga.domain.RoomType;
import com.opga.domain.User;
import com.opga.domain.UserStatus;
import com.opga.repository.ListingRepository;
import com.opga.repository.UserRepository;
import com.opga.service.ListingService;
import com.opga.service.map.AppleMapsDelegate;
import com.opga.service.map.MapLinkService;
import com.opga.service.notification.IntentNotificationChannel;
import com.opga.service.notification.NotificationChannel;
import com.opga.service.notification.NotificationService;
import com.opga.service.observer.ListingEvent;
import com.opga.service.observer.ListingMetricsObserver;
import com.opga.service.observer.ListingObserver;
import com.opga.service.observer.ListingSubject;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.test.context.ActiveProfiles;
import org.springframework.transaction.annotation.Transactional;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.List;

import static org.assertj.core.api.Assertions.assertThat;

@SpringBootTest
@ActiveProfiles("test")
@Transactional
class DesignPatternsTest {

    @Autowired
    private MapLinkService mapLinkService;

    @Autowired
    private ListingSubject listingSubject;

    @Autowired
    private ListingMetricsObserver metricsObserver;

    @Autowired
    private ListingService listingService;

    @Autowired
    private UserRepository userRepository;

    @Autowired
    private ListingRepository listingRepository;

    @Test
    void singletonAppConfigReturnsSingleSharedInstanceWithConstraints() {
        AppConfig first = AppConfig.getInstance();
        AppConfig second = AppConfig.getInstance();

        assertThat(first).isSameAs(second);
        assertThat(first.pageSize()).isEqualTo(9);
        assertThat(first.maxPhotosPerListing()).isEqualTo(5);
        assertThat(first.maxPhotoBytes()).isEqualTo(5L * 1024 * 1024);
        assertThat(first.supportedCurrencies()).containsExactly("EGP", "EUR", "USD");
        assertThat(first.supportedRoomTypes()).containsExactly("private", "shared", "studio");
    }

    @Test
    void delegationSwapsMapAndNotificationDelegatesAtRuntime() {
        MapLinkService localMaps = new MapLinkService();
        assertThat(localMaps.generateLink("12 Road 9, Maadi"))
                .startsWith("https://www.google.com/maps/search/?api=1&query=12+Road+9");

        localMaps.setDelegate(new AppleMapsDelegate());
        assertThat(localMaps.getDelegate().providerName()).isEqualTo("Apple Maps");
        assertThat(localMaps.generateLink("12 Road 9, Maadi"))
                .startsWith("https://maps.apple.com/?q=12+Road+9");

        assertThat(mapLinkService.googleUrl("Maadi")).contains("google.com/maps");
        assertThat(mapLinkService.appleUrl("Maadi")).contains("maps.apple.com");

        List<String> captured = new ArrayList<>();
        NotificationChannel customChannel = new NotificationChannel() {
            @Override
            public String channelName() {
                return "test-capture";
            }

            @Override
            public void dispatch(Long recipientUserId, String eventType, String summary) {
                captured.add(recipientUserId + ":" + eventType + ":" + summary);
            }
        };
        NotificationService notifications = new NotificationService(new IntentNotificationChannel());
        assertThat(notifications.getChannel().channelName()).isEqualTo("intent-log");
        notifications.setChannel(customChannel);
        notifications.notifyUser(42L, "INTEREST_ADDED", "Listing #7");
        assertThat(captured).containsExactly("42:INTEREST_ADDED:Listing #7");
    }

    @Test
    void observerNotifiesSubscribersAndDetailExposesDelegatedMapLinks() {
        List<ListingEvent> observed = new ArrayList<>();
        ListingObserver spyObserver = observed::add;
        listingSubject.subscribe(spyObserver);
        long beforeInterests = metricsObserver.countOf(ListingEvent.EventType.INTEREST_ADDED);

        try {
            User owner = saveUser("Pattern Owner", "pattern.owner@test.local");
            User seeker = saveUser("Pattern Seeker", "pattern.seeker@test.local");
            Listing room = new Listing();
            room.setOwner(owner);
            room.setTitle("Observer test room");
            room.setDescription("Testing observer dispatch.");
            room.setArea("Maadi");
            room.setAddress("9 Nile Corniche, Maadi");
            room.setRoomType(RoomType.PRIVATE);
            room.setPrice(new BigDecimal("8500.00"));
            room.setCurrency(Currency.EGP);
            room.setStatus(ListingStatus.AVAILABLE);
            listingRepository.saveAndFlush(room);

            listingService.addInterest(room.getId(), seeker.getId());
            listingService.changeStatus(room.getId(), owner.getId(), "reserved");

            assertThat(observed).extracting(ListingEvent::type)
                    .containsExactly(ListingEvent.EventType.INTEREST_ADDED, ListingEvent.EventType.STATUS_CHANGED);
            assertThat(metricsObserver.countOf(ListingEvent.EventType.INTEREST_ADDED))
                    .isEqualTo(beforeInterests + 1);

            var detail = listingService.detail(room.getId(), seeker.getId(), false);
            assertThat(detail.googleMapUrl()).contains("google.com/maps/search");
            assertThat(detail.appleMapUrl()).contains("maps.apple.com");
            assertThat(listingService.interestCounts(List.of(room))).containsEntry(room.getId(), 1L);
        } finally {
            listingSubject.unsubscribe(spyObserver);
        }
    }

    private User saveUser(String name, String email) {
        User user = new User();
        user.setName(name);
        user.setEmail(email);
        user.setPhone("+20 100 123 4567");
        user.setPasswordHash("$2a$12$abcdefghijklmnopqrstuv");
        user.setStatus(UserStatus.ACTIVE);
        return userRepository.saveAndFlush(user);
    }
}
