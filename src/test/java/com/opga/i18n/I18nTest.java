package com.opga.i18n;

import com.opga.domain.LanguageCode;
import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.test.context.ActiveProfiles;

import java.util.Locale;

import static org.assertj.core.api.Assertions.assertThat;

@SpringBootTest
@ActiveProfiles("test")
class I18nTest {

    @Autowired
    private MessageService messages;

    @Autowired
    private JsonMessageSource source;

    @Test
    void cataloguesLoadForEveryTranslatedLanguage() {
        assertThat(source.sizes())
                .containsEntry(LanguageCode.EN, 0)
                .containsKeys(LanguageCode.AR, LanguageCode.DE, LanguageCode.ES,
                        LanguageCode.FR, LanguageCode.IT)
                .allSatisfy((language, size) -> {
                    if (language != LanguageCode.EN) {
                        assertThat(size).isGreaterThan(100);
                    }
                });
    }

    @Test
    void englishSourceKeepsItsPercentPlaceholder() {
        assertThat(messages.translate("Language changed to %1$s.", Locale.ENGLISH, "Deutsch"))
                .isEqualTo("Language changed to Deutsch.");
    }

    @Test
    void translatedCatalogueUsesBracePlaceholder() {
        String german = messages.translate("Language changed to %1$s.", Locale.GERMAN, "Deutsch");
        String arabic = messages.translate("Language changed to %1$s.", Locale.forLanguageTag("ar"), "Deutsch");

        assertThat(german).contains("Deutsch").contains("Sprache");
        assertThat(arabic).contains("Deutsch");
        assertThat(arabic).isNotEqualTo("Language changed to Deutsch.");
    }

    @Test
    void missingKeyFallsBackToTheReadableEnglishKey() {
        assertThat(messages.translate("This sentence has no translation yet.", Locale.GERMAN))
                .isEqualTo("This sentence has no translation yet.");
    }
}
