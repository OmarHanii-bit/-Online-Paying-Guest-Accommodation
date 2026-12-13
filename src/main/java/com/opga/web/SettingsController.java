package com.opga.web;

import com.opga.domain.SavedSearch;
import com.opga.domain.Theme;
import com.opga.domain.UserPreference;
import com.opga.i18n.MessageService;
import com.opga.security.AppUserPrincipal;
import com.opga.service.ListingService;
import com.opga.service.PreferenceService;
import com.opga.service.SavedSearchService;
import com.opga.web.form.SettingsForm;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

import java.util.List;

@Controller
public class SettingsController {

    private final PreferenceService preferenceService;
    private final SavedSearchService savedSearchService;
    private final ListingService listingService;
    private final MessageService messages;

    public SettingsController(PreferenceService preferenceService,
                              SavedSearchService savedSearchService,
                              ListingService listingService,
                              MessageService messages) {
        this.preferenceService = preferenceService;
        this.savedSearchService = savedSearchService;
        this.listingService = listingService;
        this.messages = messages;
    }

    @GetMapping("/settings")
    public String settings(@AuthenticationPrincipal AppUserPrincipal principal, Model model) {
        UserPreference preference = preferenceService.find(principal.id()).orElse(null);
        SettingsForm form = new SettingsForm();
        if (preference != null) {
            form.setTheme(preference.getTheme().name());
            form.setNotifyInterest(preference.isNotifyInterest());
            form.setNotifyRating(preference.isNotifyRating());
            form.setNotifyNewListings(preference.isNotifyNewListings());
        } else {
            form.setTheme(Theme.DARK.name());
        }
        List<SavedSearch> searches = savedSearchService.list(principal.id());
        long interestCount = listingService.countInterestsForOwner(principal.id());
        model.addAttribute("form", form);
        model.addAttribute("searches", searches);
        model.addAttribute("interestCount", interestCount);
        model.addAttribute("preference", preference);
        return "settings/index";
    }

    @PostMapping("/settings")
    public String update(@AuthenticationPrincipal AppUserPrincipal principal,
                         @ModelAttribute("form") SettingsForm form,
                         RedirectAttributes redirect) {
        if (!"LIGHT".equalsIgnoreCase(form.getTheme()) && !"DARK".equalsIgnoreCase(form.getTheme())) {
            redirect.addFlashAttribute("error", messages.t("Choose either the light or the dark appearance."));
            return "redirect:/settings";
        }
        preferenceService.update(principal.id(), form);
        redirect.addFlashAttribute("success", messages.t("Settings saved."));
        return "redirect:/settings";
    }
}
