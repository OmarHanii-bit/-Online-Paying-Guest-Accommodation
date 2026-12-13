package com.opga.i18n;

import com.opga.domain.LanguageCode;
import org.springframework.context.i18n.LocaleContextHolder;
import org.springframework.stereotype.Service;

import java.util.Locale;

/**
 * Convenience facade for templates and controllers. It keeps the English source sentence as
 * the key, so wording stays greppable in the codebase.
 */
@Service("messages")
public class MessageService {

    private final JsonMessageSource source;

    public MessageService(JsonMessageSource source) {
        this.source = source;
    }

    public String t(String key) {
        return t(key, new Object[0]);
    }

    public String t(String key, Object... args) {
        return translate(key, LocaleContextHolder.getLocale(), args);
    }

    public String translate(String key, Locale locale, Object... args) {
        String pattern = source.raw(key, locale);
        if (pattern == null) {
            // English is the source language: the key itself is the pattern, so its %1$s
            // placeholders still need filling in.
            pattern = key;
        }
        if (args == null || args.length == 0) {
            return pattern;
        }
        String result = pattern;
        for (int index = 0; index < args.length; index++) {
            String value = args[index] == null ? "" : String.valueOf(args[index]);
            // Catalogues use {0}; the English source sentence keeps the PHP %1$s spelling.
            result = result.replace("{" + index + "}", value)
                    .replace("%" + (index + 1) + "$s", value);
        }
        return result;
    }

    public LanguageCode currentLanguage() {
        return JsonMessageSource.languageOf(LocaleContextHolder.getLocale());
    }

    public String direction() {
        return currentLanguage().rtl() ? "rtl" : "ltr";
    }
}
