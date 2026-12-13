package com.opga.web;

import com.opga.domain.Interest;
import com.opga.domain.User;
import com.opga.domain.UserStatus;
import com.opga.repository.InterestRepository;
import com.opga.repository.ListingRepository;
import com.opga.repository.UserRepository;
import com.opga.web.form.RegisterForm;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.autoconfigure.web.servlet.AutoConfigureMockMvc;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.mock.web.MockHttpSession;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.test.context.ActiveProfiles;
import org.springframework.test.web.servlet.MockMvc;
import org.springframework.test.web.servlet.MvcResult;
import org.springframework.transaction.annotation.Transactional;

import static org.assertj.core.api.Assertions.assertThat;
import static org.springframework.security.test.web.servlet.request.SecurityMockMvcRequestPostProcessors.csrf;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.content;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.redirectedUrl;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.view;

@SpringBootTest
@AutoConfigureMockMvc
@ActiveProfiles("test")
@Transactional
class WebFlowTest {

    @Autowired
    private MockMvc mockMvc;
    @Autowired
    private UserRepository userRepository;
    @Autowired
    private ListingRepository listingRepository;
    @Autowired
    private InterestRepository interestRepository;
    @Autowired
    private PasswordEncoder passwordEncoder;

    @Test
    void publicPagesRender() throws Exception {
        mockMvc.perform(get("/"))
                .andExpect(status().isOk())
                .andExpect(view().name("home"))
                .andExpect(content().string(org.hamcrest.Matchers.containsString("Find a room")));

        mockMvc.perform(get("/listings"))
                .andExpect(status().isOk())
                .andExpect(view().name("listings/index"));

        mockMvc.perform(get("/login"))
                .andExpect(status().isOk())
                .andExpect(view().name("auth/login"));

        mockMvc.perform(get("/register"))
                .andExpect(status().isOk())
                .andExpect(view().name("auth/register"));

        mockMvc.perform(get("/settings"))
                .andExpect(status().is3xxRedirection())
                .andExpect(redirectedUrl("http://localhost/login"));
    }

    @Test
    void registrationRejectsMismatchedPasswordsAndDuplicateEmail() throws Exception {
        mockMvc.perform(post("/register").with(csrf())
                        .param("name", "New Person")
                        .param("email", "new.person@test.local")
                        .param("phone", "+20 100 111 2222")
                        .param("password", "ValidPass123!")
                        .param("confirmPassword", "DifferentPass123!"))
                .andExpect(status().isOk())
                .andExpect(view().name("auth/register"))
                .andExpect(content().string(org.hamcrest.Matchers.containsString("Passwords do not match.")));

        assertThat(userRepository.findByEmailIgnoreCase("new.person@test.local")).isEmpty();

        mockMvc.perform(post("/register").with(csrf())
                        .param("name", "New Person")
                        .param("email", "new.person@test.local")
                        .param("phone", "+20 100 111 2222")
                        .param("password", "ValidPass123!")
                        .param("confirmPassword", "ValidPass123!"))
                .andExpect(status().is3xxRedirection())
                .andExpect(redirectedUrl("/login"));

        User created = userRepository.findByEmailIgnoreCase("new.person@test.local").orElseThrow();
        assertThat(created.getRole()).isEqualTo(com.opga.domain.Role.USER);
        assertThat(created.getStatus()).isEqualTo(UserStatus.ACTIVE);
        assertThat(created.getPasswordHash()).isNotEqualTo("ValidPass123!");

        mockMvc.perform(post("/register").with(csrf())
                        .param("name", "New Person")
                        .param("email", "NEW.PERSON@TEST.LOCAL")
                        .param("phone", "+20 100 111 2222")
                        .param("password", "ValidPass123!")
                        .param("confirmPassword", "ValidPass123!"))
                .andExpect(status().isOk())
                .andExpect(view().name("auth/register"));
    }

    @Test
    void loginProfileInterestAndAdminAccessWorkEndToEnd() throws Exception {
        User owner = user("Owner Person", "owner.flow@test.local", UserStatus.ACTIVE,
                com.opga.domain.Role.USER);
        User seeker = user("Seeker Person", "seeker.flow@test.local", UserStatus.ACTIVE,
                com.opga.domain.Role.USER);
        com.opga.domain.Listing listing = listing(owner);
        listingRepository.saveAndFlush(listing);

        MockHttpSession seekerSession = login("seeker.flow@test.local", "FlowPass123!");
        mockMvc.perform(get("/profile").session(seekerSession))
                .andExpect(status().isOk())
                .andExpect(view().name("auth/profile"));

        mockMvc.perform(post("/profile").session(seekerSession).with(csrf())
                        .param("name", "Seeker Updated")
                        .param("email", "seeker.flow@test.local")
                        .param("phone", "+20 100 333 4444"))
                .andExpect(status().is3xxRedirection())
                .andExpect(redirectedUrl("/profile"));

        assertThat(userRepository.findById(seeker.getId()).orElseThrow().getName())
                .isEqualTo("Seeker Updated");

        mockMvc.perform(post("/listings/" + listing.getId() + "/interest")
                        .session(seekerSession).with(csrf()))
                .andExpect(status().is3xxRedirection())
                .andExpect(redirectedUrl("/listings/" + listing.getId()));

        assertThat(interestRepository.countByListingId(listing.getId())).isEqualTo(1);
        Interest interest = interestRepository.findAll().getFirst();
        assertThat(interest.getUser().getId()).isEqualTo(seeker.getId());

        mockMvc.perform(get("/admin").session(seekerSession))
                .andExpect(status().isForbidden());

        User adminUser = user("Admin Person", "admin.flow@test.local", UserStatus.ACTIVE,
                com.opga.domain.Role.ADMIN);
        MockHttpSession adminSession = login(adminUser.getEmail(), "FlowPass123!");
        mockMvc.perform(get("/admin/users").session(adminSession))
                .andExpect(status().isOk())
                .andExpect(view().name("admin/users"));
    }

    @Test
    void missingListingRendersCustom404() throws Exception {
        mockMvc.perform(get("/listings/999999"))
                .andExpect(status().isNotFound())
                .andExpect(view().name("error/404"))
                .andExpect(content().string(org.hamcrest.Matchers.containsString("We could not find that page")));
    }

    @Test
    void csrfProtectionRejectsPostWithoutToken() throws Exception {
        mockMvc.perform(post("/login")
                        .param("email", "nobody@test.local")
                        .param("password", "whatever"))
                .andExpect(status().isForbidden());
    }

    @Test
    void languageSwitchSetsCookieAndRtlDirection() throws Exception {
        MvcResult result = mockMvc.perform(post("/language").with(csrf())
                        .param("language", "ar")
                        .param("next", "/listings"))
                .andExpect(status().is3xxRedirection())
                .andExpect(redirectedUrl("/listings"))
                .andReturn();

        String cookie = result.getResponse().getHeader("Set-Cookie");
        assertThat(cookie).contains("pg_lang=ar");

        mockMvc.perform(get("/listings").cookie(result.getResponse().getCookies()))
                .andExpect(status().isOk())
                .andExpect(content().string(org.hamcrest.Matchers.containsString("dir=\"rtl\"")));
    }

    private MockHttpSession login(String email, String password) throws Exception {
        MvcResult result = mockMvc.perform(post("/login").with(csrf())
                        .param("email", email)
                        .param("password", password))
                .andExpect(status().is3xxRedirection())
                .andExpect(redirectedUrl("/listings"))
                .andReturn();
        return (MockHttpSession) result.getRequest().getSession(false);
    }

    private User user(String name, String email, UserStatus status, com.opga.domain.Role role) {
        User user = new User();
        user.setName(name);
        user.setEmail(email);
        user.setPhone("+20 100 000 0000");
        user.setPasswordHash(passwordEncoder.encode("FlowPass123!"));
        user.setStatus(status);
        user.setRole(role);
        return userRepository.saveAndFlush(user);
    }

    private com.opga.domain.Listing listing(User owner) {
        com.opga.domain.Listing listing = new com.opga.domain.Listing();
        listing.setOwner(owner);
        listing.setTitle("Flow listing");
        listing.setDescription("A listing used by the web flow test.");
        listing.setArea("Maadi");
        listing.setAddress("Cairo");
        listing.setRoomType(com.opga.domain.RoomType.PRIVATE);
        listing.setPrice(new java.math.BigDecimal("7500.00"));
        listing.setCurrency(com.opga.domain.Currency.EGP);
        listing.setStatus(com.opga.domain.ListingStatus.AVAILABLE);
        return listing;
    }
}
