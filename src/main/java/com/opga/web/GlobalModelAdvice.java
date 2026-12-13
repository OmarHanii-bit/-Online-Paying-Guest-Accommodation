package com.opga.web;

import com.opga.domain.LanguageCode;
import com.opga.domain.Theme;
import com.opga.i18n.MessageService;
import com.opga.security.AppUserPrincipal;
import com.opga.service.PreferenceService;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.web.bind.annotation.ControllerAdvice;
import org.springframework.web.bind.annotation.ModelAttribute;

import java.util.List;

@ControllerAdvice
public class GlobalModelAdvice {

    private final MessageService messages;
    private final PreferenceService preferenceService;

    public GlobalModelAdvice(MessageService messages, PreferenceService preferenceService) {
        this.messages = messages;
        this.preferenceService = preferenceService;
    }

    @ModelAttribute("currentUser")
    public AppUserPrincipal currentUser(@AuthenticationPrincipal AppUserPrincipal principal) {
        return principal;
    }

    @ModelAttribute("theme")
    public String theme(@AuthenticationPrincipal AppUserPrincipal principal) {
        if (principal == null) {
            return Theme.DARK.name().toLowerCase();
        }
        return preferenceService.theme(principal.id()).name().toLowerCase();
    }

    @ModelAttribute("currentLanguage")
    public LanguageCode currentLanguage() {
        return messages.currentLanguage();
    }

    @ModelAttribute("dir")
    public String direction() {
        return messages.direction();
    }

    @ModelAttribute("languages")
    public List<LanguageCode> languages() {
        return LanguageCode.supported();
    }

    @ModelAttribute("currentPath")
    public String currentPath(HttpServletRequest request) {
        String uri = request.getRequestURI();
        String context = request.getContextPath();
        String path = context.isEmpty() ? uri : uri.substring(context.length());
        String query = request.getQueryString();
        return query == null || query.isBlank() ? path : path + "?" + query;
    }

    @ModelAttribute("appName")
    public String appName() {
        return messages.t("PG Accommodation");
    }
}
