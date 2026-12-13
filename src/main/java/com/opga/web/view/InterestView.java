package com.opga.web.view;

import java.time.LocalDateTime;

public record InterestView(Long id, String name, String email, String phone, LocalDateTime createdAt) {
}
