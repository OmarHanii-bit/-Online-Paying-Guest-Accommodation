package com.opga.web.form;

import lombok.Getter;
import lombok.Setter;

@Getter
@Setter
public class SavedSearchForm {

    private String label = "";
    private String area = "";
    private String roomType = "";
    private String currency = "";
    private String minPrice = "";
    private String maxPrice = "";

    public static SavedSearchForm from(SearchForm search, String label) {
        SavedSearchForm form = new SavedSearchForm();
        form.setLabel(label == null ? "" : label.trim());
        form.setArea(search.getArea());
        form.setRoomType(search.getRoomType());
        form.setCurrency(search.getCurrency());
        form.setMinPrice(search.getMinPrice());
        form.setMaxPrice(search.getMaxPrice());
        return form;
    }

    public SearchForm toSearchForm() {
        SearchForm search = new SearchForm();
        search.setArea(area);
        search.setRoomType(roomType);
        search.setCurrency(currency);
        search.setMinPrice(minPrice);
        search.setMaxPrice(maxPrice);
        return search;
    }
}
