package com.opga.web;

import com.opga.domain.Listing;
import com.opga.domain.Role;
import com.opga.domain.User;
import com.opga.domain.UserStatus;
import com.opga.repository.ListingRepository;
import com.opga.repository.UserRepository;
import com.opga.service.StorageService;
import org.junit.jupiter.api.AfterEach;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.autoconfigure.web.servlet.AutoConfigureMockMvc;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.mock.web.MockHttpSession;
import org.springframework.mock.web.MockMultipartFile;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.test.context.ActiveProfiles;
import org.springframework.test.web.servlet.MockMvc;
import org.springframework.test.web.servlet.MvcResult;
import org.springframework.transaction.annotation.Transactional;

import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.List;

import static org.assertj.core.api.Assertions.assertThat;
import static org.springframework.security.test.web.servlet.request.SecurityMockMvcRequestPostProcessors.csrf;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.multipart;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.content;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.redirectedUrlPattern;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.view;

@SpringBootTest
@AutoConfigureMockMvc
@ActiveProfiles("test")
@Transactional
class ListingPhotoUploadTest {

    private static final byte[] PNG = {
            (byte) 0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 0x00, 0x01
    };

    @Autowired
    private MockMvc mockMvc;
    @Autowired
    private UserRepository userRepository;
    @Autowired
    private ListingRepository listingRepository;
    @Autowired
    private PasswordEncoder passwordEncoder;
    @Autowired
    private StorageService storageService;

    private final List<String> storedFiles = new ArrayList<>();

    @AfterEach
    void removeUploadedFiles() {
        storageService.deleteAll(storedFiles);
    }

    @Test
    void ownerCreatesAListingWithAPhotoAndTheDetailPageServesIt() throws Exception {
        user("photo.owner@test.local");
        MockHttpSession session = login("photo.owner@test.local");

        mockMvc.perform(multipart("/listings/new")
                        .file(new MockMultipartFile("photos", "room.png", "image/png", PNG))
                        .session(session).with(csrf())
                        .param("title", "Photo room")
                        .param("description", "A room with one uploaded photo.")
                        .param("price", "6500")
                        .param("currency", "EGP")
                        .param("area", "Maadi")
                        .param("address", "1 Photo Street, Cairo")
                        .param("roomType", "PRIVATE"))
                .andExpect(status().is3xxRedirection())
                .andExpect(redirectedUrlPattern("/listings/*"));

        Listing listing = listingRepository.findAllByOrderByCreatedAtDesc().getFirst();
        assertThat(listing.getTitle()).isEqualTo("Photo room");
        assertThat(listing.getPhotos()).hasSize(1);
        String fileName = listing.getPhotos().getFirst().getFileName();
        storedFiles.add(fileName);
        assertThat(fileName).endsWith(".png");
        assertThat(Files.exists(Path.of(System.getProperty("java.io.tmpdir"),
                "opga-test-uploads", fileName))).isTrue();

        mockMvc.perform(get("/listings/" + listing.getId()).session(session))
                .andExpect(status().isOk())
                .andExpect(content().string(org.hamcrest.Matchers.containsString("/uploads/" + fileName)));
    }

    @Test
    void aFileWithImageNameButTextContentIsRejectedWithoutCreatingAListing() throws Exception {
        user("bad.photo.owner@test.local");
        MockHttpSession session = login("bad.photo.owner@test.local");

        mockMvc.perform(multipart("/listings/new")
                        .file(new MockMultipartFile("photos", "fake.png", "image/png",
                                "this is not an image".getBytes()))
                        .session(session).with(csrf())
                        .param("title", "Fake photo room")
                        .param("description", "This listing must not be created.")
                        .param("price", "6500")
                        .param("currency", "EGP")
                        .param("area", "Maadi")
                        .param("address", "1 Photo Street, Cairo")
                        .param("roomType", "PRIVATE"))
                .andExpect(status().isOk())
                .andExpect(view().name("listings/form"))
                .andExpect(content().string(org.hamcrest.Matchers
                        .containsString("Photos must be JPG, PNG, or WebP images.")));
    }

    private User user(String email) {
        User user = new User();
        user.setName("Photo Owner");
        user.setEmail(email);
        user.setPhone("+20 100 000 0000");
        user.setPasswordHash(passwordEncoder.encode("PhotoPass123!"));
        user.setStatus(UserStatus.ACTIVE);
        user.setRole(Role.USER);
        return userRepository.saveAndFlush(user);
    }

    private MockHttpSession login(String email) throws Exception {
        MvcResult result = mockMvc.perform(post("/login").with(csrf())
                        .param("email", email)
                        .param("password", "PhotoPass123!"))
                .andExpect(status().is3xxRedirection())
                .andReturn();
        return (MockHttpSession) result.getRequest().getSession(false);
    }

}
