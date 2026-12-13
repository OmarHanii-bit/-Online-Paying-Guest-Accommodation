package com.opga.web.form;

import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.Size;
import lombok.Getter;
import lombok.Setter;

@Getter
@Setter
public class PasswordForm {

    @NotBlank(message = "{Current password is incorrect.}")
    private String oldPassword = "";

    @NotBlank(message = "{New password must be at least 10 characters long.}")
    @Size(min = 10, max = 72, message = "{New password must be at least 10 characters long.}")
    private String newPassword = "";

    @NotBlank(message = "{New password must be at least 10 characters long.}")
    private String confirmPassword = "";
}
