package com.opga.service;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.stereotype.Service;
import org.springframework.web.multipart.MultipartFile;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardOpenOption;
import java.util.ArrayList;
import java.util.Collection;
import java.util.List;
import java.util.UUID;

/** Validates and stores listing photographs outside the classpath and the web root. */
@Service
public class StorageService {

    private static final byte[] PNG_SIGNATURE = {(byte) 0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A};

    private final Path root;
    private final long maxBytes;
    private final int maxPhotos;

    public StorageService(@Value("${app.upload-dir:uploads}") String uploadDir,
                          @Value("${app.max-photo-bytes:5242880}") long maxBytes,
                          @Value("${app.max-photos:5}") int maxPhotos) {
        this.root = Path.of(uploadDir).toAbsolutePath().normalize();
        this.maxBytes = maxBytes;
        this.maxPhotos = maxPhotos;
    }

    public Path root() {
        ensureRoot();
        return root;
    }

    public int maxPhotos() {
        return maxPhotos;
    }

    public List<String> storeAll(List<MultipartFile> files, int existingPhotos) {
        List<MultipartFile> uploads = files == null ? List.of()
                : files.stream().filter(file -> file != null && !file.isEmpty()).toList();
        if (uploads.isEmpty()) {
            return List.of();
        }
        if (existingPhotos + uploads.size() > maxPhotos) {
            throw new UploadException("A listing can have no more than five photos.");
        }
        ensureRoot();
        List<String> stored = new ArrayList<>();
        try {
            for (MultipartFile file : uploads) {
                stored.add(storeOne(file));
            }
            return stored;
        } catch (RuntimeException exception) {
            stored.forEach(this::delete);
            throw exception;
        }
    }

    private String storeOne(MultipartFile file) {
        if (file.getSize() <= 0) {
            throw new UploadException("A photo could not be uploaded.");
        }
        if (file.getSize() > maxBytes) {
            throw new UploadException("Each photo must be 5 MB or smaller.");
        }
        byte[] bytes;
        try {
            bytes = file.getBytes();
        } catch (IOException exception) {
            throw new UploadException("A photo could not be uploaded.");
        }
        String extension = extensionOf(bytes);
        if (extension == null) {
            throw new UploadException("Photos must be JPG, PNG, or WebP images.");
        }
        String fileName = UUID.randomUUID() + extension;
        try {
            Files.write(root.resolve(fileName), bytes, StandardOpenOption.CREATE_NEW);
        } catch (IOException exception) {
            throw new UploadException("A photo could not be stored.");
        }
        return fileName;
    }

    /** Magic-byte detection is authoritative; the browser-supplied content type is ignored. */
    private String extensionOf(byte[] bytes) {
        if (bytes.length >= 3 && (bytes[0] & 0xFF) == 0xFF && (bytes[1] & 0xFF) == 0xD8
                && (bytes[2] & 0xFF) == 0xFF) {
            return ".jpg";
        }
        if (bytes.length >= PNG_SIGNATURE.length) {
            boolean png = true;
            for (int index = 0; index < PNG_SIGNATURE.length; index++) {
                if (bytes[index] != PNG_SIGNATURE[index]) {
                    png = false;
                    break;
                }
            }
            if (png) {
                return ".png";
            }
        }
        if (bytes.length >= 12 && ascii(bytes, 0, "RIFF") && ascii(bytes, 8, "WEBP")) {
            return ".webp";
        }
        return null;
    }

    private boolean ascii(byte[] bytes, int offset, String value) {
        if (bytes.length < offset + value.length()) {
            return false;
        }
        for (int index = 0; index < value.length(); index++) {
            if (bytes[offset + index] != (byte) value.charAt(index)) {
                return false;
            }
        }
        return true;
    }

    public void delete(String fileName) {
        if (fileName == null || fileName.isBlank()) {
            return;
        }
        Path path = root.resolve(fileName).normalize();
        if (!path.startsWith(root)) {
            return;
        }
        try {
            Files.deleteIfExists(path);
        } catch (IOException ignored) {
            // A missing or locked file must not turn a successful database operation into a failure.
        }
    }

    public void deleteAll(Collection<String> fileNames) {
        if (fileNames != null) {
            fileNames.forEach(this::delete);
        }
    }

    private void ensureRoot() {
        try {
            Files.createDirectories(root);
        } catch (IOException exception) {
            throw new UploadException("Photo storage is unavailable.");
        }
    }

    public static class UploadException extends RuntimeException {
        public UploadException(String message) {
            super(message);
        }
    }
}
