package com.opga.service;

import org.junit.jupiter.api.Test;
import org.junit.jupiter.api.io.TempDir;
import org.springframework.mock.web.MockMultipartFile;
import org.springframework.web.multipart.MultipartFile;

import java.nio.file.Files;
import java.nio.file.Path;
import java.util.List;

import static org.assertj.core.api.Assertions.assertThat;
import static org.assertj.core.api.Assertions.assertThatThrownBy;

class StorageServiceTest {

    private static final byte[] PNG = {
            (byte) 0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 0x00, 0x01
    };

    @TempDir
    Path temp;

    @Test
    void storesAnAllowedImageAndDeletesItAgain() throws Exception {
        StorageService storage = new StorageService(temp.toString(), 1024, 5);
        MockMultipartFile photo = new MockMultipartFile(
                "photos", "room.png", "image/png", PNG);

        List<String> stored = storage.storeAll(List.of(photo), 0);

        assertThat(stored).hasSize(1);
        assertThat(stored.getFirst()).endsWith(".png");
        assertThat(Files.exists(temp.resolve(stored.getFirst()))).isTrue();

        storage.delete(stored.getFirst());
        assertThat(Files.exists(temp.resolve(stored.getFirst()))).isFalse();
    }

    @Test
    void rejectsContentThatIsNotAnImageRegardlessOfItsName() {
        StorageService storage = new StorageService(temp.toString(), 1024, 5);
        MockMultipartFile text = new MockMultipartFile(
                "photos", "photo.png", "image/png", "not an image".getBytes());

        assertThatThrownBy(() -> storage.storeAll(List.of(text), 0))
                .isInstanceOf(StorageService.UploadException.class)
                .hasMessageContaining("JPG, PNG, or WebP");

        assertThat(temp.toFile().listFiles()).isNullOrEmpty();
    }

    @Test
    void rejectsMoreThanTheConfiguredPhotoCountBeforeWritingAnything() {
        StorageService storage = new StorageService(temp.toString(), 1024, 2);
        List<MultipartFile> photos = List.of(
                new MockMultipartFile("photos", "one.png", "image/png", PNG),
                new MockMultipartFile("photos", "two.png", "image/png", PNG),
                new MockMultipartFile("photos", "three.png", "image/png", PNG));

        assertThatThrownBy(() -> storage.storeAll(photos, 0))
                .isInstanceOf(StorageService.UploadException.class)
                .hasMessageContaining("five photos");

        assertThat(temp.toFile().listFiles()).isNullOrEmpty();
    }

    @Test
    void rejectsAFiveMegabyteStyleOversizeFileAndEmptyFiles() {
        StorageService storage = new StorageService(temp.toString(), 8, 5);
        MockMultipartFile oversized = new MockMultipartFile(
                "photos", "large.png", "image/png", PNG);

        assertThatThrownBy(() -> storage.storeAll(List.of(oversized), 0))
                .isInstanceOf(StorageService.UploadException.class)
                .hasMessageContaining("5 MB");

        MockMultipartFile empty = new MockMultipartFile(
                "photos", "empty.png", "image/png", new byte[0]);
        assertThat(storage.storeAll(List.of(empty), 0)).isEmpty();
    }

    @Test
    void deleteCannotEscapeTheUploadDirectory() throws Exception {
        StorageService storage = new StorageService(temp.resolve("uploads").toString(), 1024, 5);
        Path outside = temp.resolve("outside.txt");
        Files.writeString(outside, "keep me");

        storage.delete("../outside.txt");

        assertThat(Files.exists(outside)).isTrue();
    }
}
