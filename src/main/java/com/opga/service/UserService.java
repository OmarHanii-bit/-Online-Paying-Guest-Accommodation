package com.opga.service;

import com.opga.domain.Role;
import com.opga.domain.User;
import com.opga.domain.UserStatus;
import com.opga.repository.UserRepository;
import com.opga.service.exception.BusinessException;
import com.opga.service.exception.DuplicateEmailException;
import com.opga.service.exception.NotFoundException;
import com.opga.web.form.PasswordForm;
import com.opga.web.form.ProfileForm;
import com.opga.web.form.RegisterForm;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.Locale;

@Service
@Transactional
public class UserService {

    private final UserRepository userRepository;
    private final PasswordEncoder passwordEncoder;

    public UserService(UserRepository userRepository, PasswordEncoder passwordEncoder) {
        this.userRepository = userRepository;
        this.passwordEncoder = passwordEncoder;
    }

    public User register(RegisterForm form) {
        String email = normaliseEmail(form.getEmail());
        if (userRepository.existsByEmailIgnoreCase(email)) {
            throw new DuplicateEmailException("An account with that email already exists.");
        }
        User user = new User();
        user.setName(form.getName().trim());
        user.setEmail(email);
        user.setPhone(form.getPhone().trim());
        user.setPasswordHash(passwordEncoder.encode(form.getPassword()));
        user.setRole(Role.USER);
        user.setStatus(UserStatus.ACTIVE);
        return userRepository.save(user);
    }

    public User require(Long id) {
        return userRepository.findById(id)
                .orElseThrow(() -> new NotFoundException("Account not found."));
    }

    public User updateProfile(Long id, ProfileForm form) {
        User user = require(id);
        String email = normaliseEmail(form.getEmail());
        if (userRepository.existsByEmailIgnoreCaseAndIdNot(email, id)) {
            throw new DuplicateEmailException("That email address is already in use.");
        }
        user.setName(form.getName().trim());
        user.setEmail(email);
        user.setPhone(form.getPhone().trim());
        return userRepository.save(user);
    }

    public void changePassword(Long id, PasswordForm form) {
        User user = require(id);
        if (!passwordEncoder.matches(form.getOldPassword(), user.getPasswordHash())) {
            throw new BusinessException("Current password is incorrect.");
        }
        if (!form.getNewPassword().equals(form.getConfirmPassword())) {
            throw new BusinessException("Passwords do not match.");
        }
        user.setPasswordHash(passwordEncoder.encode(form.getNewPassword()));
        userRepository.save(user);
    }

    private String normaliseEmail(String email) {
        return email == null ? "" : email.trim().toLowerCase(Locale.ROOT);
    }
}
