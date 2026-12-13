package com.opga.web;

import com.opga.domain.Currency;
import com.opga.i18n.MessageService;
import org.springframework.stereotype.Component;

import java.math.BigDecimal;
import java.text.DecimalFormat;
import java.text.DecimalFormatSymbols;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.Locale;

/** Small presentation helpers kept out of templates so formatting stays consistent. */
@Component("view")
public class ViewHelper {

    private final MessageService messages;

    public ViewHelper(MessageService messages) {
        this.messages = messages;
    }

    public String money(BigDecimal price, Currency currency) {
        if (price == null) {
            return "";
        }
        DecimalFormat format = new DecimalFormat("#,##0.00", DecimalFormatSymbols.getInstance(Locale.ROOT));
        return (currency == null ? Currency.EGP.name() : currency.name()) + " " + format.format(price);
    }

    public String roomTypeLabel(Object roomType) {
        if (roomType == null) {
            return "";
        }
        return switch (String.valueOf(roomType)) {
            case "PRIVATE", "private" -> messages.t("Private");
            case "SHARED", "shared" -> messages.t("Shared");
            case "STUDIO", "studio" -> messages.t("Studio");
            default -> String.valueOf(roomType);
        };
    }

    public String statusLabel(Object status) {
        if (status == null) {
            return "";
        }
        return switch (String.valueOf(status)) {
            case "AVAILABLE", "available" -> messages.t("Available");
            case "RESERVED", "reserved" -> messages.t("Reserved");
            case "RENTED", "rented" -> messages.t("Rented");
            case "REMOVED", "removed" -> messages.t("Removed");
            default -> String.valueOf(status);
        };
    }

    public String date(LocalDateTime value) {
        if (value == null) {
            return "";
        }
        Locale locale = Locale.forLanguageTag(messages.currentLanguage().dbValue());
        return value.format(DateTimeFormatter.ofPattern("d MMM yyyy", locale));
    }

    public String dateTime(LocalDateTime value) {
        if (value == null) {
            return "";
        }
        Locale locale = Locale.forLanguageTag(messages.currentLanguage().dbValue());
        return value.format(DateTimeFormatter.ofPattern("d MMM yyyy, HH:mm", locale));
    }

    public String preview(String text, int length) {
        if (text == null) {
            return "";
        }
        String singleLine = text.replaceAll("\\s+", " ").trim();
        if (singleLine.length() <= length) {
            return singleLine;
        }
        int end = singleLine.offsetByCodePoints(0, Math.min(length, singleLine.codePointCount(0, singleLine.length())));
        return singleLine.substring(0, end).stripTrailing() + "…";
    }

    public String initials(String name) {
        if (name == null || name.isBlank()) {
            return "?";
        }
        String[] parts = name.trim().split("\\s+");
        if (parts.length == 1) {
            return parts[0].substring(0, 1).toUpperCase(Locale.ROOT);
        }
        return (parts[0].charAt(0) + "" + parts[parts.length - 1].charAt(0)).toUpperCase(Locale.ROOT);
    }

    public String average(Double value) {
        return value == null ? "—" : String.format(Locale.ROOT, "%.1f", value);
    }
}
