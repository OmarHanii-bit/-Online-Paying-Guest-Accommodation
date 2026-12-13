package com.opga.i18n;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.opga.domain.LanguageCode;
import jakarta.annotation.PostConstruct;
import org.springframework.context.support.AbstractMessageSource;
import org.springframework.core.io.ClassPathResource;
import org.springframework.stereotype.Component;

import java.io.InputStream;
import java.text.MessageFormat;
import java.util.EnumMap;
import java.util.HashMap;
import java.util.Locale;
import java.util.Map;

/**
 * MessageSource backed by the six JSON catalogues generated from the original translation
 * data. The English source sentence is the lookup key, so an untranslated string always falls
 * back to readable English rather than a key.
 */
@Component("messageSource")
public class JsonMessageSource extends AbstractMessageSource {

    private final Map<LanguageCode, Map<String, String>> catalogues = new EnumMap<>(LanguageCode.class);
    private final ObjectMapper objectMapper;

    public JsonMessageSource(ObjectMapper objectMapper) {
        this.objectMapper = objectMapper;
        // Unknown codes must stay null so Spring can fall back to a binding error's default
        // message (th:errors); MessageService itself falls back to the English key.
    }

    @PostConstruct
    void load() {
        for (LanguageCode language : LanguageCode.values()) {
            if (language == LanguageCode.EN) {
                catalogues.put(language, Map.of());
                continue;
            }
            String resource = "i18n/messages_" + language.dbValue() + ".json";
            try (InputStream stream = new ClassPathResource(resource).getInputStream()) {
                Map<String, String> map = objectMapper.readValue(stream, new TypeReference<>() {
                });
                catalogues.put(language, Map.copyOf(map));
            } catch (Exception exception) {
                throw new IllegalStateException("Cannot load " + resource, exception);
            }
        }
    }

    public String raw(String code, Locale locale) {
        if (code == null) {
            return null;
        }
        LanguageCode language = languageOf(locale);
        Map<String, String> catalogue = catalogues.getOrDefault(language, Map.of());
        // English is the source language, so an absent entry means "use the key itself".
        // Returning null (rather than the code) also lets Spring fall back to a binding
        // error's default message instead of printing an internal code such as
        // error.form.confirmPassword.
        return catalogue.get(code);
    }

    @Override
    protected String resolveCodeWithoutArguments(String code, Locale locale) {
        return raw(code, locale);
    }

    @Override
    protected MessageFormat resolveCode(String code, Locale locale) {
        String pattern = raw(code, locale);
        return pattern == null ? null : new MessageFormat(pattern, locale);
    }

    public static LanguageCode languageOf(Locale locale) {
        if (locale == null) {
            return LanguageCode.EN;
        }
        for (LanguageCode language : LanguageCode.values()) {
            if (language.dbValue().equalsIgnoreCase(locale.getLanguage())) {
                return language;
            }
        }
        return LanguageCode.EN;
    }

    /** Used by the one-time catalogue verification test. */
    public Map<LanguageCode, Integer> sizes() {
        Map<LanguageCode, Integer> result = new HashMap<>();
        catalogues.forEach((language, map) -> result.put(language, map.size()));
        return result;
    }
}
