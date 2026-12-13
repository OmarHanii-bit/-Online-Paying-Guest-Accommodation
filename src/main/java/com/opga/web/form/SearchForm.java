package com.opga.web.form;

import com.opga.config.AppConfig;
import com.opga.domain.Currency;
import com.opga.domain.RoomType;
import lombok.Getter;
import lombok.Setter;
import org.springframework.util.StringUtils;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.List;

/** Raw search controls plus one normaliser shared by the search page and saved searches. */
@Getter
@Setter
public class SearchForm {

    public static final List<String> ROOM_TYPES = AppConfig.getInstance().supportedRoomTypes();
    public static final List<String> CURRENCIES = AppConfig.getInstance().supportedCurrencies();
    public static final List<String> SORTS = AppConfig.getInstance().supportedSorts();

    private String area = "";
    private String roomType = "";
    private String currency = "";
    private String minPrice = "";
    private String maxPrice = "";
    private String sort = "newest";
    private int page = 0;

    public SearchForm() {
    }

    /** Mirrors the PHP filtersFromRequest normalisation. Errors are message keys. */
    public List<String> normalise() {
        List<String> errors = new ArrayList<>();
        area = StringUtils.trimWhitespace(safe(area));
        roomType = safe(roomType);
        currency = safe(currency);

        if (!ROOM_TYPES.contains(roomType)) {
            roomType = "";
        }
        if (!CURRENCIES.contains(currency)) {
            if (!currency.isEmpty()) {
                errors.add("Select a supported currency.");
            }
            currency = "";
        }
        minPrice = validPrice(minPrice);
        maxPrice = validPrice(maxPrice);
        if (currency.isEmpty() && (!minPrice.isEmpty() || !maxPrice.isEmpty())) {
            errors.add("Choose a currency to filter by price.");
        }
        if (!SORTS.contains(sort)) {
            sort = "newest";
        }
        if (page < 0) {
            page = 0;
        }
        return errors;
    }

    private String validPrice(String raw) {
        String value = safe(raw).trim();
        if (value.isEmpty()) {
            return "";
        }
        try {
            BigDecimal parsed = new BigDecimal(value);
            if (parsed.signum() < 0) {
                return "";
            }
            return parsed.toPlainString();
        } catch (NumberFormatException exception) {
            return "";
        }
    }

    private String safe(String value) {
        return value == null ? "" : value;
    }

    public BigDecimal minPriceValue() {
        return parse(minPrice);
    }

    public BigDecimal maxPriceValue() {
        return parse(maxPrice);
    }

    private BigDecimal parse(String value) {
        return value == null || value.isBlank() ? null : new BigDecimal(value);
    }

    public Currency currencyValue() {
        return currency.isBlank() ? null : Currency.valueOf(currency);
    }

    public RoomType roomTypeValue() {
        return roomType.isBlank() ? null : RoomType.valueOf(roomType.toUpperCase());
    }

    public boolean hasFilters() {
        return !area.isBlank() || !roomType.isBlank() || !currency.isBlank()
                || !minPrice.isBlank() || !maxPrice.isBlank();
    }
}
