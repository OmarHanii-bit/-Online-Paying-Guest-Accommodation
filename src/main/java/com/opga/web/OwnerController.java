package com.opga.web;

import com.opga.security.AppUserPrincipal;
import com.opga.service.ListingService;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;

@Controller
public class OwnerController {

    private final ListingService listingService;

    public OwnerController(ListingService listingService) {
        this.listingService = listingService;
    }

    @GetMapping("/my-listings")
    public String mine(@AuthenticationPrincipal AppUserPrincipal principal, Model model) {
        model.addAttribute("rows", listingService.ownerRows(principal.id()));
        model.addAttribute("totalInterests", listingService.countInterestsForOwner(principal.id()));
        model.addAttribute("availableCount", listingService.availableForOwner(principal.id()));
        return "listings/mine";
    }

    @GetMapping("/my-listings/{id}/interests")
    public String interests(@PathVariable Long id,
                            @AuthenticationPrincipal AppUserPrincipal principal,
                            Model model) {
        var listing = listingService.findVisible(id);
        if (!listing.getOwner().getId().equals(principal.id())) {
            throw new com.opga.service.exception.ForbiddenException("That accommodation is not yours.");
        }
        model.addAttribute("listing", listing);
        model.addAttribute("interests", listingService.interestsForOwner(id, principal.id()));
        return "listings/interests";
    }
}
