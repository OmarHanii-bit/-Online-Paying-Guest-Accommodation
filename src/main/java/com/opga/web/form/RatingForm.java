package com.opga.web.form;

import jakarta.validation.constraints.Max;
import jakarta.validation.constraints.Min;
import jakarta.validation.constraints.NotNull;
import lombok.Getter;
import lombok.Setter;

@Getter
@Setter
public class RatingForm {

    @NotNull(message = "{Choose a rating from 1 to 5 stars for both the listing and owner.}")
    @Min(value = 1, message = "{Choose a rating from 1 to 5 stars for both the listing and owner.}")
    @Max(value = 5, message = "{Choose a rating from 1 to 5 stars for both the listing and owner.}")
    private Integer listingScore;

    @NotNull(message = "{Choose a rating from 1 to 5 stars for both the listing and owner.}")
    @Min(value = 1, message = "{Choose a rating from 1 to 5 stars for both the listing and owner.}")
    @Max(value = 5, message = "{Choose a rating from 1 to 5 stars for both the listing and owner.}")
    private Integer ownerScore;
}
