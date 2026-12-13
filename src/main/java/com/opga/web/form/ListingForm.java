package com.opga.web.form;

import jakarta.validation.constraints.DecimalMin;
import jakarta.validation.constraints.Digits;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Size;
import lombok.Getter;
import lombok.Setter;
import org.springframework.web.multipart.MultipartFile;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.List;

@Getter
@Setter
public class ListingForm {

    @NotBlank(message = "{Title is required (maximum 160 characters).}")
    @Size(max = 160, message = "{Title is required (maximum 160 characters).}")
    private String title = "";

    @NotBlank(message = "{Description is required (maximum 10,000 characters).}")
    @Size(max = 10000, message = "{Description is required (maximum 10,000 characters).}")
    private String description = "";

    @NotNull(message = "{Enter a valid positive price.}")
    @DecimalMin(value = "0.01", message = "{Enter a valid positive price.}")
    @Digits(integer = 8, fraction = 2, message = "{Enter a valid positive price.}")
    private BigDecimal price;

    @NotBlank(message = "{Select a valid currency.}")
    private String currency = "EGP";

    @NotBlank(message = "{Area is required (maximum 120 characters).}")
    @Size(max = 120, message = "{Area is required (maximum 120 characters).}")
    private String area = "";

    @NotBlank(message = "{Address is required (maximum 255 characters).}")
    @Size(max = 255, message = "{Address is required (maximum 255 characters).}")
    private String address = "";

    @NotBlank(message = "{Select a valid room type.}")
    private String roomType = "";

    private String status = "AVAILABLE";

    private List<MultipartFile> photos = new ArrayList<>();
}
