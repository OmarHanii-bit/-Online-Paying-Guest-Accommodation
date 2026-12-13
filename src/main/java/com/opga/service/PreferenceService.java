package com.opga.service;

import com.opga.domain.LanguageCode;
import com.opga.domain.Theme;
import com.opga.domain.UserPreference;
import com.opga.repository.UserPreferenceRepository;
import com.opga.web.form.SettingsForm;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.Optional;

@Service
@Transactional
public class PreferenceService {

    private final UserPreferenceRepository preferenceRepository;

    public PreferenceService(UserPreferenceRepository preferenceRepository) {
        this.preferenceRepository = preferenceRepository;
    }

    @Transactional(readOnly = true)
    public Optional<UserPreference> find(Long userId) {
        return preferenceRepository.findById(userId);
    }

    @Transactional(readOnly = true)
    public Theme theme(Long userId) {
        return preferenceRepository.findById(userId)
                .map(UserPreference::getTheme)
                .orElse(Theme.DARK);
    }

    public UserPreference update(Long userId, SettingsForm form) {
        Theme theme = "LIGHT".equalsIgnoreCase(form.getTheme()) ? Theme.LIGHT : Theme.DARK;
        UserPreference preference = preferenceRepository.findById(userId)
                .orElseGet(() -> {
                    UserPreference created = new UserPreference();
                    created.setUserId(userId);
                    created.setTheme(Theme.DARK);
                    return created;
                });
        preference.setTheme(theme);
        preference.setNotifyInterest(form.isNotifyInterest());
        preference.setNotifyRating(form.isNotifyRating());
        preference.setNotifyNewListings(form.isNotifyNewListings());
        return preferenceRepository.save(preference);
    }

    public void saveLanguage(Long userId, LanguageCode language) {
        UserPreference preference = preferenceRepository.findById(userId)
                .orElseGet(() -> {
                    UserPreference created = new UserPreference();
                    created.setUserId(userId);
                    return created;
                });
        preference.setLanguage(language);
        preferenceRepository.save(preference);
    }
}
