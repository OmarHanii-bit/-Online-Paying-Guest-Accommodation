package com.opga.web.form;

import jakarta.validation.constraints.Email;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.Size;
import lombok.Getter;
import lombok.Setter;

@Getter
@Setter
public class RegisterForm {

    @NotBlank(message = "{Enter a name of at most 120 characters.}")
    @Size(max = 120, message = "{Enter a name of at most 120 characters.}")
    private String name = "";

    @NotBlank(message = "{Enter a valid email address.}")
    @Email(message = "{Enter a valid email address.}")
    @Size(max = 190, message = "{Enter a valid email address.}")
    private String email = "";

    @NotBlank(message = "{Enter a phone number of at most 32 characters.}")
    @Size(max = 32, message = "{Enter a phone number of at most 32 characters.}")
    private String phone = "";

    @NotBlank(message = "{Password must be at least 10 characters long.}")
    @Size(min = 10, max = 72, message = "{Password must be at least 10 characters long.}")
    private String password = "";

    @NotBlank(message = "{Password must be at least 10 characters long.}")
    private String confirmPassword = "";
}
