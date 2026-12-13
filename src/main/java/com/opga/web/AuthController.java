package com.opga.web;

import com.opga.domain.User;
import com.opga.i18n.MessageService;
import com.opga.security.AppUserPrincipal;
import com.opga.service.UserService;
import com.opga.service.exception.BusinessException;
import com.opga.service.exception.DuplicateEmailException;
import com.opga.web.form.PasswordForm;
import com.opga.web.form.ProfileForm;
import com.opga.web.form.RegisterForm;
import jakarta.validation.Valid;
import org.springframework.security.authentication.UsernamePasswordAuthenticationToken;
import org.springframework.security.core.Authentication;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.security.core.context.SecurityContextHolder;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.validation.BindingResult;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

@Controller
public class AuthController {

    private final UserService userService;
    private final MessageService messages;

    public AuthController(UserService userService, MessageService messages) {
        this.userService = userService;
        this.messages = messages;
    }

    @GetMapping("/login")
    public String login(@AuthenticationPrincipal AppUserPrincipal principal,
                        @RequestParam(required = false) String error,
                        @RequestParam(required = false) String blocked,
                        @RequestParam(required = false) String logout,
                        Model model) {
        if (principal != null) {
            return "redirect:/listings";
        }
        model.addAttribute("loginError", error != null);
        model.addAttribute("loginBlocked", blocked != null);
        model.addAttribute("loggedOut", logout != null);
        return "auth/login";
    }

    @GetMapping("/register")
    public String register(@AuthenticationPrincipal AppUserPrincipal principal, Model model) {
        if (principal != null) {
            return "redirect:/listings";
        }
        model.addAttribute("form", new RegisterForm());
        return "auth/register";
    }

    @PostMapping("/register")
    public String register(@Valid @ModelAttribute("form") RegisterForm form,
                           BindingResult bindingResult,
                           RedirectAttributes redirect) {
        if (!form.getPassword().equals(form.getConfirmPassword())) {
            bindingResult.rejectValue("confirmPassword", "error",
                    messages.t("Passwords do not match."));
        }
        if (bindingResult.hasErrors()) {
            return "auth/register";
        }
        try {
            userService.register(form);
            redirect.addFlashAttribute("success", messages.t("Account created. Please log in."));
            return "redirect:/login";
        } catch (DuplicateEmailException exception) {
            bindingResult.rejectValue("email", "error", messages.t(exception.getMessage()));
            return "auth/register";
        }
    }

    @GetMapping("/profile")
    public String profile(@AuthenticationPrincipal AppUserPrincipal principal, Model model) {
        User user = userService.require(principal.id());
        ProfileForm form = new ProfileForm();
        form.setName(user.getName());
        form.setEmail(user.getEmail());
        form.setPhone(user.getPhone());
        model.addAttribute("form", form);
        return "auth/profile";
    }

    @PostMapping("/profile")
    public String profile(@AuthenticationPrincipal AppUserPrincipal principal,
                          @Valid @ModelAttribute("form") ProfileForm form,
                          BindingResult bindingResult,
                          RedirectAttributes redirect) {
        if (bindingResult.hasErrors()) {
            return "auth/profile";
        }
        try {
            User updated = userService.updateProfile(principal.id(), form);
            refreshPrincipal(updated);
            redirect.addFlashAttribute("success", messages.t("Profile updated."));
            return "redirect:/profile";
        } catch (DuplicateEmailException exception) {
            bindingResult.rejectValue("email", "error", messages.t(exception.getMessage()));
            return "auth/profile";
        } catch (BusinessException exception) {
            bindingResult.reject("error", messages.t(exception.getMessage()));
            return "auth/profile";
        }
    }

    @GetMapping("/profile/password")
    public String password(Model model) {
        model.addAttribute("form", new PasswordForm());
        return "auth/password";
    }

    @PostMapping("/profile/password")
    public String password(@AuthenticationPrincipal AppUserPrincipal principal,
                           @Valid @ModelAttribute("form") PasswordForm form,
                           BindingResult bindingResult,
                           Model model,
                           RedirectAttributes redirect) {
        if (bindingResult.hasErrors()) {
            return "auth/password";
        }
        if (!form.getNewPassword().equals(form.getConfirmPassword())) {
            model.addAttribute("error", messages.t("Passwords do not match."));
            return "auth/password";
        }
        try {
            userService.changePassword(principal.id(), form);
            redirect.addFlashAttribute("success", messages.t("Password changed."));
            return "redirect:/profile/password";
        } catch (BusinessException exception) {
            model.addAttribute("error", messages.t(exception.getMessage()));
            return "auth/password";
        }
    }

    /** Keeps the navigation name and e-mail in step after a profile edit. */
    private void refreshPrincipal(User user) {
        Authentication current = SecurityContextHolder.getContext().getAuthentication();
        AppUserPrincipal principal = AppUserPrincipal.from(user, false);
        var replacement = new UsernamePasswordAuthenticationToken(
                principal, null, principal.getAuthorities());
        if (current != null) {
            replacement.setDetails(current.getDetails());
        }
        SecurityContextHolder.getContext().setAuthentication(replacement);
    }
}
