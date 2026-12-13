package com.opga.web.form;

import lombok.Getter;
import lombok.Setter;

@Getter
@Setter
public class SettingsForm {

    private String theme = "DARK";
    private boolean notifyInterest = true;
    private boolean notifyRating = true;
    private boolean notifyNewListings = true;
}
