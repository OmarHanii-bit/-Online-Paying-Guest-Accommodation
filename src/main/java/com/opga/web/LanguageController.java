package com.opga.web;

import com.opga.domain.LanguageCode;
import com.opga.i18n.AppLocaleResolver;
import com.opga.i18n.MessageService;
import com.opga.security.AppUserPrincipal;
import com.opga.service.PreferenceService;
import org.springframework.http.HttpHeaders;
import org.springframework.http.ResponseCookie;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

@Controller
public class LanguageController {

    private final MessageService messages;
    private final PreferenceService preferenceService;

    public LanguageController(MessageService messages, PreferenceService preferenceService) {
        this.messages = messages;
        this.preferenceService = preferenceService;
    }

    @PostMapping("/language")
    public String change(@RequestParam String language,
                         @RequestParam(required = false) String next,
                         @AuthenticationPrincipal AppUserPrincipal principal,
                         RedirectAttributes redirect,
                         jakarta.servlet.http.HttpServletResponse response) {
        LanguageCode selected = null;
        for (LanguageCode candidate : LanguageCode.values()) {
            if (candidate.dbValue().equalsIgnoreCase(language)) {
                selected = candidate;
                break;
            }
        }
        if (selected == null) {
            redirect.addFlashAttribute("error", messages.t("Choose one of the listed languages."));
            return "redirect:" + safeTarget(next);
        }
        ResponseCookie cookie = ResponseCookie.from(AppLocaleResolver.COOKIE_NAME, selected.dbValue())
                .path("/")
                .maxAge(365L * 24 * 60 * 60)
                .httpOnly(true)
                .sameSite("Lax")
                .build();
        response.addHeader(HttpHeaders.SET_COOKIE, cookie.toString());
        if (principal != null) {
            preferenceService.saveLanguage(principal.id(), selected);
        }
        redirect.addFlashAttribute("success",
                messages.t("Language changed to %1$s.", selected.endonym()));
        return "redirect:" + safeTarget(next);
    }

    /** Only local paths are accepted, so the form cannot bounce a reader off-site. */
    private String safeTarget(String next) {
        if (next == null || next.isBlank() || !next.startsWith("/") || next.startsWith("//")
                || next.contains("\\") || next.contains("\r") || next.contains("\n")) {
            return "/";
        }
        return next;
    }
}
