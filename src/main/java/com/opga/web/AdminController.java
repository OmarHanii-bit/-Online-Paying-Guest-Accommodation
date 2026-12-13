package com.opga.web;

import com.opga.domain.Listing;
import com.opga.i18n.MessageService;
import com.opga.security.AppUserPrincipal;
import com.opga.service.AdminService;
import com.opga.service.ListingService;
import com.opga.service.exception.BusinessException;
import org.springframework.security.access.prepost.PreAuthorize;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.*;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

import java.util.List;

@Controller
@PreAuthorize("hasRole('ADMIN')")
public class AdminController {

    private final AdminService adminService;
    private final ListingService listingService;
    private final MessageService messages;

    public AdminController(AdminService adminService, ListingService listingService,
                           MessageService messages) {
        this.adminService = adminService;
        this.listingService = listingService;
        this.messages = messages;
    }

    @GetMapping("/admin")
    public String dashboard(Model model) {
        model.addAttribute("counts", adminService.counts());
        return "admin/dashboard";
    }

    @GetMapping("/admin/users")
    public String users(Model model) {
        model.addAttribute("users", adminService.users());
        return "admin/users";
    }

    @PostMapping("/admin/users/{id}/moderate")
    public String moderate(@PathVariable Long id,
                           @RequestParam String operation,
                           @AuthenticationPrincipal AppUserPrincipal principal,
                           RedirectAttributes redirect) {
        try {
            adminService.moderateUser(principal.id(), id, operation);
            redirect.addFlashAttribute("success", messages.t("User moderation updated."));
        } catch (BusinessException exception) {
            redirect.addFlashAttribute("error", messages.t(exception.getMessage()));
        }
        return "redirect:/admin/users";
    }

    @GetMapping("/admin/listings")
    public String listings(Model model) {
        List<Listing> listings = listingService.allForAdmin();
        model.addAttribute("listings", listings);
        model.addAttribute("ratings", listingService.ratingSummaries(listings));
        model.addAttribute("interestCounts", listingService.interestCounts(listings));
        return "admin/listings";
    }

    @PostMapping("/admin/listings/{id}/remove")
    public String remove(@PathVariable Long id, RedirectAttributes redirect) {
        listingService.deleteByAdministrator(id);
        redirect.addFlashAttribute("success", messages.t("Listing removed."));
        return "redirect:/admin/listings";
    }
}
