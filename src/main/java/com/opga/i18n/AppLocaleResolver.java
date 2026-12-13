package com.opga.i18n;

import com.opga.domain.LanguageCode;
import com.opga.domain.UserPreference;
import com.opga.repository.UserPreferenceRepository;
import com.opga.security.AppUserPrincipal;
import jakarta.servlet.http.Cookie;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.security.core.Authentication;
import org.springframework.security.core.context.SecurityContextHolder;
import org.springframework.stereotype.Component;
import org.springframework.web.servlet.LocaleResolver;

import java.util.Locale;

/**
 * Resolution order required by FR-18: reader cookie, then the signed-in account preference,
 * then the browser's Accept-Language header, then English.
 */
@Component("localeResolver")
public class AppLocaleResolver implements LocaleResolver {

    public static final String COOKIE_NAME = "pg_lang";

    private final UserPreferenceRepository preferenceRepository;
    private final boolean secureCookies;

    public AppLocaleResolver(UserPreferenceRepository preferenceRepository,
                             @Value("${server.servlet.session.cookie.secure:false}") boolean secureCookies) {
        this.preferenceRepository = preferenceRepository;
        this.secureCookies = secureCookies;
    }

    @Override
    public Locale resolveLocale(HttpServletRequest request) {
        LanguageCode language = cookieLanguage(request);
        if (language == null) {
            language = accountLanguage();
        }
        if (language == null) {
            language = browserLanguage(request);
        }
        return Locale.forLanguageTag((language == null ? LanguageCode.EN : language).dbValue());
    }

    @Override
    public void setLocale(HttpServletRequest request, HttpServletResponse response, Locale locale) {
        if (response == null || locale == null) {
            return;
        }
        Cookie cookie = new Cookie(COOKIE_NAME, JsonMessageSource.languageOf(locale).dbValue());
        cookie.setPath(request.getContextPath().isEmpty() ? "/" : request.getContextPath());
        cookie.setMaxAge(365 * 24 * 60 * 60);
        cookie.setHttpOnly(true);
        cookie.setSecure(secureCookies);
        response.addCookie(cookie);
    }

    private LanguageCode cookieLanguage(HttpServletRequest request) {
        if (request.getCookies() == null) {
            return null;
        }
        for (Cookie cookie : request.getCookies()) {
            if (COOKIE_NAME.equals(cookie.getName())) {
                return supported(cookie.getValue());
            }
        }
        return null;
    }

    private LanguageCode accountLanguage() {
        Authentication authentication = SecurityContextHolder.getContext().getAuthentication();
        if (authentication != null && authentication.getPrincipal() instanceof AppUserPrincipal principal) {
            return preferenceRepository.findById(principal.id())
                    .map(UserPreference::getLanguage)
                    .orElse(null);
        }
        return null;
    }

    private LanguageCode browserLanguage(HttpServletRequest request) {
        if (request.getLocales() == null) {
            return null;
        }
        var locales = request.getLocales();
        while (locales.hasMoreElements()) {
            LanguageCode language = supported(locales.nextElement().getLanguage());
            if (language != null) {
                return language;
            }
        }
        return null;
    }

    private LanguageCode supported(String code) {
        if (code == null) {
            return null;
        }
        for (LanguageCode language : LanguageCode.values()) {
            if (language.dbValue().equalsIgnoreCase(code)) {
                return language;
            }
        }
        return null;
    }
}
